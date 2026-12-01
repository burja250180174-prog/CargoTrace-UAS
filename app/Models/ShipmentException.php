<?php

namespace App\Models;

use App\Support\CargoLabels;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'exception_type',
    'severity',
    'status',
    'description',
    'detected_at',
    'resolved_at',
    'resolution_notes',
    'reported_by',
    'resolved_by',
])]
class ShipmentException extends Model
{
    use HasFactory;

    public const TYPES = [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ];

    public const SEVERITIES = ['LOW', 'MEDIUM', 'HIGH'];

    public const STATUS_OPEN = 'OPEN';

    public const STATUS_INVESTIGATING = 'INVESTIGATING';

    public const STATUS_RESOLVED = 'RESOLVED';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_INVESTIGATING,
        self::STATUS_RESOLVED,
    ];

    /**
     * Valid status transitions per exception lifecycle state.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_OPEN => [self::STATUS_OPEN, self::STATUS_INVESTIGATING, self::STATUS_RESOLVED],
        self::STATUS_INVESTIGATING => [self::STATUS_INVESTIGATING, self::STATUS_RESOLVED],
        self::STATUS_RESOLVED => [self::STATUS_RESOLVED],
    ];

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    protected function casts(): array
    {
        return [
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function typeLabel(): string
    {
        return CargoLabels::exceptionType($this->exception_type);
    }

    public function severityLabel(): string
    {
        return CargoLabels::severity($this->severity);
    }

    public function statusLabel(): string
    {
        return CargoLabels::exceptionStatus($this->status);
    }

    public function severityBadgeVariant(): string
    {
        return match ($this->severity) {
            'HIGH' => 'danger',
            'MEDIUM' => 'orange',
            default => 'low',
        };
    }

    public function statusBadgeVariant(): string
    {
        return match ($this->status) {
            self::STATUS_RESOLVED => 'resolved',
            self::STATUS_INVESTIGATING => 'investigating',
            default => 'open',
        };
    }
}
