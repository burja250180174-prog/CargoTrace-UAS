<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\EtaService;
use App\Support\SecurityHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboardService, EtaService $etaService): View
    {
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $filterInput = $dashboardService->validateDateFilterInput($request);

        $analytics = $dashboardService->getAnalytics($request->user(), $filterInput);
        $feeds = $dashboardService->getOperationalFeeds($request->user(), $search, $filterInput);

        return view('dashboards.operator', [
            'stats' => $analytics['kpis'],
            'filter' => $analytics['filter'],
            'charts' => $analytics['charts'],
            'recentShipments' => $feeds['recentShipments'],
            'recentActivities' => $feeds['recentActivities'],
            'recentExceptions' => $feeds['recentExceptions'],
            'search' => $search,
            'delayThresholds' => $etaService->getThresholds(),
        ]);
    }
}
