<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GeocodeController extends Controller
{
    public function __construct(
        private readonly GeocodingService $geocodingService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $response = $this->geocodingService->search(
            $validated['query'],
            isset($validated['limit']) ? (int) $validated['limit'] : 5
        );

        if (! $response['ok']) {
            return response()->json([
                'ok' => false,
                'results' => [],
                'error' => $response['error'] ?? 'Tidak dapat menemukan koordinat lokasi.',
            ], 422);
        }

        $first = $response['results'][0];

        return response()->json([
            'ok' => true,
            'display_name' => $first['display_name'],
            'latitude' => $first['latitude'],
            'longitude' => $first['longitude'],
            'results' => $response['results'],
        ]);
    }

    public function confirmLocationCoordinates(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('update', $location);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'confirmed' => ['accepted'],
        ]);

        $location->update([
            'latitude' => round((float) $validated['latitude'], 7),
            'longitude' => round((float) $validated['longitude'], 7),
        ]);

        $this->auditLogService->record(
            $request->user(),
            'LOCATION_COORDINATES_CONFIRMED',
            'Location',
            $location->id,
            "Confirmed geocoded coordinates ({$location->latitude}, {$location->longitude}) for {$location->location_name}."
        );

        return redirect()
            ->route('locations.show', $location)
            ->with('status', "Koordinat untuk {$location->location_name} berhasil dikonfirmasi dan disimpan.");
    }
}
