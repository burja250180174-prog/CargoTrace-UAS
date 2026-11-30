<?php

namespace App\Services;

use App\Services\Concerns\ResolvesExternalHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    use ResolvesExternalHttp;

    private const CACHE_VERSION = 'v2';

    /**
     * Retrieve actual current weather conditions from Open-Meteo Current Weather API.
     * Weather information uses atmospheric model output ("Cuaca Terkini") as contextual data only
     * and must never be used to modify ETA calculations or prove shipment delays.
     *
     * @return array<string, mixed>
     */
    public function getWeather(
        float $latitude,
        float $longitude,
        string $locationName = '',
        bool $forceRefresh = false,
        string $city = '',
        string $country = '',
    ): array {
        if (! is_finite($latitude) || ! is_finite($longitude) || $latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            return $this->errorPayload(
                $locationName,
                $city,
                $country,
                null,
                null,
                'Koordinat geografis tidak valid untuk pemeriksaan cuaca.'
            );
        }

        $roundedLat = round($latitude, 4);
        $roundedLng = round($longitude, 4);
        $freshKey = 'cargotrace.weather.fresh.'.self::CACHE_VERSION.".{$roundedLat}.{$roundedLng}";
        $staleKey = 'cargotrace.weather.stale.'.self::CACHE_VERSION.".{$roundedLat}.{$roundedLng}";
        $ttlMinutes = max(1, (int) config('cargotrace.external_apis.weather.cache_ttl_minutes', 15));

        if (! $forceRefresh && ($cached = Cache::get($freshKey))) {
            return $this->applyLocationContext($cached, $locationName, $city, $country, [
                'cached' => true,
                'stale' => false,
                'data_status' => 'cached',
            ]);
        }

        $url = (string) config('cargotrace.external_apis.weather.url', 'https://api.open-meteo.com/v1/forecast');
        $connectTimeout = (int) config('cargotrace.external_apis.weather.connect_timeout', 3);
        $timeout = (int) config('cargotrace.external_apis.weather.timeout', 8);

        try {
            $params = [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,rain,showers,weather_code,cloud_cover,wind_speed_10m,wind_direction_10m,wind_gusts_10m',
                'timezone' => 'auto',
                'temperature_unit' => 'celsius',
                'wind_speed_unit' => 'kmh',
            ];

            $apiKey = config('cargotrace.external_apis.weather.api_key');
            if (! empty($apiKey)) {
                $params['apikey'] = $apiKey;
            }

            $response = $this->buildExternalRequest($connectTimeout, $timeout)->get($url, $params);

            if (! $response->successful()) {
                $status = $response->status();
                Log::warning('CargoTrace weather provider HTTP error', ['status' => $status]);

                $httpMessage = match ($status) {
                    400 => 'Permintaan parameter cuaca ditolak oleh Open-Meteo (HTTP 400).',
                    401, 403 => "Autentikasi/akses penyedia cuaca gagal (HTTP {$status}).",
                    429 => 'Batas permintaan layanan cuaca tercapai (HTTP 429). Silakan coba lagi sebentar.',
                    default => "Penyedia cuaca mengembalikan status HTTP {$status}.",
                };

                return $this->fallbackOrError($staleKey, $locationName, $city, $country, $latitude, $longitude, $httpMessage, $status);
            }

            $payload = $response->json();
            if (! is_array($payload) || $payload === []) {
                return $this->fallbackOrError(
                    $staleKey,
                    $locationName,
                    $city,
                    $country,
                    $latitude,
                    $longitude,
                    'Penyedia cuaca mengembalikan respons JSON tidak valid atau kosong.'
                );
            }

            $current = $payload['current'] ?? null;
            if (! is_array($current) || ! isset($current['temperature_2m']) || ! is_numeric($current['temperature_2m'])) {
                return $this->fallbackOrError(
                    $staleKey,
                    $locationName,
                    $city,
                    $country,
                    $latitude,
                    $longitude,
                    'Data cuaca terkini tidak lengkap dari penyedia Open-Meteo.'
                );
            }

            $weatherCode = isset($current['weather_code']) && is_numeric($current['weather_code'])
                ? (int) $current['weather_code']
                : null;
            [$condition, $description, $iconType] = $weatherCode !== null
                ? $this->describeWeatherCode($weatherCode)
                : ['Data cuaca tersedia', 'Kondisi atmosfer tercatat oleh Open-Meteo.', 'variable'];

            $temp = round((float) $current['temperature_2m'], 1);
            $feelsLike = isset($current['apparent_temperature']) && is_numeric($current['apparent_temperature'])
                ? round((float) $current['apparent_temperature'], 1)
                : null;
            $humidity = isset($current['relative_humidity_2m']) && is_numeric($current['relative_humidity_2m'])
                ? (int) round((float) $current['relative_humidity_2m'])
                : null;
            $windSpeed = isset($current['wind_speed_10m']) && is_numeric($current['wind_speed_10m'])
                ? round((float) $current['wind_speed_10m'], 1)
                : null;
            $windDirDeg = isset($current['wind_direction_10m']) && is_numeric($current['wind_direction_10m'])
                ? (int) round((float) $current['wind_direction_10m'])
                : null;
            $windDirCardinal = $windDirDeg !== null ? $this->windDirectionCardinal($windDirDeg) : null;
            $windGusts = isset($current['wind_gusts_10m']) && is_numeric($current['wind_gusts_10m'])
                ? round((float) $current['wind_gusts_10m'], 1)
                : null;
            $precipitation = isset($current['precipitation']) && is_numeric($current['precipitation'])
                ? round((float) $current['precipitation'], 2)
                : null;
            $rain = isset($current['rain']) && is_numeric($current['rain'])
                ? round((float) $current['rain'], 2)
                : null;
            $showers = isset($current['showers']) && is_numeric($current['showers'])
                ? round((float) $current['showers'], 2)
                : null;
            $cloudCover = isset($current['cloud_cover']) && is_numeric($current['cloud_cover'])
                ? (int) round((float) $current['cloud_cover'])
                : null;
            $isDay = array_key_exists('is_day', $current) ? ((int) $current['is_day'] === 1) : true;

            $observedAt = isset($current['time']) && is_string($current['time']) && $current['time'] !== ''
                ? $current['time']
                : null;
            $timezone = (string) ($payload['timezone'] ?? 'UTC');
            $timezoneAbbr = (string) ($payload['timezone_abbreviation'] ?? '');
            $fetchedIso = now()->toIso8601String();
            $fetchedLabel = now()->format('d M Y, H:i:s T');

            $data = [
                'ok' => true,
                'success' => true,
                'source' => 'Open-Meteo',
                'data_status' => 'live',
                'cached' => false,
                'stale' => false,
                'location_name' => $locationName,
                'city' => $city,
                'country' => $country,
                'latitude' => round($latitude, 6),
                'longitude' => round($longitude, 6),
                'timezone' => $timezone,
                'timezone_abbreviation' => $timezoneAbbr,
                'units' => is_array($payload['current_units'] ?? null) ? $payload['current_units'] : [
                    'temperature_2m' => '°C',
                    'relative_humidity_2m' => '%',
                    'apparent_temperature' => '°C',
                    'precipitation' => 'mm',
                    'cloud_cover' => '%',
                    'wind_speed_10m' => 'km/h',
                ],
                'location' => [
                    'name' => $locationName,
                    'city' => $city,
                    'country' => $country,
                    'latitude' => round($latitude, 6),
                    'longitude' => round($longitude, 6),
                ],
                'current' => [
                    'temperature' => $temp,
                    'feels_like' => $feelsLike,
                    'humidity' => $humidity,
                    'weather_code' => $weatherCode,
                    'condition' => $condition,
                    'description' => $description,
                    'icon_type' => $iconType,
                    'is_day' => $isDay,
                    'wind_speed' => $windSpeed,
                    'wind_direction' => $windDirDeg,
                    'wind_direction_cardinal' => $windDirCardinal,
                    'wind_gusts' => $windGusts,
                    'precipitation' => $precipitation,
                    'rain' => $rain,
                    'showers' => $showers,
                    'cloud_cover' => $cloudCover,
                    'time' => $observedAt,
                ],
                // Top-level convenience properties preserved across UI & existing checks
                'temperature_c' => $temp,
                'apparent_temperature_c' => $feelsLike,
                'humidity_percent' => $humidity,
                'weather_code' => $weatherCode,
                'condition' => $condition,
                'description' => $description,
                'icon_type' => $iconType,
                'is_day' => $isDay,
                'wind_speed_kmh' => $windSpeed,
                'wind_direction_deg' => $windDirDeg,
                'wind_direction_cardinal' => $windDirCardinal,
                'wind_gusts_kmh' => $windGusts,
                'precipitation_mm' => $precipitation,
                'rain_mm' => $rain,
                'showers_mm' => $showers,
                'cloud_cover_percent' => $cloudCover,
                'observed_at' => $observedAt,
                'fetched_at' => $fetchedIso,
                'fetched_at_label' => $fetchedLabel,
                'updated_at' => now()->format('d M Y, H:i'),
            ];

            Cache::put($freshKey, $data, now()->addMinutes($ttlMinutes));
            Cache::put($staleKey, $data, now()->addHours(6));

            return $data;
        } catch (Throwable $exception) {
            Log::warning('CargoTrace weather request exception', [
                'type' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->fallbackOrError(
                $staleKey,
                $locationName,
                $city,
                $country,
                $latitude,
                $longitude,
                'Koneksi ke layanan Open-Meteo gagal atau mengalami timeout.'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function fallbackOrError(
        string $staleKey,
        string $locationName,
        string $city,
        string $country,
        float $latitude,
        float $longitude,
        string $error,
        ?int $statusCode = null
    ): array {
        if ($stale = Cache::get($staleKey)) {
            return $this->applyLocationContext($stale, $locationName, $city, $country, [
                'cached' => true,
                'stale' => true,
                'data_status' => 'stale',
                'warning' => "Pembaruan langsung gagal ({$error}). Menampilkan data cache terakhir.",
            ]);
        }

        return $this->errorPayload($locationName, $city, $country, $latitude, $longitude, $error, $statusCode);
    }

    /**
     * @param  array<string, mixed>  $cached
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function applyLocationContext(
        array $cached,
        string $locationName,
        string $city,
        string $country,
        array $overrides
    ): array {
        $resolvedName = $locationName !== '' ? $locationName : ($cached['location_name'] ?? '');
        $resolvedCity = $city !== '' ? $city : ($cached['city'] ?? '');
        $resolvedCountry = $country !== '' ? $country : ($cached['country'] ?? '');

        $locationBlock = array_merge($cached['location'] ?? [], [
            'name' => $resolvedName,
            'city' => $resolvedCity,
            'country' => $resolvedCountry,
        ]);

        return array_merge($cached, [
            'location_name' => $resolvedName,
            'city' => $resolvedCity,
            'country' => $resolvedCountry,
            'location' => $locationBlock,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    protected function errorPayload(
        string $locationName,
        string $city,
        string $country,
        ?float $latitude,
        ?float $longitude,
        string $error,
        ?int $statusCode = null
    ): array {
        return array_filter([
            'ok' => false,
            'success' => false,
            'source' => 'Open-Meteo',
            'data_status' => 'error',
            'cached' => false,
            'stale' => false,
            'location_name' => $locationName,
            'city' => $city,
            'country' => $country,
            'latitude' => $latitude !== null ? round($latitude, 6) : null,
            'longitude' => $longitude !== null ? round($longitude, 6) : null,
            'location' => [
                'name' => $locationName,
                'city' => $city,
                'country' => $country,
                'latitude' => $latitude !== null ? round($latitude, 6) : null,
                'longitude' => $longitude !== null ? round($longitude, 6) : null,
            ],
            'error' => $error,
            'status_code' => $statusCode,
        ], fn (mixed $v): bool => $v !== null);
    }

    /**
     * Map WMO weather interpretation codes to clear Indonesian labels, descriptions, and icon keys.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function describeWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['Cerah', 'Langit cerah dengan jarak pandang baik tanpa presipitasi.', 'clear'],
            $code === 1 => ['Sebagian besar cerah', 'Langit sebagian besar cerah dengan sedikit awan.', 'mostly_clear'],
            $code === 2 => ['Cerah berawan', 'Sebagian berawan dengan kondisi cerah berawan.', 'partly_cloudy'],
            $code === 3 => ['Berawan', 'Tutupan awan merata di area sekitar lokasi.', 'cloudy'],
            in_array($code, [45, 48], true) => ['Berkabut', 'Kabut atau embun menurunkan visibilitas permukaan.', 'fog'],
            in_array($code, [51, 53, 55], true) => ['Gerimis', 'Hujan gerimis ringan terjadi di sekitar koordinat.', 'drizzle'],
            in_array($code, [56, 57], true) => ['Gerimis beku', 'Gerimis beku dengan suhu permukaan rendah.', 'drizzle'],
            in_array($code, [61, 63, 65], true) => ['Hujan', 'Curah hujan aktif teramati di area sekitar.', 'rain'],
            in_array($code, [66, 67], true) => ['Hujan beku', 'Hujan beku pada suhu dingin di permukaan.', 'rain'],
            in_array($code, [71, 73, 75], true) => ['Salju', 'Presipitasi salju teramati di sekitar lokasi.', 'snow'],
            $code === 77 => ['Butiran salju', 'Butiran salju halus turun di area sekitar.', 'snow'],
            in_array($code, [80, 81, 82], true) => ['Hujan lokal', 'Hujan lokal/showers dengan intensitas berubah-ubah.', 'showers'],
            in_array($code, [85, 86], true) => ['Hujan salju', 'Hujan salju lokal dengan intensitas bervariasi.', 'snow'],
            $code === 95 => ['Badai petir', 'Aktivitas badai petir terdeteksi di area sekitar.', 'thunderstorm'],
            in_array($code, [96, 99], true) => ['Badai petir dengan hujan es', 'Badai petir kuat disertai potensi hujan es.', 'thunderstorm'],
            default => ['Kondisi bervariasi', 'Observasi cuaca model Open-Meteo tersedia.', 'variable'],
        };
    }

    public function windDirectionCardinal(int $degrees): string
    {
        $compass = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
        $normalized = (($degrees % 360) + 360) % 360;
        $index = (int) round($normalized / 22.5) % 16;

        return $compass[$index];
    }
}
