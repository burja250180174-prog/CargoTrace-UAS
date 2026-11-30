<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\ShipmentMapService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase5MapGeocodeWeatherTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_map_service_orders_markers_excludes_invalid_coordinates_and_handles_empty_history(): void
    {
        $operator = User::factory()->operator()->create();
        $origin = Location::factory()->create([
            'location_name' => 'Port of Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1045000,
            'longitude' => 106.8805000,
        ]);
        $destination = Location::factory()->create([
            'location_name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9555000,
            'longitude' => 4.0410000,
        ]);

        $shipment = Shipment::factory()->create([
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $mapService = app(ShipmentMapService::class);

        // Empty tracking history still returns origin -> destination polyline
        $emptyMap = $mapService->buildMapData($shipment);
        $this->assertTrue($emptyMap['origin']['valid']);
        $this->assertEquals(-6.1045, $emptyMap['origin']['latitude']);
        $this->assertTrue($emptyMap['destination']['valid']);
        $this->assertEquals(51.9555, $emptyMap['destination']['latitude']);
        $this->assertCount(0, $emptyMap['tracking_points']);
        $this->assertCount(2, $emptyMap['route_polyline']);

        // Add valid normal event, missing-coordinate event, invalid-coordinate event, and valid exception event
        $t0 = now()->subHours(5);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_HUB_ARRIVAL,
            'occurred_at' => $t0,
            'location_name' => 'Port of Singapore',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
            'description' => 'Arrived at Singapore',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
            'occurred_at' => $t0->copy()->addHour(),
            'location_name' => 'No Coords Checkpoint',
            'latitude' => null,
            'longitude' => null,
            'description' => 'Missing coordinates event',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
            'occurred_at' => $t0->copy()->addHours(2),
            'location_name' => 'Invalid Coords',
            'latitude' => 120.0000000,
            'longitude' => 100.0000000,
            'description' => 'Out-of-range coordinate event',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_EXCEPTION,
            'event_type' => TrackingEvent::TYPE_EXCEPTION,
            'occurred_at' => $t0->copy()->addHours(3),
            'location_name' => 'Suez Canal Anchorage',
            'latitude' => 29.9668000,
            'longitude' => 32.5498000,
            'description' => 'Vessel queue delay',
            'is_exception' => true,
            'created_by' => $operator->id,
        ]);

        $map = $mapService->buildMapData($shipment->fresh());

        $this->assertCount(2, $map['tracking_points']);
        $this->assertEquals(2, $map['excluded_events_count']);
        $this->assertTrue($map['has_incomplete_coordinates']);

        $this->assertEquals('Port of Singapore', $map['tracking_points'][0]['location_name']);
        $this->assertFalse($map['tracking_points'][0]['is_exception']);
        $this->assertFalse($map['tracking_points'][0]['is_latest']);

        $this->assertEquals('Suez Canal Anchorage', $map['tracking_points'][1]['location_name']);
        $this->assertTrue($map['tracking_points'][1]['is_exception']);
        $this->assertTrue($map['tracking_points'][1]['is_latest']);

        // Polyline: Origin + 2 valid events + Destination = 4 coordinates
        $this->assertCount(4, $map['route_polyline']);
        $this->assertCount(6, $map['location_panel_points']);
        $this->assertEquals('ORIGIN', $map['location_panel_points'][0]['role_label']);
        $this->assertEquals('DESTINATION', $map['location_panel_points'][5]['role_label']);
        $this->assertFalse($map['location_panel_points'][2]['valid']);
        $this->assertEquals(
            'Koordinat geografis tidak tersedia untuk lokasi ini.',
            $map['location_panel_points'][2]['missing_message']
        );
    }

    public function test_geocoding_service_handles_multiple_results_errors_and_confirmation_flow(): void
    {
        Cache::flush();

        Http::fake([
            'https://nominatim.openstreetmap.org/*' => Http::sequence()
                ->push([
                    [
                        'display_name' => 'Jakarta, Special Capital Region of Jakarta, Indonesia',
                        'name' => 'Jakarta',
                        'lat' => '-6.175392',
                        'lon' => '106.827153',
                        'address' => ['city' => 'Jakarta', 'country' => 'Indonesia'],
                    ],
                    [
                        'display_name' => 'North Jakarta, Indonesia',
                        'name' => 'North Jakarta',
                        'lat' => '-6.121435',
                        'lon' => '106.774124',
                        'address' => ['city' => 'Jakarta', 'country' => 'Indonesia'],
                    ],
                ], 200)
                ->push([], 200)
                ->push('not-valid-json', 200)
                ->push(['error' => 'Unauthorized'], 401)
                ->push(['error' => 'Rate limited'], 429)
                ->push([['display_name' => 'Bad Coords', 'lat' => '999', 'lon' => '500']], 200)
                ->whenEmpty(Http::response([], 500)),
        ]);

        $geo = app(GeocodingService::class);

        $multi = $geo->search('Jakarta, Indonesia', 5);
        $this->assertTrue($multi['ok']);
        $this->assertCount(2, $multi['results']);
        $this->assertEquals(-6.175392, $multi['results'][0]['latitude']);

        $empty = $geo->search('EmptyQueryResult1', 5);
        $this->assertFalse($empty['ok']);

        $invalidJson = $geo->search('InvalidJsonQuery2', 5);
        $this->assertFalse($invalidJson['ok']);

        $authFail = $geo->search('AuthFailQuery3', 5);
        $this->assertFalse($authFail['ok']);
        $this->assertEquals(401, $authFail['status_code']);

        $rateLimit = $geo->search('RateLimitQuery4', 5);
        $this->assertFalse($rateLimit['ok']);
        $this->assertEquals(429, $rateLimit['status_code']);

        $badCoords = $geo->search('BadCoordsQuery5', 5);
        $this->assertFalse($badCoords['ok']);

        // Timeout handling
        Http::fake([
            'https://nominatim.openstreetmap.org/*' => fn () => throw new ConnectionException('Connection timed out'),
        ]);
        $timedOut = $geo->search('TimeoutQuery6', 5);
        $this->assertFalse($timedOut['ok']);

        // Confirm endpoint protects existing coordinates unless explicitly confirmed
        $admin = User::factory()->admin()->create();
        $location = Location::factory()->create([
            'latitude' => -6.1000000,
            'longitude' => 106.8000000,
        ]);

        $this->actingAs($admin)
            ->patch("/locations/{$location->id}/geocode-confirm", [
                'latitude' => 51.9555000,
                'longitude' => 4.0410000,
            ])
            ->assertSessionHasErrors('confirmed');

        $this->assertEquals('-6.1000000', $location->fresh()->latitude);

        $this->actingAs($admin)
            ->patch("/locations/{$location->id}/geocode-confirm", [
                'latitude' => 51.9555000,
                'longitude' => 4.0410000,
                'confirmed' => '1',
            ])
            ->assertRedirect("/locations/{$location->id}");

        $this->assertEquals('51.9555000', $location->fresh()->latitude);
        $this->assertEquals('4.0410000', $location->fresh()->longitude);
    }

    public function test_weather_service_caches_falls_back_on_error_and_does_not_affect_eta(): void
    {
        Cache::flush();
        config()->set('cargotrace.external_apis.weather.api_key', 'SECRET_WEATHER_KEY_DO_NOT_LEAK');

        Http::fake([
            'https://api.open-meteo.com/*' => Http::sequence()
                ->push([
                    'timezone' => 'Asia/Jakarta',
                    'timezone_abbreviation' => 'GMT+7',
                    'current_units' => ['temperature_2m' => '°C'],
                    'current' => [
                        'temperature_2m' => 30.2,
                        'apparent_temperature' => 35.1,
                        'relative_humidity_2m' => 76,
                        'is_day' => 1,
                        'precipitation' => 0.4,
                        'rain' => 0.4,
                        'showers' => 0.0,
                        'cloud_cover' => 85,
                        'wind_speed_10m' => 18.5,
                        'wind_direction_10m' => 270,
                        'wind_gusts_10m' => 26.0,
                        'weather_code' => 61,
                        'time' => '2026-11-30T19:00',
                    ],
                ], 200)
                ->push([], 500)
                ->push(['current' => []], 200)
                ->push([
                    'timezone' => 'Asia/Jakarta',
                    'timezone_abbreviation' => 'GMT+7',
                    'current' => [
                        'temperature_2m' => 28.4,
                        'weather_code' => 2,
                        'time' => '2026-11-30T20:00',
                    ],
                ], 200),
        ]);

        $weatherService = app(WeatherService::class);

        $fresh = $weatherService->getWeather(-6.1045, 106.8805, 'Port of Tanjung Priok', false, 'Jakarta', 'Indonesia');
        $this->assertTrue($fresh['ok']);
        $this->assertFalse($fresh['cached']);
        $this->assertEquals('live', $fresh['data_status']);
        $this->assertEquals(30.2, $fresh['temperature_c']);
        $this->assertEquals(35.1, $fresh['apparent_temperature_c']);
        $this->assertEquals(76, $fresh['humidity_percent']);
        $this->assertEquals('W', $fresh['wind_direction_cardinal']);
        $this->assertEquals('Hujan', $fresh['condition']);
        $this->assertEquals('2026-11-30T19:00', $fresh['observed_at']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.open-meteo.com/v1/forecast')
                && ($request['timezone'] ?? '') === 'auto'
                && ($request['temperature_unit'] ?? '') === 'celsius'
                && ($request['wind_speed_unit'] ?? '') === 'kmh'
                && str_contains((string) ($request['current'] ?? ''), 'apparent_temperature')
                && str_contains((string) ($request['current'] ?? ''), 'cloud_cover')
                && str_contains((string) ($request['current'] ?? ''), 'wind_direction_10m');
        });

        // Second call within TTL hits fresh cache -> marked cached, never live
        $cached = $weatherService->getWeather(-6.1045, 106.8805, 'Port of Tanjung Priok', false, 'Jakarta', 'Indonesia');
        $this->assertTrue($cached['ok']);
        $this->assertTrue($cached['cached']);
        $this->assertFalse($cached['stale']);
        $this->assertEquals('cached', $cached['data_status']);

        // Simulate fresh cache expired and provider failing -> stale cache fallback returned
        Cache::forget('cargotrace.weather.fresh.v2.-6.1045.106.8805');
        $staleFallback = $weatherService->getWeather(-6.1045, 106.8805, 'Port of Tanjung Priok', false, 'Jakarta', 'Indonesia');
        $this->assertTrue($staleFallback['ok']);
        $this->assertTrue($staleFallback['stale']);
        $this->assertEquals('stale', $staleFallback['data_status']);
        $this->assertArrayHasKey('warning', $staleFallback);

        // Uncached coordinates with missing data -> clean failure without crash
        $missing = $weatherService->getWeather(10.0, 20.0, 'Uncached');
        $this->assertFalse($missing['ok']);
        $this->assertEquals('error', $missing['data_status']);

        // Partial Open-Meteo response preserves nulls for unavailable humidity/feels_like (never fabricates 0)
        $partial = $weatherService->getWeather(12.0, 22.0, 'PartialPort');
        $this->assertTrue($partial['ok']);
        $this->assertEquals('Cerah berawan', $partial['condition']);
        $this->assertNull($partial['humidity_percent']);
        $this->assertNull($partial['apparent_temperature_c']);

        // Timeout handling on uncached coordinates
        Http::fake([
            'https://api.open-meteo.com/*' => fn () => throw new ConnectionException('Timeout'),
        ]);
        $timeout = $weatherService->getWeather(15.0, 25.0, 'TimeoutLoc');
        $this->assertFalse($timeout['ok']);

        // Weather card rendering on shipment page shows all 3 panels and does NOT alter ETA/status
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => false,
        ]);

        $this->actingAs($customer)
            ->get("/shipments/{$shipment->id}/map")
            ->assertOk()
            ->assertSee('CUACA LOKASI ASAL')
            ->assertSee('CUACA LOKASI TUJUAN')
            ->assertSee('CUACA LOKASI TERKINI')
            ->assertSee('Cuaca tidak tersedia karena koordinat geografis tidak lengkap.')
            ->assertSee('Cuaca Terkini');

        $this->assertFalse((bool) $shipment->fresh()->is_delayed);
        $this->assertEquals(Shipment::STATUS_IN_TRANSIT, $shipment->fresh()->current_status);
    }

    public function test_map_geocode_and_weather_authorization_and_secret_protection(): void
    {
        Cache::flush();
        config()->set('cargotrace.external_apis.weather.api_key', 'TOP_SECRET_WEATHER_KEY');
        config()->set('cargotrace.external_apis.geocoding.api_key', 'TOP_SECRET_GEO_KEY');

        Http::fake([
            'https://api.open-meteo.com/*' => function ($request) {
                $lat = (float) ($request['latitude'] ?? 0);
                if (abs($lat - 1.2644) < 0.01) {
                    return Http::response([
                        'timezone' => 'Asia/Singapore',
                        'timezone_abbreviation' => 'GMT+8',
                        'current' => ['temperature_2m' => 28.1, 'wind_speed_10m' => 12.0, 'weather_code' => 1, 'time' => '2026-11-30T19:15'],
                    ], 200);
                }

                return Http::response([
                    'current' => ['temperature_2m' => 27.5, 'wind_speed_10m' => 11.0, 'weather_code' => 0, 'time' => '2026-11-30T19:00'],
                ], 200);
            },
            'https://nominatim.openstreetmap.org/*' => Http::response([
                ['display_name' => 'Singapore', 'name' => 'Singapore', 'lat' => '1.2644', 'lon' => '103.8220'],
            ], 200),
        ]);

        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $shipmentA = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'created_by' => $operator->id,
        ]);
        $shipmentB = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'created_by' => $operator->id,
        ]);

        // Unauthenticated API blocked -> 401
        $this->getJson("/api/shipments/{$shipmentA->id}/map")->assertStatus(401);
        $this->getJson('/api/locations/geocode?query=Jakarta')->assertStatus(401);
        $this->getJson('/api/weather?latitude=1&longitude=103')->assertStatus(401);

        // Customer A can access own map, cannot access Customer B's map or geocoding
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/map")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/map")->assertForbidden();
        $this->actingAs($customerA)->postJson('/geocode/lookup', ['query' => 'Jakarta'])->assertForbidden();
        $this->actingAs($customerA)->getJson("/api/shipments/{$shipmentB->id}/map")->assertStatus(403);
        $this->actingAs($customerA)->getJson('/api/locations/geocode?query=Jakarta')->assertStatus(403);

        // API responses never leak configured API keys; force=1 bypasses cache for live refresh
        $weatherJson = $this->actingAs($operator)->getJson('/api/weather?latitude=1.2644&longitude=103.8220')->assertOk()->getContent();
        $this->actingAs($operator)->getJson('/weather?latitude=1.2644&longitude=103.8220')->assertOk()->assertJsonPath('data.data_status', 'cached');
        $this->actingAs($operator)->getJson('/weather?latitude=1.2644&longitude=103.8220&force=1')->assertOk()
            ->assertJsonPath('data.data_status', 'live')
            ->assertJsonPath('data.temperature_c', 28.1)
            ->assertJsonPath('data.condition', 'Sebagian besar cerah');

        $geoJson = $this->actingAs($operator)->getJson('/api/locations/geocode?query=Singapore')->assertOk()->getContent();

        $this->assertStringNotContainsString('TOP_SECRET_WEATHER_KEY', $weatherJson);
        $this->assertStringNotContainsString('TOP_SECRET_GEO_KEY', $geoJson);
    }
}
