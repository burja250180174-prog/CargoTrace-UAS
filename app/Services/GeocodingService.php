<?php

namespace App\Services;

use App\Services\Concerns\ResolvesExternalHttp;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeocodingService
{
    use ResolvesExternalHttp;

    /**
     * Search geographic coordinates for a location query via OpenStreetMap Nominatim.
     *
     * @return array{
     *     ok: bool,
     *     results: list<array{
     *         display_name: string,
     *         location_name: string,
     *         formatted_address: string,
     *         city: ?string,
     *         country: ?string,
     *         latitude: float,
     *         longitude: float
     *     }>,
     *     error?: string,
     *     status_code?: int
     * }
     */
    public function search(string $query, ?int $limit = null): array
    {
        $clean = trim($query);
        if ($clean === '') {
            return [
                'ok' => false,
                'results' => [],
                'error' => 'Kata kunci pencarian lokasi wajib diisi.',
                'status_code' => 422,
            ];
        }

        $maxResults = max(1, min(10, $limit ?? (int) config('cargotrace.external_apis.geocoding.limit', 5)));
        $cacheKey = 'cargotrace.geocode.'.md5(strtolower($clean).'|'.$maxResults);
        $ttlMinutes = max(1, (int) config('cargotrace.external_apis.geocoding.cache_ttl_minutes', 30));

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $url = (string) config('cargotrace.external_apis.geocoding.url', 'https://nominatim.openstreetmap.org/search');
        $userAgent = (string) config('cargotrace.external_apis.geocoding.user_agent', 'CargoTrace/1.0 (university-project)');
        $connectTimeout = (int) config('cargotrace.external_apis.geocoding.connect_timeout', 3);
        $timeout = (int) config('cargotrace.external_apis.geocoding.timeout', 8);

        try {
            $this->enforceNominatimRateLimit();

            $request = $this->buildExternalRequest($connectTimeout, $timeout, [
                'User-Agent' => $userAgent,
            ]);

            $params = [
                'q' => $clean,
                'format' => 'json',
                'addressdetails' => 1,
                'limit' => $maxResults,
            ];

            $apiKey = config('cargotrace.external_apis.geocoding.api_key');
            if (! empty($apiKey)) {
                $params['key'] = $apiKey;
            }

            $response = $request->get($url, $params);

            if (! $response->successful()) {
                $status = $response->status();
                Log::warning('CargoTrace geocoding provider error', ['status' => $status]);

                $message = match ($status) {
                    400 => 'Parameter permintaan geocoding ditolak oleh layanan penyedia.',
                    401, 403 => 'Autentikasi atau kebijakan akses layanan geocoding gagal.',
                    404 => 'Titik akhir layanan geocoding tidak ditemukan.',
                    429 => 'Batas permintaan geocoding tercapai. Silakan tunggu sebentar lalu coba lagi.',
                    default => "Layanan geocoding mengembalikan kode HTTP {$status}.",
                };

                return [
                    'ok' => false,
                    'results' => [],
                    'error' => $message,
                    'status_code' => $status,
                ];
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                return [
                    'ok' => false,
                    'results' => [],
                    'error' => 'Layanan geocoding mengembalikan respons JSON tidak valid.',
                ];
            }

            $normalized = [];
            foreach ($payload as $row) {
                if (! is_array($row) || ! isset($row['lat'], $row['lon'])) {
                    continue;
                }
                if (! is_numeric($row['lat']) || ! is_numeric($row['lon'])) {
                    continue;
                }

                $lat = round((float) $row['lat'], 7);
                $lng = round((float) $row['lon'], 7);

                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                    continue;
                }

                $address = is_array($row['address'] ?? null) ? $row['address'] : [];
                $displayName = (string) ($row['display_name'] ?? $clean);
                $shortName = trim(explode(',', $displayName)[0] ?? $clean);
                $rawName = trim((string) ($row['name'] ?? ''));

                $normalized[] = [
                    'display_name' => $displayName,
                    'location_name' => $rawName !== '' ? $rawName : $shortName,
                    'formatted_address' => $displayName,
                    'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['state'] ?? null,
                    'country' => $address['country'] ?? null,
                    'latitude' => $lat,
                    'longitude' => $lng,
                ];
            }

            if ($normalized === []) {
                return [
                    'ok' => false,
                    'results' => [],
                    'error' => 'Tidak ditemukan koordinat geografis yang valid untuk pencarian tersebut.',
                ];
            }

            $result = [
                'ok' => true,
                'results' => $normalized,
            ];

            Cache::put($cacheKey, $result, now()->addMinutes($ttlMinutes));

            return $result;
        } catch (Throwable $exception) {
            Log::warning('CargoTrace geocoding request exception', [
                'type' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'results' => [],
                'error' => 'Layanan geocoding mengalami batas waktu habis atau tidak dapat dihubungi.',
            ];
        }
    }

    /**
     * Respect OpenStreetMap Nominatim's 1 request/second application policy on live calls.
     */
    protected function enforceNominatimRateLimit(): void
    {
        if (App::runningUnitTests()) {
            return;
        }

        $lockKey = 'cargotrace.nominatim.last_request_ms';
        $lastMs = (float) Cache::get($lockKey, 0);
        $nowMs = microtime(true) * 1000.0;
        $elapsed = $nowMs - $lastMs;

        if ($lastMs > 0 && $elapsed < 1050.0) {
            usleep((int) ((1050.0 - $elapsed) * 1000));
        }

        Cache::put($lockKey, microtime(true) * 1000.0, now()->addMinutes(5));
    }
}
