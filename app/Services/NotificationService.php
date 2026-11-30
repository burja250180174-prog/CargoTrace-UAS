<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;

class NotificationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Send a notification to a specific user with deterministic event_key deduplication.
     */
    public function sendToUser(
        int $userId,
        ?int $shipmentId,
        string $type,
        string $title,
        string $message,
        ?int $exceptionId = null,
        ?string $eventKey = null
    ): ?AppNotification {
        if ($eventKey !== null) {
            $existing = AppNotification::query()
                ->where('user_id', $userId)
                ->where('event_key', $eventKey)
                ->first();

            if ($existing) {
                return null;
            }
        }

        try {
            return AppNotification::create([
                'user_id' => $userId,
                'shipment_id' => $shipmentId,
                'exception_id' => $exceptionId,
                'type' => $type,
                'event_key' => $eventKey,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    /**
     * Recipient Rule — Customer: notified strictly for shipments owned by customer_id.
     */
    public function notifyCustomer(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        ?int $exceptionId = null,
        ?string $eventKey = null
    ): ?AppNotification {
        return $this->sendToUser(
            $shipment->customer_id,
            $shipment->id,
            $type,
            $title,
            $message,
            $exceptionId,
            $eventKey
        );
    }

    /**
     * Recipient Rule — Operations:
     * - Active Administrators receive operational shipment/delay/exception alerts.
     * - Because Shipment uses `created_by` (no explicit `assigned_operator_id` field exists),
     *   if the shipment creator is an active Logistics Operator, that creating operator is targeted;
     *   if created by an Admin, active Logistics Operators receive the operational alert.
     * - The acting user ($excludeActorId) is normally excluded from self-notifications for routine actions.
     */
    public function notifyOperations(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        ?int $exceptionId = null,
        ?string $eventKey = null,
        ?int $excludeActorId = null
    ): int {
        $adminIds = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $creator = $shipment->created_by ? User::find($shipment->created_by) : null;
        if ($creator && $creator->isOperator() && $creator->is_active) {
            $operatorIds = [$creator->id];
        } else {
            $operatorIds = User::query()
                ->where('role', User::ROLE_OPERATOR)
                ->where('is_active', true)
                ->pluck('id')
                ->all();
        }

        $recipientIds = array_values(array_unique(array_merge($adminIds, $operatorIds)));

        $sent = 0;
        foreach ($recipientIds as $userId) {
            $uid = (int) $userId;
            if ($uid === (int) $shipment->customer_id) {
                continue;
            }
            if ($excludeActorId !== null && $uid === $excludeActorId) {
                continue;
            }

            $created = $this->sendToUser(
                $uid,
                $shipment->id,
                $type,
                $title,
                $message,
                $exceptionId,
                $eventKey
            );

            if ($created) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Notify owning customer and targeted operations stakeholders with duplicate prevention.
     */
    public function notifyShipmentStakeholders(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        ?int $exceptionId = null,
        ?string $eventKey = null,
        ?int $excludeActorId = null
    ): void {
        if ($excludeActorId === null || $excludeActorId !== (int) $shipment->customer_id) {
            $this->notifyCustomer($shipment, $type, $title, $message, $exceptionId, $eventKey);
        }

        $this->notifyOperations($shipment, $type, $title, $message, $exceptionId, $eventKey, $excludeActorId);
    }

    /**
     * Retrieve paginated notifications strictly scoped to the authenticated user.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = AppNotification::query()
            ->with(['shipment:id,shipment_number', 'exception:id,exception_type,status'])
            ->where('user_id', $user->id);

        $status = strtolower((string) ($filters['status'] ?? 'all'));
        if ($status === 'unread') {
            $query->where('is_read', false);
        } elseif ($status === 'read') {
            $query->where('is_read', true);
        }

        $type = strtoupper(trim((string) ($filters['type'] ?? '')));
        if ($type !== '' && in_array($type, AppNotification::TYPES, true)) {
            $query->where('type', $type);
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Database-backed notification counts strictly scoped to $user.
     *
     * @return array{total: int, unread: int, read: int, recent_24h: int}
     */
    public function getUserStats(User $user): array
    {
        $since = now()->subHours(24);
        $agg = AppNotification::query()
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count')
            ->selectRaw('SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read_count')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent_count', [$since])
            ->first();

        return [
            'total' => (int) ($agg->total ?? 0),
            'unread' => (int) ($agg->unread_count ?? 0),
            'read' => (int) ($agg->read_count ?? 0),
            'recent_24h' => (int) ($agg->recent_count ?? 0),
        ];
    }

    public function getUnreadCount(User $user): int
    {
        return AppNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();
    }

    /**
     * @return Collection<int, AppNotification>
     */
    public function getRecentForUser(User $user, int $limit = 8): Collection
    {
        return AppNotification::query()
            ->with(['shipment:id,shipment_number', 'exception:id,exception_type,status'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Lightweight polling payload returning unread count and recent notifications for $user.
     *
     * @return array{unread_count: int, server_time: string, notifications: list<array<string, mixed>>}
     */
    public function getFeedPayload(User $user, int $limit = 8): array
    {
        $recent = $this->getRecentForUser($user, $limit);

        return [
            'unread_count' => $this->getUnreadCount($user),
            'server_time' => now('Asia/Jakarta')->toIso8601String(),
            'notifications' => $recent->map(fn (AppNotification $n): array => $n->toFeedItem())->values()->all(),
        ];
    }

    public function markAsRead(AppNotification $notification, User $user): bool
    {
        abort_unless((int) $notification->user_id === (int) $user->id, 403);

        if ($notification->is_read) {
            return false;
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return true;
    }

    public function markAsUnread(AppNotification $notification, User $user): bool
    {
        abort_unless((int) $notification->user_id === (int) $user->id, 403);

        if (! $notification->is_read) {
            return false;
        }

        $notification->update([
            'is_read' => false,
            'read_at' => null,
        ]);

        return true;
    }

    public function markAllAsRead(User $user): int
    {
        $updated = AppNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updated > 0) {
            $this->auditLogService->record(
                $user,
                'NOTIFICATIONS_MARKED_ALL_READ',
                'AppNotification',
                $user->id,
                "Marked {$updated} notification(s) as read for {$user->email}."
            );
        }

        return $updated;
    }

    /**
     * Delete a single notification owned by $user without affecting related shipments or exceptions.
     */
    public function deleteNotification(AppNotification $notification, User $user): void
    {
        abort_unless((int) $notification->user_id === (int) $user->id, 403);

        $notification->delete();
    }

    /**
     * Delete all read notifications owned by $user without affecting unread records, shipments, or exceptions.
     */
    public function deleteReadNotifications(User $user): int
    {
        $deleted = AppNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', true)
            ->delete();

        if ($deleted > 0) {
            $this->auditLogService->record(
                $user,
                'NOTIFICATIONS_READ_CLEARED',
                'AppNotification',
                $user->id,
                "Deleted {$deleted} read notification(s) for {$user->email}."
            );
        }

        return $deleted;
    }
}
