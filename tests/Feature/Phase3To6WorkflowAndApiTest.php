<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExternalApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase3To6WorkflowAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_lifecycle_enforces_valid_transitions_and_preserves_history(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create([
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        // Invalid skip: CREATED -> DELIVERED
        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/tracking", [
                'event_type' => TrackingEvent::TYPE_DELIVERED,
                'status_after_event' => Shipment::STATUS_DELIVERED,
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Port A',
                'latitude' => 1.2644,
                'longitude' => 103.8220,
                'description' => 'Attempted skip',
            ])
            ->assertSessionHasErrors('status_after_event');

        // Valid sequential transitions: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $t0 = now();
        $steps = [
            [TrackingEvent::TYPE_BOOKED, Shipment::STATUS_BOOKED, $t0->copy()->addHour()],
            [TrackingEvent::TYPE_PICKED_UP, Shipment::STATUS_PICKED_UP, $t0->copy()->addHours(2)],
            [TrackingEvent::TYPE_IN_TRANSIT, Shipment::STATUS_IN_TRANSIT, $t0->copy()->addHours(3)],
            [TrackingEvent::TYPE_DELIVERED, Shipment::STATUS_DELIVERED, $t0->copy()->addHours(4)],
        ];

        foreach ($steps as [$type, $status, $time]) {
            $this->actingAs($operator)
                ->post("/shipments/{$shipment->id}/tracking", [
                    'event_type' => $type,
                    'status_after_event' => $status,
                    'occurred_at' => $time->format('Y-m-d H:i:s'),
                    'location_name' => "Hub {$status}",
                    'latitude' => 1.2644,
                    'longitude' => 103.8220,
                    'description' => "Milestone {$status}",
                ])
                ->assertRedirect("/shipments/{$shipment->id}");
        }

        $this->assertEquals(4, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->current_status);

        // Terminal DELIVERED rejects further transitions
        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/tracking", [
                'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
                'status_after_event' => Shipment::STATUS_IN_TRANSIT,
                'occurred_at' => $t0->copy()->addHours(5)->format('Y-m-d H:i:s'),
                'location_name' => 'Hub Reopen',
                'latitude' => 1.2644,
                'longitude' => 103.8220,
                'description' => 'Should fail',
            ])
            ->assertSessionHasErrors('status_after_event');
    }

    public function test_eta_service_calculates_delay_and_severity_tiers_deterministically(): void
    {
        SystemSetting::setValue('delay_low_max_hours', '6');
        SystemSetting::setValue('delay_medium_max_hours', '24');

        $etaService = app(EtaService::class);
        $expected = now()->startOfHour();

        $onTime = $etaService->calculateDelay($expected, $expected->copy()->subHour());
        $this->assertFalse($onTime['is_delayed']);
        $this->assertEquals(0, $onTime['delay_minutes']);
        $this->assertNull($onTime['delay_severity']);

        $low = $etaService->calculateDelay($expected, $expected->copy()->addHours(4));
        $this->assertTrue($low['is_delayed']);
        $this->assertEquals(240, $low['delay_minutes']);
        $this->assertEquals('LOW', $low['delay_severity']);

        $medium = $etaService->calculateDelay($expected, $expected->copy()->addHours(12));
        $this->assertTrue($medium['is_delayed']);
        $this->assertEquals(720, $medium['delay_minutes']);
        $this->assertEquals('MEDIUM', $medium['delay_severity']);

        $high = $etaService->calculateDelay($expected, $expected->copy()->addHours(36));
        $this->assertTrue($high['is_delayed']);
        $this->assertEquals(2160, $high['delay_minutes']);
        $this->assertEquals('HIGH', $high['delay_severity']);
    }

    public function test_exception_lifecycle_creates_customer_notification_and_resolves(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/exceptions", [
                'exception_type' => 'WEATHER_DELAY',
                'severity' => 'HIGH',
                'description' => 'Storm surge closed outer berth.',
                'log_tracking_event' => '1',
            ])
            ->assertRedirect();

        $exception = ShipmentException::firstOrFail();
        $this->assertEquals(ShipmentException::STATUS_OPEN, $exception->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_CREATED',
        ]);

        // Customer isolation on exceptions
        $this->actingAs($customer)->get("/exceptions/{$exception->id}")->assertOk();
        $this->actingAs($otherCustomer)->get("/exceptions/{$exception->id}")->assertForbidden();

        // Resolve exception
        $this->actingAs($operator)
            ->patch("/exceptions/{$exception->id}", [
                'status' => ShipmentException::STATUS_RESOLVED,
                'resolution_notes' => 'Berth reopened.',
            ])
            ->assertRedirect("/exceptions/{$exception->id}");

        $this->assertEquals(ShipmentException::STATUS_RESOLVED, $exception->fresh()->status);
        $this->assertNotNull($exception->fresh()->resolved_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'EXCEPTION_RESOLVED',
        ]);
    }

    public function test_operator_cannot_access_admin_users_settings_or_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($operator)->get('/admin/settings')->assertForbidden();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_external_api_service_handles_success_and_failure_gracefully(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::sequence()
                ->push(['current' => ['temperature_2m' => 29.4, 'wind_speed_10m' => 14.2, 'weather_code' => 2]], 200)
                ->push([], 503),
            'https://nominatim.openstreetmap.org/*' => Http::sequence()
                ->push([['display_name' => 'Jakarta, Indonesia', 'lat' => '-6.175392', 'lon' => '106.827153']], 200)
                ->push([], 200),
        ]);

        $service = app(ExternalApiService::class);

        $weatherOk = $service->fetchWeather(-6.10, 106.88);
        $this->assertTrue($weatherOk['ok']);
        $this->assertEquals(29.4, $weatherOk['temperature_c']);

        // Distinct coordinates avoid hitting the fresh/stale cache populated by the previous call.
        $weatherFail = $service->fetchWeather(-7.25, 112.75);
        $this->assertFalse($weatherFail['ok']);

        $geoOk = $service->geocode('Jakarta');
        $this->assertTrue($geoOk['ok']);
        $this->assertEquals(-6.175392, $geoOk['latitude']);

        $geoEmpty = $service->geocode('NonexistentPlaceXYZ');
        $this->assertFalse($geoEmpty['ok']);
    }

    public function test_sanctum_rest_api_endpoints_and_authorization(): void
    {
        $operator = User::factory()->operator()->create([
            'password' => Hash::make('ApiPass123!'),
        ]);
        $customerA = User::factory()->customer()->create([
            'password' => Hash::make('ApiPass123!'),
        ]);
        $customerB = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        // Unauthenticated -> 401
        $this->getJson('/api/shipments')->assertStatus(401);

        // Login via API
        $loginRes = $this->postJson('/api/login', [
            'email' => $operator->email,
            'password' => 'ApiPass123!',
        ])->assertOk();

        $operatorToken = $loginRes->json('data.token');
        $this->assertNotEmpty($operatorToken);

        // Operator creates shipment via API
        $createRes = $this->withToken($operatorToken)
            ->postJson('/api/shipments', [
                'customer_id' => $customerA->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => 'Electronics',
                'weight' => 500,
                'volume' => 4.2,
                'expected_departure' => now()->addDay()->toDateTimeString(),
                'expected_arrival' => now()->addDays(5)->toDateTimeString(),
                'items' => [
                    [
                        'item_name' => 'Router Batch',
                        'description' => 'Sealed boxes',
                        'quantity' => 10,
                        'unit' => 'Boxes',
                    ],
                ],
            ])
            ->assertCreated();

        $shipmentId = $createRes->json('data.id');

        // Validation error -> 422
        $this->withToken($operatorToken)
            ->postJson('/api/shipments', [])
            ->assertStatus(422);

        $this->travel(1)->minutes();

        // Tracking event via API
        $this->withToken($operatorToken)
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'event_type' => TrackingEvent::TYPE_BOOKED,
                'status_after_event' => Shipment::STATUS_BOOKED,
                'occurred_at' => now()->toDateTimeString(),
                'location_name' => 'Origin Terminal',
                'latitude' => 1.2644,
                'longitude' => 103.8220,
                'description' => 'Carrier slot confirmed via API.',
            ])
            ->assertCreated();

        $this->travel(1)->minutes();

        // Exception via API + update
        $exRes = $this->withToken($operatorToken)
            ->postJson("/api/shipments/{$shipmentId}/exceptions", [
                'exception_type' => 'PORT_CONGESTION',
                'severity' => 'MEDIUM',
                'description' => 'Berth queue via API.',
                'detected_at' => now()->toDateTimeString(),
            ])
            ->assertCreated();
        $exId = $exRes->json('data.id');

        $this->travel(1)->minutes();

        $this->withToken($operatorToken)
            ->patchJson("/api/exceptions/{$exId}", [
                'status' => ShipmentException::STATUS_RESOLVED,
                'resolution_notes' => 'Cleared.',
            ])
            ->assertOk();

        // Customer B cannot access Customer A's shipment -> 403
        $shipmentB = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'created_by' => $operator->id,
        ]);

        $custLogin = $this->postJson('/api/login', [
            'email' => $customerA->email,
            'password' => 'ApiPass123!',
        ])->assertOk();
        $custToken = $custLogin->json('data.token');

        $this->app['auth']->forgetGuards();

        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentId}")->assertOk();
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentB->id}")->assertStatus(403);
        $this->withToken($custToken)->getJson('/api/carriers')->assertStatus(403);

        // Logout revokes token
        $this->withToken($custToken)->postJson('/api/logout')->assertOk();
    }
}
