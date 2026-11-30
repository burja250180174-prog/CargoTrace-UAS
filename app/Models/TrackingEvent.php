<?php

namespace App\Models;

use App\Support\CargoLabels;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'status',
    'event_category',
    'event_type',
    'status_after_event',
    'occurred_at',
    'location_id',
    'location_name',
    'latitude',
    'longitude',
    'description',
    'is_exception',
    'created_by',
])]
class TrackingEvent extends Model
{
    use HasFactory;

    public const CATEGORY_NORMAL = 'NORMAL';

    public const CATEGORY_EXCEPTION = 'EXCEPTION';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_NORMAL,
        self::CATEGORY_EXCEPTION,
    ];

    public const TYPE_CREATED = 'SHIPMENT_CREATED';

    public const TYPE_BOOKED = 'CARRIER_BOOKED';

    public const TYPE_PICKED_UP = 'CARGO_PICKED_UP';

    public const TYPE_IN_TRANSIT = 'IN_TRANSIT_UPDATE';

    public const TYPE_HUB_ARRIVAL = 'HUB_ARRIVAL';

    public const TYPE_HUB_DEPARTURE = 'HUB_DEPARTURE';

    public const TYPE_CUSTOMS_CLEARANCE = 'CUSTOMS_CLEARANCE';

    public const TYPE_DELIVERED = 'DELIVERED';

    public const TYPE_EXCEPTION = 'EXCEPTION_REPORTED';

    /**
     * @var list<string>
     */
    public const EVENT_TYPES = [
        self::TYPE_CREATED,
        self::TYPE_BOOKED,
        self::TYPE_PICKED_UP,
        self::TYPE_IN_TRANSIT,
        self::TYPE_HUB_ARRIVAL,
        self::TYPE_HUB_DEPARTURE,
        self::TYPE_CUSTOMS_CLEARANCE,
        self::TYPE_DELIVERED,
        self::TYPE_EXCEPTION,
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_exception' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return CargoLabels::shipmentStatus($this->effectiveStatus());
    }

    public function categoryLabel(): string
    {
        return CargoLabels::eventCategory($this->effectiveCategory());
    }

    public function eventTypeLabel(): string
    {
        return CargoLabels::eventType($this->event_type);
    }

    public function effectiveStatus(): string
    {
        return $this->status ?: ($this->status_after_event ?: Shipment::STATUS_CREATED);
    }

    public function effectiveCategory(): string
    {
        if ($this->event_category) {
            return $this->event_category;
        }

        return $this->is_exception ? self::CATEGORY_EXCEPTION : self::CATEGORY_NORMAL;
    }

    public function isExceptionCategory(): bool
    {
        return $this->effectiveCategory() === self::CATEGORY_EXCEPTION || (bool) $this->is_exception;
    }

    public function resolvedLocationName(): ?string
    {
        if (! empty($this->location_name)) {
            return $this->location_name;
        }

        if ($this->relationLoaded('location') && $this->location) {
            return $this->location->displayLabel();
        }

        return $this->location?->displayLabel();
    }

    public function statusBadgeVariant(): string
    {
        return match ($this->effectiveStatus()) {
            Shipment::STATUS_DELIVERED => 'delivered',
            Shipment::STATUS_IN_TRANSIT => 'in_transit',
            Shipment::STATUS_BOOKED, Shipment::STATUS_PICKED_UP => 'booked',
            default => 'neutral',
        };
    }

    public static function defaultEventTypeForStatus(string $status): string
    {
        return match ($status) {
            Shipment::STATUS_BOOKED => self::TYPE_BOOKED,
            Shipment::STATUS_PICKED_UP => self::TYPE_PICKED_UP,
            Shipment::STATUS_IN_TRANSIT => self::TYPE_IN_TRANSIT,
            Shipment::STATUS_DELIVERED => self::TYPE_DELIVERED,
            default => self::TYPE_CREATED,
        };
    }
}
