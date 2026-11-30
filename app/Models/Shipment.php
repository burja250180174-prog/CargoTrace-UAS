<?php

namespace App\Models;

use App\Support\CargoLabels;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'shipment_number',
    'customer_id',
    'carrier_id',
    'origin_location_id',
    'destination_location_id',
    'cargo_type',
    'weight',
    'volume',
    'expected_departure',
    'expected_arrival',
    'estimated_arrival',
    'actual_arrival',
    'eta_updated_at',
    'eta_updated_by',
    'current_status',
    'is_delayed',
    'delay_minutes',
    'delay_severity',
    'delay_reason',
    'notes',
    'created_by',
])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    public const STATUS_CREATED = 'CREATED';

    public const STATUS_BOOKED = 'BOOKED';

    public const STATUS_PICKED_UP = 'PICKED_UP';

    public const STATUS_IN_TRANSIT = 'IN_TRANSIT';

    public const STATUS_DELIVERED = 'DELIVERED';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_CREATED,
        self::STATUS_BOOKED,
        self::STATUS_PICKED_UP,
        self::STATUS_IN_TRANSIT,
        self::STATUS_DELIVERED,
    ];

    /**
     * Valid next status transitions per lifecycle state.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_CREATED => [self::STATUS_CREATED, self::STATUS_BOOKED],
        self::STATUS_BOOKED => [self::STATUS_BOOKED, self::STATUS_PICKED_UP],
        self::STATUS_PICKED_UP => [self::STATUS_PICKED_UP, self::STATUS_IN_TRANSIT],
        self::STATUS_IN_TRANSIT => [self::STATUS_IN_TRANSIT, self::STATUS_DELIVERED],
        self::STATUS_DELIVERED => [],
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'volume' => 'decimal:3',
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_arrival' => 'datetime',
            'eta_updated_at' => 'datetime',
            'is_delayed' => 'boolean',
            'delay_minutes' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function etaUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eta_updated_by');
    }

    public function getEstimatedArrivalAtAttribute(): mixed
    {
        return $this->estimated_arrival;
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'shipment_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class, 'shipment_id')
            ->ofMany(['occurred_at' => 'max', 'id' => 'max']);
    }

    public function currentLocationLabel(): ?string
    {
        $events = $this->relationLoaded('trackingEvents')
            ? $this->trackingEvents->sortByDesc(fn (TrackingEvent $e) => sprintf('%s-%010d', $e->occurred_at?->format('YmdHis') ?? '0', $e->id))
            : $this->trackingEvents()->with('location')->reorder()->orderByDesc('occurred_at')->orderByDesc('id')->get();

        foreach ($events as $event) {
            $label = $event->resolvedLocationName();
            if (! empty($label)) {
                return $label;
            }
        }

        return null;
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id')
            ->orderByDesc('detected_at');
    }

    public function isTerminal(): bool
    {
        return $this->current_status === self::STATUS_DELIVERED;
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        if (! in_array($targetStatus, self::STATUSES, true)) {
            return false;
        }

        if ($this->isTerminal()) {
            return false;
        }

        return in_array($targetStatus, self::ALLOWED_TRANSITIONS[$this->current_status] ?? [], true);
    }

    public function statusBadgeVariant(): string
    {
        return match ($this->current_status) {
            self::STATUS_DELIVERED => 'delivered',
            self::STATUS_IN_TRANSIT => 'in_transit',
            self::STATUS_BOOKED, self::STATUS_PICKED_UP => 'booked',
            default => 'neutral',
        };
    }

    public function delayBadgeVariant(): string
    {
        return match ($this->delay_severity) {
            'HIGH' => 'danger',
            'MEDIUM' => 'warning',
            'LOW' => 'info',
            default => 'success',
        };
    }

    public function statusLabel(): string
    {
        return CargoLabels::shipmentStatus($this->current_status);
    }

    public function delaySeverityLabel(): ?string
    {
        return $this->delay_severity ? CargoLabels::severity($this->delay_severity) : null;
    }

    public function formattedDelayDuration(): string
    {
        return CargoLabels::formatDelayBadge((bool) $this->is_delayed, (int) $this->delay_minutes);
    }

    public static function generateShipmentNumber(): string
    {
        do {
            $candidate = sprintf(
                'CT-%s-%s',
                now()->format('Y'),
                strtoupper(Str::random(6))
            );
        } while (self::where('shipment_number', $candidate)->exists());

        return $candidate;
    }
}
