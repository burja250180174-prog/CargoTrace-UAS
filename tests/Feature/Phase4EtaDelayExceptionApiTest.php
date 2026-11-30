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
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase4EtaDelayExceptionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_eta_initialization_updates_and_role_authorization(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $expectedDeparture = now()->addDay()->startOfMinute();
        $expectedArrival = now()->addDays(5)->startOfMinute();

        $shipment = app(ShipmentService::class)->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight' => 450,
            'volume' => 3.5,
            'expected_departure' => $expectedDeparture,
            'expected_arrival' => $expectedArrival,
            'items' => [
                ['item_name' => 'Control Board', 'description' => 'Boxed', 'quantity' => 5, 'unit' => 'Boxes'],
            ],
        ], $operator);

        $this->assertTrue($shipment->estimated_arrival->equalTo($expectedArrival));

        // Customer cannot update ETA
        $this->actingAs($customer)
            ->post("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => $expectedArrival->copy()->addHours(3)->format('Y-m-d H:i:s'),
            ])
            ->assertForbidden();

        // Operator updates ETA -> ON_TIME when equal
        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => $expectedArrival->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect("/shipments/{$shipment->id}");

        $shipment->refresh();
        $this->assertEquals($operator->id, $shipment->eta_updated_by);
        $this->assertNotNull($shipment->eta_updated_at);

        $analysisOnTime = app(EtaService::class)->analyze($shipment);
        $this->assertEquals('ON_TIME', $analysisOnTime['delay_status']);
        $this->assertNull($analysisOnTime['delay_severity']);

        // Admin updates ETA earlier -> EARLY
        $this->actingAs($admin)
            ->post("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => $expectedArrival->copy()->subHours(2)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect("/shipments/{$shipment->id}");

        $shipment->refresh();
        $this->assertEquals($admin->id, $shipment->eta_updated_by);
        $analysisEarly = app(EtaService::class)->analyze($shipment);
        $this->assertEquals('EARLY', $analysisEarly['delay_status']);
        $this->assertFalse($analysisEarly['is_delayed']);
        $this->assertNull($analysisEarly['delay_severity']);
    }

    public function test_delay_severity_tiers_and_configurable_thresholds(): void
    {
        SystemSetting::setValue('delay_low_max_hours', '6');
        SystemSetting::setValue('delay_medium_max_hours', '24');

        $etaService = app(EtaService::class);
        $expected = now()->startOfHour();

        $low = $etaService->calculateDelay($expected, $expected->copy()->addHours(5));
        $this->assertEquals('DELAYED', $low['delay_status']);
        $this->assertEquals('LOW', $low['delay_severity']);
        $this->assertEquals(300, $low['delay_minutes']);
        $this->assertStringContainsString('5 hours', $low['delay_duration_label']);

        $medium = $etaService->calculateDelay($expected, $expected->copy()->addHours(12));
        $this->assertEquals('DELAYED', $medium['delay_status']);
        $this->assertEquals('MEDIUM', $medium['delay_severity']);

        $high = $etaService->calculateDelay($expected, $expected->copy()->addHours(30));
        $this->assertEquals('DELAYED', $high['delay_status']);
        $this->assertEquals('HIGH', $high['delay_severity']);

        // Change thresholds dynamically without code changes
        SystemSetting::setValue('delay_low_max_hours', '3');
        SystemSetting::setValue('delay_medium_max_hours', '10');

        $reclassified = $etaService->calculateDelay($expected, $expected->copy()->addHours(5));
        $this->assertEquals('MEDIUM', $reclassified['delay_severity']);
        $this->assertStringContainsString('LOW: 0–3h', $reclassified['threshold_used']);
    }

    public function test_exception_management_validation_timeline_integration_and_status_isolation(): void
    {
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'created_by' => $operator->id,
        ]);

        // Reject invalid type and severity
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'INVALID_TYPE',
            'severity' => 'CRITICAL',
            'description' => 'Invalid test',
        ])->assertSessionHasErrors(['exception_type', 'severity']);

        // Customer cannot create exception
        $this->actingAs($customer)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Unauthorized',
        ])->assertForbidden();

        $detectedAt = now()->subHours(2)->startOfMinute();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Random inspection requested by customs.',
            'detected_at' => $detectedAt->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $exception = ShipmentException::firstOrFail();
        $this->assertEquals(ShipmentException::STATUS_OPEN, $exception->status);
        $this->assertEquals($operator->id, $exception->reported_by);
        $this->assertTrue($exception->detected_at->equalTo($detectedAt));

        // Lifecycle status must NOT be altered by exception creation
        $this->assertEquals(Shipment::STATUS_IN_TRANSIT, $shipment->fresh()->current_status);

        // Timeline event recorded with EXCEPTION category
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_EXCEPTION,
        ]);

        // Reject invalid exception status update
        $this->actingAs($admin)->patch("/exceptions/{$exception->id}", [
            'status' => 'CLOSED_BAD',
        ])->assertSessionHasErrors('status');

        // Resolve exception and confirm resolution timeline event + preserved detected_at
        $this->actingAs($admin)->patch("/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Clearance certificate approved.',
        ])->assertRedirect("/exceptions/{$exception->id}");

        $exception->refresh();
        $this->assertEquals(ShipmentException::STATUS_RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertEquals($admin->id, $exception->resolved_by);
        $this->assertTrue($exception->detected_at->equalTo($detectedAt));
        $this->assertEquals(2, $shipment->trackingEvents()->where('event_category', TrackingEvent::CATEGORY_EXCEPTION)->count());

        // History and edit views render for authorized users
        $this->actingAs($operator)->get("/exceptions/{$exception->id}/edit")->assertOk();
        $this->actingAs($customer)->get("/shipments/{$shipment->id}/exceptions")->assertOk();
        $this->actingAs($customer)->get("/exceptions/{$exception->id}/edit")->assertForbidden();

        // Explicit log_tracking_event=0 skips writing an extra tracking event
        $eventCountBefore = $shipment->trackingEvents()->count();
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'DOCUMENTATION_ISSUE',
            'severity' => 'LOW',
            'description' => 'Internal note only without timeline event.',
            'log_tracking_event' => '0',
        ])->assertRedirect();

        $this->assertEquals($eventCountBefore, $shipment->trackingEvents()->count());
    }

    public function test_rest_api_authentication_registration_role_guard_and_all_endpoints(): void
    {
        $admin = User::factory()->admin()->create(['password' => Hash::make('Secret123!')]);
        $operator = User::factory()->operator()->create(['password' => Hash::make('Secret123!')]);
        $customerA = User::factory()->customer()->create(['password' => Hash::make('Secret123!')]);
        $customerB = User::factory()->customer()->create();

        // Public registration cannot assign admin or operator role
        $regRes = $this->postJson('/api/register', [
            'name' => 'Public User',
            'email' => 'public.reg@cargotrace.test',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER);

        $this->assertDatabaseHas('users', [
            'email' => 'public.reg@cargotrace.test',
            'role' => User::ROLE_CUSTOMER,
        ]);

        // Invalid login returns 401
        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJsonPath('success', false);

        // Login as Admin -> create Carrier & Location via API
        $adminToken = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'Secret123!',
        ])->assertOk()->json('data.token');

        $this->withToken($adminToken)->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'admin');

        $carrierId = $this->withToken($adminToken)->postJson('/api/carriers', [
            'carrier_name' => 'API Carrier',
            'carrier_code' => 'APIC',
            'contact_person' => 'John Doe',
            'email' => 'john@apic.test',
            'phone' => '+62 21 5550 1122',
            'address' => 'Jakarta',
            'is_active' => true,
        ])->assertCreated()->json('data.id');

        $originId = $this->withToken($adminToken)->postJson('/api/locations', [
            'location_name' => 'API Origin',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'address' => 'Port Road 1',
            'latitude' => -6.1045,
            'longitude' => 106.8805,
        ])->assertCreated()->json('data.id');

        $destId = $this->withToken($adminToken)->postJson('/api/locations', [
            'location_name' => 'API Dest',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'address' => 'Tuas 1',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
        ])->assertCreated()->json('data.id');

        // Operator cannot create carriers or locations -> 403
        $this->app['auth']->forgetGuards();
        $opToken = $this->postJson('/api/login', [
            'email' => $operator->email,
            'password' => 'Secret123!',
        ])->assertOk()->json('data.token');

        $this->app['auth']->forgetGuards();
        $this->withToken($opToken)->postJson('/api/carriers', [
            'carrier_name' => 'Denied',
            'carrier_code' => 'DENY',
            'contact_person' => 'X',
            'email' => 'x@x.test',
            'phone' => '123',
            'address' => 'X',
            'is_active' => true,
        ])->assertStatus(403);

        $this->withToken($opToken)->getJson('/api/carriers')->assertOk();
        $this->withToken($opToken)->getJson('/api/locations')->assertOk();

        // Operator creates shipment via API
        $shipmentId = $this->withToken($opToken)->postJson('/api/shipments', [
            'customer_id' => $customerA->id,
            'carrier_id' => $carrierId,
            'origin_location_id' => $originId,
            'destination_location_id' => $destId,
            'cargo_type' => 'Machinery',
            'weight' => 900,
            'volume' => 8.5,
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'items' => [
                ['item_name' => 'Turbine', 'description' => 'Crate', 'quantity' => 1, 'unit' => 'Unit'],
            ],
        ])->assertCreated()->json('data.id');

        // Ordinary PUT /api/shipments/{id} cannot arbitrarily change lifecycle status
        $this->withToken($opToken)->putJson("/api/shipments/{$shipmentId}", [
            'shipment_number' => Shipment::findOrFail($shipmentId)->shipment_number,
            'customer_id' => $customerA->id,
            'carrier_id' => $carrierId,
            'origin_location_id' => $originId,
            'destination_location_id' => $destId,
            'cargo_type' => 'Machinery Updated',
            'weight' => 920,
            'volume' => 8.5,
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'current_status' => Shipment::STATUS_DELIVERED,
            'items' => [
                ['item_name' => 'Turbine', 'description' => 'Crate', 'quantity' => 1, 'unit' => 'Unit'],
            ],
        ])->assertStatus(422);

        // Update ETA via API
        $this->withToken($opToken)->patchJson("/api/shipments/{$shipmentId}/eta", [
            'estimated_arrival' => now()->addDays(4)->addHours(10)->format('Y-m-d H:i:s'),
            'delay_reason' => 'Feeder delay',
        ])->assertOk()->assertJsonPath('data.delay_status', 'DELAYED')->assertJsonPath('data.delay_severity', 'MEDIUM');

        // Operator cannot delete shipment -> 403; Admin can delete
        $this->withToken($opToken)->deleteJson("/api/shipments/{$shipmentId}")->assertStatus(403);

        // Customer isolation & restrictions via API
        $otherShipment = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'created_by' => $operator->id,
        ]);

        $this->app['auth']->forgetGuards();
        $custToken = $this->postJson('/api/login', [
            'email' => $customerA->email,
            'password' => 'Secret123!',
        ])->assertOk()->json('data.token');

        $this->app['auth']->forgetGuards();
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentId}")->assertOk();
        $this->withToken($custToken)->getJson("/api/shipments/{$otherShipment->id}")->assertStatus(403);
        $this->withToken($custToken)->postJson("/api/shipments/{$shipmentId}/exceptions", [
            'exception_type' => 'DAMAGED',
            'severity' => 'LOW',
            'description' => 'Unauthorized',
        ])->assertStatus(403);
        $this->withToken($custToken)->patchJson("/api/shipments/{$shipmentId}/eta", [
            'estimated_arrival' => now()->addDays(6)->format('Y-m-d H:i:s'),
        ])->assertStatus(403);

        // Admin deletes shipment via API -> 200
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->deleteJson("/api/shipments/{$shipmentId}")->assertOk();
    }
}
