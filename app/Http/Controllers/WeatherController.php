<?php

namespace App\Http\Controllers;

use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function __construct(
        private readonly WeatherService $weatherService,
    ) {}

    public function __invoke(Request $request): JsonResponse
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

        return response()->json([
            'success' => $weather['ok'],
            'data' => $weather,
        ], $weather['ok'] ? 200 : ($weather['status_code'] ?? 503));
    }
}
