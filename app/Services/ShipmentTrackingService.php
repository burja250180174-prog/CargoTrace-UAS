<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\CargoLabels;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentTrackingService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Idempotently create the initial CREATED / NORMAL tracking event for a shipment.
     */
    public function recordInitialEvent(Shipment $shipment, User $actor): ?TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $actor): ?TrackingEvent {
            $lockedShipment = Shipment::query()
                ->with('originLocation')
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShipment->trackingEvents()->exists()) {
                return null;
            }

            $origin = $lockedShipment->originLocation;

            return TrackingEvent::create([
                'shipment_id' => $lockedShipment->id,
                'status' => Shipment::STATUS_CREATED,
                'status_after_event' => Shipment::STATUS_CREATED,
                'event_category' => TrackingEvent::CATEGORY_NORMAL,
                'event_type' => TrackingEvent::TYPE_CREATED,
                'occurred_at' => $lockedShipment->created_at ?? now(),
                'location_id' => $origin?->id,
                'location_name' => $origin?->displayLabel(),
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Pengiriman telah dibuat.',
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);
        });
    }

    /**
     * Append a historical tracking event with strict lifecycle transition, locking, and chronological checks.
     *
     * @param  array<string, mixed>  $data
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor): TrackingEvent {
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $targetStatus = (string) ($data['status'] ?? $data['status_after_event'] ?? $lockedShipment->current_status);
            $category = strtoupper((string) ($data['event_category']
                ?? (! empty($data['is_exception']) ? TrackingEvent::CATEGORY_EXCEPTION : TrackingEvent::CATEGORY_NORMAL)));
            $isException = $category === TrackingEvent::CATEGORY_EXCEPTION;

            if ($lockedShipment->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengiriman sudah berstatus TERKIRIM (status akhir) dan tidak dapat menerima perubahan status lanjutan.',
                    'status_after_event' => 'Pengiriman sudah berstatus TERKIRIM (status akhir) dan tidak dapat menerima perubahan status lanjutan.',
                ]);
            }

            if ($isException && $targetStatus !== $lockedShipment->current_status && ! $lockedShipment->canTransitionTo($targetStatus)) {
                $allowed = implode(', ', Shipment::ALLOWED_TRANSITIONS[$lockedShipment->current_status] ?? []);
                throw ValidationException::withMessages([
                    'status' => "Transisi status tidak valid dari {$lockedShipment->current_status} ke {$targetStatus}. Status yang diizinkan: {$allowed}.",
                    'status_after_event' => "Transisi status tidak valid dari {$lockedShipment->current_status} ke {$targetStatus}. Status yang diizinkan: {$allowed}.",
                ]);
            }

            if (! $isException && ! $lockedShipment->canTransitionTo($targetStatus)) {
                $allowed = implode(', ', Shipment::ALLOWED_TRANSITIONS[$lockedShipment->current_status] ?? []);
                throw ValidationException::withMessages([
                    'status' => "Transisi status tidak valid dari {$lockedShipment->current_status} ke {$targetStatus}. Status yang diizinkan: {$allowed}.",
                    'status_after_event' => "Transisi status tidak valid dari {$lockedShipment->current_status} ke {$targetStatus}. Status yang diizinkan: {$allowed}.",
                ]);
            }

            $occurredAt = Carbon::parse($data['occurred_at']);
            $latestEvent = $lockedShipment->trackingEvents()
                ->reorder()
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->first();

            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => "Waktu kejadian pelacakan tidak boleh lebih awal dari kejadian terakhir yang tercatat ({$latestEvent->occurred_at->format('Y-m-d H:i')}).",
                ]);
            }

            $location = ! empty($data['location_id'])
                ? Location::find((int) $data['location_id'])
                : null;

            $locationName = trim((string) ($data['location_name'] ?? ''));
            if ($locationName === '' && $location) {
                $locationName = $location->displayLabel();
            }

            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $eventType = $data['event_type']
                ?? ($isException ? TrackingEvent::TYPE_EXCEPTION : TrackingEvent::defaultEventTypeForStatus($targetStatus));

            $previousStatus = $lockedShipment->current_status;

            $event = TrackingEvent::create([
                'shipment_id' => $lockedShipment->id,
                'status' => $targetStatus,
                'status_after_event' => $targetStatus,
                'event_category' => $category,
                'event_type' => $eventType,
                'occurred_at' => $occurredAt,
                'location_id' => $location?->id,
                'location_name' => $locationName !== '' ? $locationName : null,
                'latitude' => $latitude !== '' ? $latitude : null,
                'longitude' => $longitude !== '' ? $longitude : null,
                'description' => trim((string) $data['description']),
                'is_exception' => $isException,
                'created_by' => $actor->id,
            ]);

            if (! $isException && $targetStatus !== $previousStatus) {
                $updates = ['current_status' => $targetStatus];
                if ($targetStatus === Shipment::STATUS_DELIVERED) {
                    $updates['actual_arrival'] = $occurredAt;
                }
                $lockedShipment->update($updates);

                $notificationType = $targetStatus === Shipment::STATUS_DELIVERED
                    ? AppNotification::TYPE_SHIPMENT_DELIVERED
                    : AppNotification::TYPE_STATUS_CHANGED;

                $eventKey = $targetStatus === Shipment::STATUS_DELIVERED
                    ? "shipment:{$lockedShipment->id}:delivered"
                    : "tracking:{$event->id}:status:{$targetStatus}";

                $place = $event->resolvedLocationName() ?? 'titik pelacakan terbaru';
                $fromLabel = CargoLabels::shipmentStatus($previousStatus);
                $toLabel = CargoLabels::shipmentStatus($targetStatus);

                $title = $targetStatus === Shipment::STATUS_DELIVERED
                    ? 'Pengiriman Berhasil Terkirim'
                    : 'Status Pengiriman Diperbarui';

                $message = $targetStatus === Shipment::STATUS_DELIVERED
                    ? "Pengiriman {$lockedShipment->shipment_number} telah tiba di lokasi tujuan pada {$place}."
                    : "Status pengiriman {$lockedShipment->shipment_number} berubah dari {$fromLabel} ({$previousStatus}) menjadi {$toLabel} ({$targetStatus}) di {$place}.";

                $this->notificationService->notifyShipmentStakeholders(
                    $lockedShipment,
                    $notificationType,
                    $title,
                    $message,
                    null,
                    $eventKey,
                    $actor->id
                );
            }

            $this->auditLogService->record(
                $actor,
                'TRACKING_EVENT_ADDED',
                'Shipment',
                $lockedShipment->id,
                "Added {$category} tracking event ({$targetStatus}) for {$lockedShipment->shipment_number}."
            );

            return $event->load(['shipment', 'location', 'creator']);
        });
    }

    public function getLatestEvent(Shipment $shipment): ?TrackingEvent
    {
        return $shipment->trackingEvents()
            ->with(['location', 'creator'])
            ->reorder()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();
    }

    public function getCurrentLocation(Shipment $shipment): ?string
    {
        return $shipment->currentLocationLabel();
    }

    /**
     * Record an EXCEPTION-category timeline event without modifying shipment lifecycle status.
     */
    public function recordExceptionEvent(
        Shipment $shipment,
        string $description,
        CarbonInterface|string $occurredAt,
        User $actor,
        ?string $validationField = 'detected_at'
    ): TrackingEvent {
        return DB::transaction(function () use ($shipment, $description, $occurredAt, $actor, $validationField): TrackingEvent {
            $lockedShipment = Shipment::query()
                ->with(['originLocation', 'latestTrackingEvent.location'])
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $timestamp = $occurredAt instanceof CarbonInterface
                ? $occurredAt
                : Carbon::parse($occurredAt);

            $latestEvent = $lockedShipment->trackingEvents()
                ->reorder()
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->first();

            if ($latestEvent && $timestamp->lt($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    $validationField => "Waktu kejadian tidak boleh lebih awal dari kejadian lini masa terakhir ({$latestEvent->occurred_at->format('Y-m-d H:i')}).",
                ]);
            }

            $location = $lockedShipment->latestTrackingEvent?->location ?? $lockedShipment->originLocation;
            $locationName = $lockedShipment->latestTrackingEvent?->resolvedLocationName()
                ?? $lockedShipment->originLocation?->displayLabel();

            return TrackingEvent::create([
                'shipment_id' => $lockedShipment->id,
                'status' => $lockedShipment->current_status,
                'status_after_event' => $lockedShipment->current_status,
                'event_category' => TrackingEvent::CATEGORY_EXCEPTION,
                'event_type' => TrackingEvent::TYPE_EXCEPTION,
                'occurred_at' => $timestamp,
                'location_id' => $location?->id,
                'location_name' => $locationName,
                'latitude' => $lockedShipment->latestTrackingEvent?->latitude ?? $lockedShipment->originLocation?->latitude,
                'longitude' => $lockedShipment->latestTrackingEvent?->longitude ?? $lockedShipment->originLocation?->longitude,
                'description' => trim($description),
                'is_exception' => true,
                'created_by' => $actor->id,
            ]);
        });
    }
}
