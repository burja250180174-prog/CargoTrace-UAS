<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Support\CargoLabels;

class ShipmentMapService
{
    public function isValidCoordinate(mixed $latitude, mixed $longitude): bool
    {
        if ($latitude === null || $longitude === null || $latitude === '' || $longitude === '') {
            return false;
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return false;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        return is_finite($lat) && is_finite($lng) && $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }

    /**
     * Build chronological Leaflet route & location panel data from validated database coordinates only.
     *
     * @return array<string, mixed>
     */
    public function buildMapData(Shipment $shipment): array
    {
        $shipment->loadMissing([
            'originLocation',
            'destinationLocation',
            'trackingEvents' => fn ($q) => $q->with('location')->orderBy('occurred_at')->orderBy('id'),
        ]);

        $origin = $this->formatLocationNode($shipment->originLocation, 'origin', $shipment);
        $destination = $this->formatLocationNode($shipment->destinationLocation, 'destination', $shipment);

        $validEvents = [];
        $allPanelPoints = [$origin];
        $excludedCount = 0;

        foreach ($shipment->trackingEvents as $index => $event) {
            $sequence = $index + 1;
            $locationName = $event->resolvedLocationName() ?? 'Titik Pemeriksaan Tercatat';
            $city = $event->location?->city ?? null;
            $country = $event->location?->country ?? null;
            $isException = $event->isExceptionCategory();

            if (! $this->isValidCoordinate($event->latitude, $event->longitude)) {
                $excludedCount++;
                $allPanelPoints[] = [
                    'marker_key' => "tracking-{$event->id}",
                    'type' => $isException ? 'EXCEPTION' : 'TRACKING_POINT',
                    'role_label' => $isException ? "EXCEPTION #{$sequence}" : "TRACKING POINT {$sequence}",
                    'role_label_id' => CargoLabels::mapRoleLabel($isException ? 'EXCEPTION' : 'TRACKING_POINT', $sequence),
                    'valid' => false,
                    'id' => $event->id,
                    'sequence' => $sequence,
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $event->effectiveStatus(),
                    'status_label' => $event->statusLabel(),
                    'category' => $event->effectiveCategory(),
                    'category_label' => $event->categoryLabel(),
                    'is_exception' => $isException,
                    'is_latest' => false,
                    'location_name' => $locationName,
                    'city' => $city,
                    'country' => $country,
                    'description' => $event->description,
                    'event_date' => $event->occurred_at->translatedFormat('d M Y'),
                    'event_time' => $event->occurred_at->format('H:i'),
                    'occurred_at' => $event->occurred_at->translatedFormat('d M Y, H:i'),
                    'latitude' => null,
                    'longitude' => null,
                    'lat_formatted' => null,
                    'lng_formatted' => null,
                    'coords_copy' => null,
                    'missing_message' => 'Koordinat geografis tidak tersedia untuk lokasi ini.',
                ];

                continue;
            }

            $lat = (float) $event->latitude;
            $lng = (float) $event->longitude;

            $point = [
                'marker_key' => "tracking-{$event->id}",
                'id' => $event->id,
                'sequence' => $sequence,
                'type' => $isException ? 'EXCEPTION' : 'TRACKING_POINT',
                'role_label' => $isException ? 'EXCEPTION' : "TRACKING POINT {$sequence}",
                'role_label_id' => CargoLabels::mapRoleLabel($isException ? 'EXCEPTION' : 'TRACKING_POINT', $sequence),
                'valid' => true,
                'shipment_number' => $shipment->shipment_number,
                'status' => $event->effectiveStatus(),
                'status_label' => $event->statusLabel(),
                'category' => $event->effectiveCategory(),
                'category_label' => $event->categoryLabel(),
                'is_exception' => $isException,
                'is_latest' => false,
                'location_name' => $locationName,
                'city' => $city,
                'country' => $country,
                'description' => $event->description,
                'event_date' => $event->occurred_at->translatedFormat('d M Y'),
                'event_time' => $event->occurred_at->format('H:i'),
                'occurred_at' => $event->occurred_at->translatedFormat('d M Y, H:i'),
                'latitude' => $lat,
                'longitude' => $lng,
                'lat_formatted' => sprintf('%.6f°', $lat),
                'lng_formatted' => sprintf('%.6f°', $lng),
                'coords_copy' => sprintf('%.6f, %.6f', $lat, $lng),
            ];

            $validEvents[] = $point;
            $allPanelPoints[] = $point;
        }

        if (count($validEvents) > 0) {
            $lastIdx = count($validEvents) - 1;
            $validEvents[$lastIdx]['is_latest'] = true;
            if (! $validEvents[$lastIdx]['is_exception']) {
                $validEvents[$lastIdx]['type'] = 'CURRENT_LOCATION';
                $validEvents[$lastIdx]['role_label'] = 'CURRENT LOCATION';
                $validEvents[$lastIdx]['role_label_id'] = CargoLabels::mapRoleLabel('CURRENT_LOCATION');
            } else {
                $validEvents[$lastIdx]['role_label'] = 'EXCEPTION · CURRENT LOCATION';
                $validEvents[$lastIdx]['role_label_id'] = CargoLabels::mapRoleLabel('EXCEPTION', null, true);
            }

            // Sync panel point marker metadata for the latest valid tracking checkpoint
            foreach ($allPanelPoints as $pIdx => $panelPoint) {
                if (($panelPoint['marker_key'] ?? '') === $validEvents[$lastIdx]['marker_key']) {
                    $allPanelPoints[$pIdx] = $validEvents[$lastIdx];
                    break;
                }
            }
        }

        $allPanelPoints[] = $destination;

        $routePolyline = [];
        if ($origin['valid']) {
            $routePolyline[] = [$origin['latitude'], $origin['longitude']];
        }
        foreach ($validEvents as $point) {
            $routePolyline[] = [$point['latitude'], $point['longitude']];
        }
        if ($destination['valid']) {
            $routePolyline[] = [$destination['latitude'], $destination['longitude']];
        }

        $hasIncompleteCoordinates = ! $origin['valid'] || ! $destination['valid'] || $excludedCount > 0;
        $statusMessage = null;

        if (! $origin['valid'] && ! $destination['valid'] && count($validEvents) === 0) {
            $statusMessage = 'Koordinat geografis tidak tersedia untuk pengiriman ini.';
        } elseif ($excludedCount > 0) {
            $statusMessage = "{$excludedCount} kejadian pelacakan tidak memiliki koordinat valid sehingga tidak ditampilkan pada penanda peta.";
        } elseif (count($validEvents) === 0 && $origin['valid'] && $destination['valid']) {
            $statusMessage = 'Menampilkan koordinat lokasi asal dan tujuan. Belum ada titik pelacakan antara yang tercatat.';
        }

        return [
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'origin' => $origin,
            'destination' => $destination,
            'tracking_points' => $validEvents,
            'location_panel_points' => $allPanelPoints,
            'route_polyline' => $routePolyline,
            'total_events' => $shipment->trackingEvents->count(),
            'mapped_events_count' => count($validEvents),
            'excluded_events_count' => $excludedCount,
            'has_incomplete_coordinates' => $hasIncompleteCoordinates,
            'status_message' => $statusMessage,
            'map_config' => [
                'provider' => config('cargotrace.map.provider', 'OpenStreetMap'),
                'tile_url' => config('cargotrace.map.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
                'attribution' => config('cargotrace.map.attribution'),
                'default_latitude' => (float) config('cargotrace.map.default_latitude', -2.5489),
                'default_longitude' => (float) config('cargotrace.map.default_longitude', 118.0149),
                'default_zoom' => (int) config('cargotrace.map.default_zoom', 5),
            ],
        ];
    }

    /**
     * Resolve separate weather contexts for Origin, Destination, and Latest Valid Tracking Location.
     *
     * @return array{
     *     originWeather: array<string, mixed>,
     *     destinationWeather: array<string, mixed>,
     *     latestTrackingWeather: array<string, mixed>,
     *     latestValidTrackingEvent: ?TrackingEvent
     * }
     */
    public function resolveShipmentWeatherContexts(Shipment $shipment, WeatherService $weatherService): array
    {
        $shipment->loadMissing([
            'originLocation',
            'destinationLocation',
            'trackingEvents' => fn ($q) => $q->with('location')->orderBy('occurred_at')->orderBy('id'),
        ]);

        $origin = $shipment->originLocation;
        $originWeather = ($origin && $this->isValidCoordinate($origin->latitude, $origin->longitude))
            ? $weatherService->getWeather(
                (float) $origin->latitude,
                (float) $origin->longitude,
                $origin->location_name,
                false,
                (string) $origin->city,
                (string) $origin->country
            )
            : $this->missingWeatherPayload($origin?->location_name ?? 'Lokasi Asal', (string) ($origin?->city ?? ''), (string) ($origin?->country ?? ''));

        $destination = $shipment->destinationLocation;
        $destinationWeather = ($destination && $this->isValidCoordinate($destination->latitude, $destination->longitude))
            ? $weatherService->getWeather(
                (float) $destination->latitude,
                (float) $destination->longitude,
                $destination->location_name,
                false,
                (string) $destination->city,
                (string) $destination->country
            )
            : $this->missingWeatherPayload($destination?->location_name ?? 'Lokasi Tujuan', (string) ($destination?->city ?? ''), (string) ($destination?->country ?? ''));

        $latestValidEvent = $shipment->trackingEvents
            ->reverse()
            ->first(fn (TrackingEvent $event): bool => $this->isValidCoordinate($event->latitude, $event->longitude));

        $latestTrackingWeather = $latestValidEvent
            ? $weatherService->getWeather(
                (float) $latestValidEvent->latitude,
                (float) $latestValidEvent->longitude,
                $latestValidEvent->resolvedLocationName() ?? 'Lokasi Pelacakan Terkini',
                false,
                (string) ($latestValidEvent->location?->city ?? ''),
                (string) ($latestValidEvent->location?->country ?? '')
            )
            : $this->missingWeatherPayload($shipment->currentLocationLabel() ?? 'Lokasi Pelacakan Terkini');

        return [
            'originWeather' => $originWeather,
            'destinationWeather' => $destinationWeather,
            'latestTrackingWeather' => $latestTrackingWeather,
            'latestValidTrackingEvent' => $latestValidEvent,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function missingWeatherPayload(string $locationName, string $city = '', string $country = ''): array
    {
        return [
            'ok' => false,
            'success' => false,
            'source' => 'Open-Meteo',
            'data_status' => 'error',
            'missing_coordinates' => true,
            'location_name' => $locationName,
            'city' => $city,
            'country' => $country,
            'error' => 'Cuaca tidak tersedia karena koordinat geografis tidak lengkap.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatLocationNode(?Location $location, string $role, Shipment $shipment): array
    {
        $roleUpper = strtoupper($role);
        $roleUpperId = CargoLabels::mapRoleLabel($roleUpper);
        $fallbackName = $role === 'origin' ? 'Lokasi Asal' : 'Lokasi Tujuan';

        if (! $location || ! $this->isValidCoordinate($location->latitude, $location->longitude)) {
            return [
                'marker_key' => $role,
                'role' => $role,
                'type' => $roleUpper,
                'role_label' => $roleUpper,
                'role_label_id' => $roleUpperId,
                'valid' => false,
                'shipment_number' => $shipment->shipment_number,
                'status' => $shipment->current_status,
                'status_label' => $shipment->statusLabel(),
                'name' => $location?->location_name ?? $fallbackName,
                'location_name' => $location?->location_name ?? $fallbackName,
                'city' => $location?->city ?? 'Tidak diketahui',
                'country' => $location?->country ?? 'Tidak diketahui',
                'address' => $location?->address ?? 'Alamat tidak tersedia',
                'latitude' => null,
                'longitude' => null,
                'lat_formatted' => null,
                'lng_formatted' => null,
                'coords_copy' => null,
                'missing_message' => 'Koordinat geografis tidak tersedia untuk lokasi ini.',
            ];
        }

        $lat = (float) $location->latitude;
        $lng = (float) $location->longitude;

        return [
            'marker_key' => $role,
            'role' => $role,
            'type' => $roleUpper,
            'role_label' => $roleUpper,
            'role_label_id' => $roleUpperId,
            'valid' => true,
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->current_status,
            'status_label' => $shipment->statusLabel(),
            'name' => $location->location_name,
            'location_name' => $location->location_name,
            'city' => $location->city,
            'country' => $location->country,
            'address' => $location->address,
            'latitude' => $lat,
            'longitude' => $lng,
            'lat_formatted' => sprintf('%.6f°', $lat),
            'lng_formatted' => sprintf('%.6f°', $lng),
            'coords_copy' => sprintf('%.6f, %.6f', $lat, $lng),
        ];
    }
}
