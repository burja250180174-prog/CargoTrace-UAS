<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\NotificationService;
use App\Support\SecurityHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardService $dashboardService,
        NotificationService $notificationService
    ): View {
        $user = $request->user();
        $trackingQuery = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $filterInput = $dashboardService->validateDateFilterInput($request);

        $analytics = $dashboardService->getAnalytics($user, $filterInput);
        $feeds = $dashboardService->getOperationalFeeds($user, $trackingQuery, $filterInput);

        return view('dashboards.customer', [
            'user' => $user,
            'trackingQuery' => $trackingQuery,
            'stats' => $analytics['kpis'],
            'filter' => $analytics['filter'],
            'charts' => $analytics['charts'],
            'shipments' => $feeds['recentShipments'],
            'recentActivities' => $feeds['recentActivities'],
            'recentExceptions' => $feeds['recentExceptions'],
            'recentNotifications' => $notificationService->getRecentForUser($user, 5),
            'unreadNotificationsCount' => $notificationService->getUnreadCount($user),
        ]);
    }
}
