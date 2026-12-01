<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\SecurityHelper;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

class ShipmentService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ShipmentTrackingService $shipmentTrackingService,
    ) {}

    /**
     * Query shipments scoped to the authenticated user's role with filters, sorting, and pagination.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->withCount(['items', 'exceptions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $search = SecurityHelper::sanitizeSearch($filters['q'] ?? '');
        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function (Builder $builder) use ($like, $user): void {
                $builder->where('shipment_number', 'like', $like)
                    ->orWhere('cargo_type', 'like', $like)
                    ->orWhereHas('carrier', function (Builder $carrierQuery) use ($like): void {
                        $carrierQuery->where('carrier_name', 'like', $like)
                            ->orWhere('carrier_code', 'like', $like);
                    });

                if (! $user->isCustomer()) {
                    $builder->orWhereHas('customer', function (Builder $customerQuery) use ($like): void {
                        $customerQuery->where('name', 'like', $like)
                            ->orWhere('company_name', 'like', $like);
                    });
                }
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], Shipment::STATUSES, true)) {
            $query->where('current_status', $filters['status']);
        }

        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (! empty($filters['origin_location_id'])) {
            $query->where('origin_location_id', (int) $filters['origin_location_id']);
        }

        if (! empty($filters['destination_location_id'])) {
            $query->where('destination_location_id', (int) $filters['destination_location_id']);
        }

        $delayFilter = strtoupper(trim((string) ($filters['delay_status'] ?? 'ALL')));
        if ($delayFilter === 'DELAYED') {
            $query->where('is_delayed', true);
        } elseif ($delayFilter === 'EARLY') {
            $query->where('is_delayed', false)
                ->whereNotNull('estimated_arrival')
                ->whereColumn('estimated_arrival', '<', 'expected_arrival');
        } elseif ($delayFilter === 'ON_TIME') {
            $query->where('is_delayed', false)
                ->where(function (Builder $q): void {
                    $q->whereNull('estimated_arrival')
                        ->orWhereColumn('estimated_arrival', '=', 'expected_arrival');
                });
        }

        if (($dateFrom = $this->parseDateFilter($filters['date_from'] ?? null)) !== null) {
            $query->whereDate('expected_arrival', '>=', $dateFrom);
        }

        if (($dateTo = $this->parseDateFilter($filters['date_to'] ?? null)) !== null) {
            $query->whereDate('expected_arrival', '<=', $dateTo);
        }

        $allowedSorts = [
            'shipment_number',
            'cargo_type',
            'weight',
            'expected_departure',
            'expected_arrival',
            'estimated_arrival',
            'current_status',
            'is_delayed',
            'created_at',
        ];

        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true)
            ? $filters['sort_by']
            : 'created_at';

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $safePerPage = in_array((int) ($filters['per_page'] ?? $perPage), [10, 25, 50], true)
            ? (int) ($filters['per_page'] ?? $perPage)
            : $perPage;

        return $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($safePerPage)
            ->withQueryString();
    }

    /**
     * Create a shipment, its cargo items, and an initial tracking event transactionally.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $creator): Shipment
    {
        return DB::transaction(function () use ($data, $creator): Shipment {
            $shipmentData = Arr::except($data, ['items']);
            $shipmentData['shipment_number'] = ! empty($shipmentData['shipment_number'])
                ? strtoupper(trim((string) $shipmentData['shipment_number']))
                : Shipment::generateShipmentNumber();
            $shipmentData['current_status'] = Shipment::STATUS_CREATED;
            $shipmentData['estimated_arrival'] = $shipmentData['estimated_arrival'] ?? $shipmentData['expected_arrival'];
            $shipmentData['created_by'] = $creator->id;

            $shipment = Shipment::create($shipmentData);

            $this->syncItems($shipment, $data['items'] ?? []);

            $this->shipmentTrackingService->recordInitialEvent($shipment, $creator);

            $this->auditLogService->record(
                $creator,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                "Created shipment {$shipment->shipment_number} ({$shipment->cargo_type})."
            );

            return $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items', 'creator', 'trackingEvents']);
        });
    }

    /**
     * Update shipment details and synchronize cargo items transactionally.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $shipmentData = Arr::except($data, ['items', 'current_status']);
            if (! empty($shipmentData['shipment_number'])) {
                $shipmentData['shipment_number'] = strtoupper(trim((string) $shipmentData['shipment_number']));
            }

            $previousStatus = $lockedShipment->current_status;
            $requestedStatus = ! empty($data['current_status'])
                ? (string) $data['current_status']
                : $previousStatus;

            if ($requestedStatus !== $previousStatus && ! $actor) {
                $shipmentData['current_status'] = $requestedStatus;
            }

            $lockedShipment->update($shipmentData);

            if (array_key_exists('items', $data)) {
                $this->syncItems($lockedShipment, $data['items'] ?? []);
            }

            if ($actor) {
                $this->auditLogService->record(
                    $actor,
                    'SHIPMENT_UPDATED',
                    'Shipment',
                    $lockedShipment->id,
                    "Updated shipment {$lockedShipment->shipment_number}."
                );

                if ($requestedStatus !== $previousStatus) {
                    $this->shipmentTrackingService->addEvent($lockedShipment, [
                        'status' => $requestedStatus,
                        'event_category' => TrackingEvent::CATEGORY_NORMAL,
                        'occurred_at' => now(),
                        'location_id' => $lockedShipment->origin_location_id,
                        'description' => 'Status pengiriman diperbarui melalui penyuntingan pengiriman.',
                    ], $actor);
                }
            }

            return $lockedShipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items', 'creator']);
        });
    }

    public function delete(Shipment $shipment, ?User $actor = null): void
    {
        DB::transaction(function () use ($shipment, $actor): void {
            $number = $shipment->shipment_number;
            $id = $shipment->id;
            $shipment->delete();

            if ($actor) {
                $this->auditLogService->record(
                    $actor,
                    'SHIPMENT_DELETED',
                    'Shipment',
                    $id,
                    "Deleted shipment {$number}."
                );
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Shipment $shipment, array $items): void
    {
        $cleanItems = collect($items)
            ->filter(fn ($item) => ! empty($item['item_name']))
            ->map(fn ($item) => [
                'item_name' => trim((string) $item['item_name']),
                'description' => trim((string) ($item['description'] ?? '')),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'unit' => trim((string) ($item['unit'] ?? 'Units')),
                'weight' => isset($item['weight']) && $item['weight'] !== '' ? $item['weight'] : null,
                'volume' => isset($item['volume']) && $item['volume'] !== '' ? $item['volume'] : null,
            ])
            ->values();

        $shipment->items()->delete();

        if ($cleanItems->isNotEmpty()) {
            $shipment->items()->createMany($cleanItems->all());
        }
    }

    protected function parseDateFilter(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || strlen($raw) > 32) {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
