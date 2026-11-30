<?php

namespace App\Models;

use App\Support\CargoLabels;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'shipment_id',
    'exception_id',
    'type',
    'event_key',
    'title',
    'message',
    'is_read',
    'read_at',
])]
class AppNotification extends Model
{
    public const TYPE_STATUS_CHANGED = 'STATUS_CHANGED';

    public const TYPE_SHIPMENT_DELAYED = 'SHIPMENT_DELAYED';

    public const TYPE_EXCEPTION_CREATED = 'EXCEPTION_CREATED';

    public const TYPE_EXCEPTION_RESOLVED = 'EXCEPTION_RESOLVED';

    public const TYPE_SHIPMENT_DELIVERED = 'SHIPMENT_DELIVERED';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_STATUS_CHANGED,
        self::TYPE_SHIPMENT_DELIVERED,
        self::TYPE_SHIPMENT_DELAYED,
        self::TYPE_EXCEPTION_CREATED,
        self::TYPE_EXCEPTION_RESOLVED,
    ];

    protected $table = 'notifications';

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    public function exception(): BelongsTo
    {
        return $this->belongsTo(ShipmentException::class, 'exception_id');
    }

    public function badgeVariant(): string
    {
        return match ($this->type) {
            self::TYPE_SHIPMENT_DELAYED => 'warning',
            self::TYPE_EXCEPTION_CREATED => 'danger',
            self::TYPE_EXCEPTION_RESOLVED, self::TYPE_SHIPMENT_DELIVERED => 'success',
            default => 'info',
        };
    }

    public function iconName(): string
    {
        return match ($this->type) {
            self::TYPE_SHIPMENT_DELAYED => 'clock',
            self::TYPE_EXCEPTION_CREATED => 'exceptions',
            self::TYPE_EXCEPTION_RESOLVED, self::TYPE_SHIPMENT_DELIVERED => 'check',
            default => 'tracking',
        };
    }

    public function targetUrl(): string
    {
        if ($this->exception_id) {
            return route('exceptions.show', $this->exception_id);
        }

        if ($this->shipment_id) {
            return route('shipments.show', $this->shipment_id);
        }

        return route('notifications.index');
    }

    public function typeLabel(): string
    {
        return CargoLabels::notificationType($this->type);
    }

    /**
     * Group date label strictly evaluated in Asia/Jakarta timezone.
     */
    public function dateGroupLabel(): string
    {
        $jakartaDate = $this->created_at->copy()->timezone('Asia/Jakarta');

        if ($jakartaDate->isToday()) {
            return 'TODAY';
        }

        if ($jakartaDate->isYesterday()) {
            return 'YESTERDAY';
        }

        return 'EARLIER';
    }

    public function dateGroupHeading(): string
    {
        return match ($this->dateGroupLabel()) {
            'TODAY' => 'Hari Ini (Asia/Jakarta)',
            'YESTERDAY' => 'Kemarin',
            default => 'Sebelumnya',
        };
    }

    /**
     * Normalized feed representation for AJAX polling & dropdown rendering.
     *
     * @return array<string, mixed>
     */
    public function toFeedItem(): array
    {
        $createdJakarta = $this->created_at->copy()->timezone('Asia/Jakarta');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'icon' => $this->iconName(),
            'badge_variant' => $this->badgeVariant(),
            'shipment_id' => $this->shipment_id,
            'exception_id' => $this->exception_id,
            'shipment_number' => $this->shipment?->shipment_number,
            'url' => route('notifications.open', $this->id),
            'resource_url' => $this->targetUrl(),
            'is_read' => (bool) $this->is_read,
            'created_at' => $createdJakarta->toIso8601String(),
            'created_at_formatted' => $createdJakarta->translatedFormat('d M Y, H:i').' WIB',
            'created_at_relative' => $createdJakarta->diffForHumans(),
            'read_at' => $this->read_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
