<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = [
            'status' => strtolower((string) $request->query('status', 'all')),
            'type' => strtoupper((string) $request->query('type', '')),
        ];

        $notifications = $this->notificationService->getForUser($user, $filters, 15);
        $stats = $this->notificationService->getUserStats($user);

        $groupedNotifications = $notifications->getCollection()
            ->groupBy(fn (AppNotification $item): string => $item->dateGroupLabel());

        return view('notifications.index', [
            'notifications' => $notifications,
            'groupedNotifications' => $groupedNotifications,
            'stats' => $stats,
            'unreadCount' => $stats['unread'],
            'filters' => $filters,
            'types' => AppNotification::TYPES,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $feed = $this->notificationService->getFeedPayload($request->user(), 8);

        return response()->json([
            'success' => true,
            'data' => $feed,
        ]);
    }

    public function open(Request $request, AppNotification $notification): RedirectResponse
    {
        $this->notificationService->markAsRead($notification, $request->user());

        return redirect()->to($notification->targetUrl());
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse|JsonResponse
    {
        $this->notificationService->markAsRead($notification, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi ditandai sudah dibaca.',
                'data' => $this->notificationService->getFeedPayload($request->user(), 8),
            ]);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markUnread(Request $request, AppNotification $notification): RedirectResponse|JsonResponse
    {
        $this->notificationService->markAsUnread($notification, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi ditandai belum dibaca.',
                'data' => $this->notificationService->getFeedPayload($request->user(), 8),
            ]);
        }

        return back()->with('status', 'Notifikasi ditandai belum dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $updated = $this->notificationService->markAllAsRead($request->user());
        $message = $updated > 0 ? "{$updated} notifikasi ditandai sudah dibaca." : 'Semua notifikasi sudah berstatus terbaca.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $this->notificationService->getFeedPayload($request->user(), 8),
            ]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, AppNotification $notification): RedirectResponse
    {
        $this->notificationService->deleteNotification($notification, $request->user());

        return back()->with('status', 'Notifikasi berhasil dihapus.');
    }

    public function destroyRead(Request $request): RedirectResponse
    {
        $deleted = $this->notificationService->deleteReadNotifications($request->user());

        return back()->with(
            'status',
            $deleted > 0 ? "{$deleted} notifikasi yang sudah dibaca berhasil dihapus." : 'Tidak ada notifikasi terbaca untuk dihapus.'
        );
    }
}
