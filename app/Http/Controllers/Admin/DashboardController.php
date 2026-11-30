<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\SecurityHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboardService): View
    {
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $filterInput = $dashboardService->validateDateFilterInput($request);

        $analytics = $dashboardService->getAnalytics($request->user(), $filterInput);
        $feeds = $dashboardService->getOperationalFeeds($request->user(), $search, $filterInput);

        return view('dashboards.admin', [
            'stats' => $analytics['kpis'],
            'filter' => $analytics['filter'],
            'charts' => $analytics['charts'],
            'recentActivities' => $feeds['recentActivities'],
            'recentShipments' => $feeds['recentShipments'],
            'recentExceptions' => $feeds['recentExceptions'],
            'search' => $search,
        ]);
    }
}
