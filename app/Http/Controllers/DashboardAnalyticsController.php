<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardAnalyticsController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboardService): JsonResponse
    {
        $filterInput = $dashboardService->validateDateFilterInput($request);
        $analytics = $dashboardService->getAnalytics($request->user(), $filterInput);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }
}
