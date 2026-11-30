<?php

namespace App\Services;

class ExternalApiService
{
    public function __construct(
        private readonly GeocodingService $geocodingService,
        private readonly WeatherService $weatherService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function fetchWeather(float $latitude, float $longitude, string $locationName = ''): array
    {
        return $this->weatherService->getWeather($latitude, $longitude, $locationName);
    }

    /**
     * @return array<string, mixed>
     */
    public function geocode(string $query): array
    {
        $response = $this->geocodingService->search($query, 1);

        if (! $response['ok'] || empty($response['results'][0])) {
            return [
                'ok' => false,
                'error' => $response['error'] ?? 'Tidak ditemukan koordinat yang cocok untuk lokasi tersebut.',
            ];
        }

        $first = $response['results'][0];

        return [
            'ok' => true,
            'display_name' => $first['display_name'],
            'latitude' => $first['latitude'],
            'longitude' => $first['longitude'],
        ];
    }
}
