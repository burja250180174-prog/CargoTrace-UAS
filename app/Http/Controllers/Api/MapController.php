<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\GeocodingService;
use App\Services\ShipmentMapService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MapController extends Controller
{
    public function __construct(
        private readonly ShipmentMapService $mapService,
        private readonly GeocodingService $geocodingService,
        private readonly WeatherService $weatherService,
    ) {}

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'success' => true,
            'message' => 'Shipment map data retrieved successfully.',
            'data' => $this->mapService->buildMapData($shipment),
        ]);
    }

    public function geocode(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Location::class);

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $result = $this->geocodingService->search(
            $validated['query'],
            isset($validated['limit']) ? (int) $validated['limit'] : 5
        );

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? 'Geocoding failed.',
                'data' => ['results' => []],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Geocoding results retrieved successfully.',
            'data' => [
                'results' => $result['results'],
            ],
        ]);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'force' => ['nullable', 'boolean'],
        ]);

        $weather = $this->weatherService->getWeather(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (string) ($validated['location_name'] ?? ''),
            $request->boolean('force', false),
            (string) ($validated['city'] ?? ''),
            (string) ($validated['country'] ?? ''),
        );

        if (! $weather['ok']) {
            return response()->json([
                'success' => false,
                'message' => $weather['error'] ?? 'Weather provider unavailable.',
                'data' => $weather,
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Weather data retrieved successfully.',
            'data' => $weather,
        ]);
    }
}
