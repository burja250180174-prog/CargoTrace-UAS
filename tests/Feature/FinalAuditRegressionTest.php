<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\EtaService;
use App\Services\GeocodingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinalAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_recovery_flow_resets_password_revokes_tokens_and_rejects_reuse_and_expiry(): void
    {
        Notification::fake();

        $user = User::factory()->customer()->create([
            'email' => 'recovery.customer@cargotrace.test',
            'password' => Hash::make('OldStrongPass!123'),
        ]);

        $plainToken = $user->createToken('mobile-session')->plainTextToken;

        $this->get('/forgot-password')->assertOk();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ])->assertRedirect();

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken) {
            $capturedToken = $notification->token;

            return is_string($capturedToken) && $capturedToken !== '';
        });

        $this->get("/reset-password/{$capturedToken}?email={$user->email}")
            ->assertOk();

        // Weak password should be rejected without consuming the token.
        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        // Valid reset should update password, remove token, revoke Sanctum tokens, and write audit log.
        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'NewStrongPass!456',
            'password_confirmation' => 'NewStrongPass!456',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass!456', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PASSWORD_RESET',
            'entity_id' => $user->id,
        ]);

        // Reusing an already-consumed token must fail.
        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'AnotherPass!789',
            'password_confirmation' => 'AnotherPass!789',
        ])->assertSessionHasErrors('email');

        // Revoked Sanctum bearer token must be rejected.
        $this->withHeader('Authorization', 'Bearer '.$plainToken)
            ->getJson('/api/user')
            ->assertStatus(401);

        // Expired token (> 60 minutes) must be rejected.
        $expiredToken = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->post('/reset-password', [
            'token' => $expiredToken,
            'email' => $user->email,
            'password' => 'ExpiredTryPass!999',
            'password_confirmation' => 'ExpiredTryPass!999',
        ])->assertSessionHasErrors('email');

        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass!456', $user->password));
    }

    public function test_standalone_exception_store_requires_shipment_id_without_server_error(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)
            ->from('/exceptions/create')
            ->post('/exceptions', [
                'exception_type' => 'DELAY',
                'severity' => 'HIGH',
                'description' => 'Port congestion without shipment reference',
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors('shipment_id');

        $this->actingAs($operator)
            ->postJson('/exceptions', [
                'exception_type' => 'DELAY',
                'severity' => 'HIGH',
                'description' => 'Port congestion without shipment reference',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shipment_id']);
    }

    public function test_shipment_creation_restricts_initial_status_to_created(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $payload = [
            'shipment_number' => 'CT-2026-AUD001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight' => 1250.50,
            'volume' => 14.20,
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'items' => [
                [
                    'item_name' => 'Industrial Sensors',
                    'description' => 'Calibration batch',
                    'quantity' => 10,
                    'unit' => 'Crates',
                    'weight' => 1250.50,
                    'volume' => 14.20,
                ],
            ],
        ];

        $this->actingAs($operator)
            ->post('/shipments', $payload)
            ->assertSessionHasErrors('current_status');

        Sanctum::actingAs($operator);
        $this->postJson('/api/shipments', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_status']);

        unset($payload['current_status']);
        $this->postJson('/api/shipments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.current_status', Shipment::STATUS_CREATED);
    }

    public function test_api_shipment_update_allows_omitted_status_and_blocks_status_mutation(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        Sanctum::actingAs($operator);

        $this->putJson("/api/shipments/{$shipment->id}", [
            'shipment_number' => $shipment->shipment_number,
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => $shipment->cargo_type,
            'weight' => $shipment->weight,
            'volume' => $shipment->volume,
            'expected_departure' => $shipment->expected_departure->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(9)->format('Y-m-d H:i:s'),
            'notes' => 'Updated via API without current_status',
            'items' => [
                [
                    'item_name' => 'Updated Cargo Unit',
                    'description' => 'Updated manifest item',
                    'quantity' => 5,
                    'unit' => 'Pallets',
                    'weight' => 500,
                    'volume' => 4.5,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.current_status', Shipment::STATUS_CREATED);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'notes' => 'Updated via API without current_status',
        ]);

        $this->putJson("/api/shipments/{$shipment->id}", [
            'shipment_number' => $shipment->shipment_number,
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => $shipment->cargo_type,
            'weight' => $shipment->weight,
            'volume' => $shipment->volume,
            'expected_departure' => $shipment->expected_departure->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(9)->format('Y-m-d H:i:s'),
            'current_status' => Shipment::STATUS_BOOKED,
            'items' => [
                [
                    'item_name' => 'Updated Cargo Unit',
                    'description' => 'Updated manifest item',
                    'quantity' => 5,
                    'unit' => 'Pallets',
                    'weight' => 500,
                    'volume' => 4.5,
                ],
            ],
        ])->assertStatus(422);
    }

    public function test_web_shipment_update_status_transition_creates_matching_tracking_event(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        $this->actingAs($operator)
            ->put("/shipments/{$shipment->id}", [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => $shipment->cargo_type,
                'weight' => $shipment->weight,
                'volume' => $shipment->volume,
                'expected_departure' => $shipment->expected_departure->format('Y-m-d H:i:s'),
                'expected_arrival' => $shipment->expected_arrival->format('Y-m-d H:i:s'),
                'current_status' => Shipment::STATUS_BOOKED,
                'notes' => 'Booked via web edit',
                'items' => [
                    [
                        'item_name' => 'Booked Freight Unit',
                        'description' => 'Web manifest item',
                        'quantity' => 8,
                        'unit' => 'Crates',
                        'weight' => 800,
                        'volume' => 6.0,
                    ],
                ],
            ])
            ->assertRedirect();

        $shipment->refresh();
        $this->assertSame(Shipment::STATUS_BOOKED, $shipment->current_status);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
        ]);

        // Skipped invalid transition from BOOKED -> DELIVERED must fail.
        $this->actingAs($operator)
            ->from("/shipments/{$shipment->id}/edit")
            ->put("/shipments/{$shipment->id}", [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => $shipment->cargo_type,
                'weight' => $shipment->weight,
                'volume' => $shipment->volume,
                'expected_departure' => $shipment->expected_departure->format('Y-m-d H:i:s'),
                'expected_arrival' => $shipment->expected_arrival->format('Y-m-d H:i:s'),
                'current_status' => Shipment::STATUS_DELIVERED,
                'items' => [
                    [
                        'item_name' => 'Booked Freight Unit',
                        'description' => 'Web manifest item',
                        'quantity' => 8,
                        'unit' => 'Crates',
                        'weight' => 800,
                        'volume' => 6.0,
                    ],
                ],
            ])
            ->assertSessionHasErrors('current_status');

        $this->assertSame(Shipment::STATUS_BOOKED, $shipment->fresh()->current_status);
    }

    public function test_api_carrier_store_defaults_is_active_true_and_respects_explicit_false(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/carriers', [
            'carrier_name' => 'Default Active Carrier',
            'carrier_code' => 'DAC-001',
            'contact_person' => 'Rina Kusuma',
            'email' => 'ops@dac.example',
            'phone' => '+62-21-5550101',
            'address' => 'Jl. Pelabuhan No. 1, Jakarta',
        ])->assertCreated()
            ->assertJsonPath('data.is_active', true);

        $this->postJson('/api/carriers', [
            'carrier_name' => 'Explicit Inactive Carrier',
            'carrier_code' => 'EIC-002',
            'contact_person' => 'Budi Santoso',
            'email' => 'ops@eic.example',
            'phone' => '+62-21-5550102',
            'address' => 'Jl. Pelabuhan No. 2, Jakarta',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.is_active', false);

        $inactiveCarrier = Carrier::where('carrier_code', 'EIC-002')->firstOrFail();

        $this->actingAs($admin)
            ->put("/carriers/{$inactiveCarrier->id}", [
                'carrier_name' => 'Explicit Inactive Carrier',
                'carrier_code' => 'EIC-002',
                'contact_person' => 'Budi Santoso',
                'email' => 'ops@eic.example',
                'phone' => '+62-21-5550102',
                'address' => 'Jl. Pelabuhan No. 2, Jakarta',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $inactiveCarrier->fresh()->is_active);
    }

    public function test_exception_lifecycle_enforces_forward_status_transitions(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create([
            'created_by' => $operator->id,
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ShipmentException::TYPES[0],
            'severity' => ShipmentException::SEVERITIES[1],
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Customs inspection hold',
            'reported_by' => $operator->id,
            'detected_at' => now()->subHour(),
        ]);

        // OPEN -> INVESTIGATING succeeds
        $this->actingAs($operator)
            ->patch("/exceptions/{$exception->id}", [
                'status' => ShipmentException::STATUS_INVESTIGATING,
                'resolution_notes' => 'Assigned customs broker',
            ])
            ->assertRedirect();

        $this->assertSame(ShipmentException::STATUS_INVESTIGATING, $exception->fresh()->status);

        // INVESTIGATING -> OPEN rejected on Web and API
        $this->actingAs($operator)
            ->from("/exceptions/{$exception->id}/edit")
            ->patch("/exceptions/{$exception->id}", [
                'status' => ShipmentException::STATUS_OPEN,
            ])
            ->assertSessionHasErrors('status');

        Sanctum::actingAs($operator);
        $this->patchJson("/api/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_OPEN,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // INVESTIGATING -> RESOLVED succeeds and sets resolved_at
        $this->patchJson("/api/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Clearance released',
        ])->assertOk()
            ->assertJsonPath('data.status', ShipmentException::STATUS_RESOLVED);

        $this->assertNotNull($exception->fresh()->resolved_at);

        // RESOLVED -> RESOLVED (updating notes only) succeeds
        $this->patchJson("/api/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Clearance released and archived',
        ])->assertOk();

        // RESOLVED -> INVESTIGATING rejected
        $this->patchJson("/api/exceptions/{$exception->id}", [
            'status' => ShipmentException::STATUS_INVESTIGATING,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_geocoding_falls_back_to_display_name_segment_when_name_is_empty(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'name' => '',
                    'display_name' => 'Tanjung Priok, Jakarta Utara, DKI Jakarta, Indonesia',
                    'lat' => '-6.1045',
                    'lon' => '106.8803',
                    'type' => 'harbour',
                    'class' => 'seamark',
                ],
            ], 200),
        ]);

        $response = app(GeocodingService::class)->search('Tanjung Priok');

        $this->assertTrue($response['ok']);
        $this->assertCount(1, $response['results']);
        $this->assertSame('Tanjung Priok', $response['results'][0]['location_name']);
    }

    public function test_location_mutations_invalidate_dashboard_cache(): void
    {
        $admin = User::factory()->admin()->create();
        Cache::flush();

        $dashboardService = app(DashboardService::class);
        $initial = $dashboardService->getAnalytics($admin);
        $initialLocations = $initial['kpis']['total_locations'];

        $location = Location::factory()->create(['location_name' => 'Cache Bust Port']);

        $afterCreate = $dashboardService->getAnalytics($admin);
        $this->assertSame($initialLocations + 1, $afterCreate['kpis']['total_locations']);

        $location->delete();

        $afterDelete = $dashboardService->getAnalytics($admin);
        $this->assertSame($initialLocations, $afterDelete['kpis']['total_locations']);
    }

    public function test_eta_delay_severity_boundary_thresholds_match_configured_settings(): void
    {
        SystemSetting::updateOrCreate(
            ['setting_key' => 'delay_low_max_hours'],
            ['setting_value' => '6']
        );
        SystemSetting::updateOrCreate(
            ['setting_key' => 'delay_medium_max_hours'],
            ['setting_value' => '24']
        );

        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-12-01 12:00:00');

        $early = $etaService->calculateDelay($expected, $expected->copy()->subMinute());
        $this->assertSame('EARLY', $early['delay_status']);
        $this->assertFalse($early['is_delayed']);
        $this->assertNull($early['delay_severity']);

        $onTime = $etaService->calculateDelay($expected, $expected->copy());
        $this->assertSame('ON_TIME', $onTime['delay_status']);
        $this->assertFalse($onTime['is_delayed']);
        $this->assertNull($onTime['delay_severity']);

        $lowStart = $etaService->calculateDelay($expected, $expected->copy()->addMinute());
        $this->assertTrue($lowStart['is_delayed']);
        $this->assertSame('LOW', $lowStart['delay_severity']);

        $lowBoundary = $etaService->calculateDelay($expected, $expected->copy()->addMinutes(360));
        $this->assertTrue($lowBoundary['is_delayed']);
        $this->assertSame('LOW', $lowBoundary['delay_severity']);

        $mediumStart = $etaService->calculateDelay($expected, $expected->copy()->addMinutes(361));
        $this->assertTrue($mediumStart['is_delayed']);
        $this->assertSame('MEDIUM', $mediumStart['delay_severity']);

        $mediumBoundary = $etaService->calculateDelay($expected, $expected->copy()->addMinutes(1440));
        $this->assertTrue($mediumBoundary['is_delayed']);
        $this->assertSame('MEDIUM', $mediumBoundary['delay_severity']);

        $highStart = $etaService->calculateDelay($expected, $expected->copy()->addMinutes(1441));
        $this->assertTrue($highStart['is_delayed']);
        $this->assertSame('HIGH', $highStart['delay_severity']);
    }

    public function test_forgot_password_returns_identical_generic_response_for_registered_and_unregistered_emails(): void
    {
        Notification::fake();

        $user = User::factory()->customer()->create([
            'email' => 'known.customer@cargotrace.test',
        ]);

        $expectedMessage = 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi akan dikirimkan.';

        // Unregistered email must return generic status, no errors, no token row, and no email notification.
        $unregisteredResponse = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'unknown.person@cargotrace.test',
        ]);
        $unregisteredResponse->assertRedirect('/forgot-password')
            ->assertSessionHas('status', $expectedMessage)
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'unknown.person@cargotrace.test',
        ]);

        // Registered email must return the exact same user-facing status/message, while still issuing a reset token.
        $registeredResponse = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $registeredResponse->assertRedirect('/forgot-password')
            ->assertSessionHas('status', $expectedMessage)
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        // Repeat submit within broker cooldown must still return identical generic response without leaking existence.
        $repeatResponse = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $repeatResponse->assertRedirect('/forgot-password')
            ->assertSessionHas('status', $expectedMessage)
            ->assertSessionHasNoErrors();
    }

    public function test_tracking_create_dropdown_shows_only_valid_transitions_and_backend_blocks_bypass(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $createdShipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        $inTransitShipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $deliveredShipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_DELIVERED,
            'actual_arrival' => now(),
        ]);

        // Unselected view must render placeholder and no selectable status transitions yet.
        $unselectedHtml = $this->actingAs($operator)
            ->get('/tracking-events/create')
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/<select id="status"[^>]*disabled/', $unselectedHtml);
        $this->assertStringNotContainsString('<option value="CREATED"', $unselectedHtml);
        $this->assertStringNotContainsString('<option value="DELIVERED"', $unselectedHtml);

        // CREATED shipment must offer only CREATED and BOOKED in #status dropdown.
        $createdHtml = $this->actingAs($operator)
            ->get("/tracking-events/create?shipment_id={$createdShipment->id}")
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('<option value="CREATED"', $createdHtml);
        $this->assertStringContainsString('<option value="BOOKED"', $createdHtml);
        $this->assertStringNotContainsString('<option value="PICKED_UP"', $createdHtml);
        $this->assertStringNotContainsString('<option value="IN_TRANSIT"', $createdHtml);
        $this->assertStringNotContainsString('<option value="DELIVERED"', $createdHtml);

        // IN_TRANSIT shipment must offer only IN_TRANSIT and DELIVERED (no backward statuses).
        $inTransitHtml = $this->actingAs($operator)
            ->get("/tracking-events/create?shipment_id={$inTransitShipment->id}")
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('<option value="CREATED"', $inTransitHtml);
        $this->assertStringNotContainsString('<option value="BOOKED"', $inTransitHtml);
        $this->assertStringNotContainsString('<option value="PICKED_UP"', $inTransitHtml);
        $this->assertStringContainsString('<option value="IN_TRANSIT"', $inTransitHtml);
        $this->assertStringContainsString('<option value="DELIVERED"', $inTransitHtml);

        // DELIVERED shipment must offer zero next statuses and show terminal notice.
        $deliveredHtml = $this->actingAs($operator)
            ->get("/tracking-events/create?shipment_id={$deliveredShipment->id}")
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/<select id="status"[^>]*disabled/', $deliveredHtml);
        $this->assertStringContainsString('Tidak ada status lanjutan (Terkirim)', $deliveredHtml);
        $this->assertStringNotContainsString('<option value="DELIVERED"', $deliveredHtml);

        // Direct HTTP bypass attempts (backward transition or post-DELIVERED) remain blocked by backend.
        $this->actingAs($operator)
            ->from('/tracking-events/create')
            ->post('/tracking-events', [
                'shipment_id' => $inTransitShipment->id,
                'status' => Shipment::STATUS_BOOKED,
                'event_category' => 'NORMAL',
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Jakarta Port',
                'description' => 'Attempted backward transition',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($operator)
            ->from('/tracking-events/create')
            ->post('/tracking-events', [
                'shipment_id' => $deliveredShipment->id,
                'status' => Shipment::STATUS_DELIVERED,
                'event_category' => 'NORMAL',
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Jakarta Port',
                'description' => 'Attempted post-terminal event',
            ])
            ->assertSessionHasErrors('status');
    }
}
