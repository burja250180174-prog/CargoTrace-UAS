<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase7SecurityAndReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_csp_nonces_are_enforced_on_web_and_api_responses(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 28.5,
                    'apparent_temperature' => 31.0,
                    'relative_humidity_2m' => 75,
                    'weather_code' => 1,
                    'wind_speed_10m' => 12.0,
                    'wind_direction_10m' => 90,
                    'precipitation' => 0.0,
                    'cloud_cover' => 20,
                    'is_day' => 1,
                ],
                'timezone_abbreviation' => 'WIB',
            ], 200),
        ]);

        $loginResponse = $this->get('/login')->assertOk();
        $loginResponse->assertHeader('X-Frame-Options', 'DENY');
        $loginResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $loginResponse->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $loginResponse->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

        $loginCsp = (string) $loginResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $loginCsp);
        $this->assertStringContainsString("frame-ancestors 'none'", $loginCsp);
        $this->assertStringContainsString("object-src 'none'", $loginCsp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $loginCsp);

        // Authenticated map view renders inline scripts with the matching per-request CSP nonce
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create(['created_by' => $operator->id]);

        $mapResponse = $this->actingAs($operator)->get("/shipments/{$shipment->id}/map")->assertOk();
        $mapCsp = (string) $mapResponse->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $mapCsp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $mapCsp, $matches);
        $nonce = $matches[1] ?? '';
        $this->assertNotEmpty($nonce);
        $mapResponse->assertSee("<script nonce=\"{$nonce}\">", false);

        // API responses enforce strict API CSP & no-store caching
        $apiResponse = $this->getJson('/api/health')->assertOk();
        $apiResponse->assertHeader('X-Frame-Options', 'DENY');
        $apiResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $apiResponse->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        $this->assertStringContainsString('no-store', (string) $apiResponse->headers->get('Cache-Control'));
    }

    public function test_authentication_rate_limiting_and_failed_login_audit_logs(): void
    {
        RateLimiter::clear('login');
        RateLimiter::clear('password-reset');

        $user = User::factory()->customer()->create([
            'email' => 'throttle.user@cargotrace.test',
            'password' => Hash::make('StrongPass123!'),
        ]);

        // 5 failed web login attempts allowed, recorded cleanly in audit logs; 6th returns 429
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'THROTTLE.USER@cargotrace.test',
                'password' => 'WrongPassword1',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(
            5,
            AuditLog::where('action', 'LOGIN_FAILED')->count()
        );

        $this->post('/login', [
            'email' => 'throttle.user@cargotrace.test',
            'password' => 'WrongPassword1',
        ])->assertStatus(429);

        // API login throttling (keyed per normalized email + IP) returns 429 JSON
        $apiUser = User::factory()->customer()->create([
            'email' => 'api.throttle@cargotrace.test',
            'password' => Hash::make('StrongPass123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $apiUser->email,
                'password' => 'BadSecret123',
            ])->assertStatus(401);
        }

        $this->assertSame(
            5,
            AuditLog::where('action', 'API_LOGIN_FAILED')->where('user_id', $apiUser->id)->count()
        );

        $this->postJson('/api/login', [
            'email' => $apiUser->email,
            'password' => 'BadSecret123',
        ])->assertStatus(429)
            ->assertJsonPath('success', false);

        // Forgot-password endpoint enforces rate limit while preserving generic anti-enumeration response
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', [
                'email' => 'reset.throttle@cargotrace.test',
            ])->assertRedirect()
                ->assertSessionHas('status', 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi akan dikirimkan.')
                ->assertSessionHasNoErrors();
        }

        $this->post('/forgot-password', [
            'email' => 'reset.throttle@cargotrace.test',
        ])->assertStatus(429);
    }

    public function test_strong_password_policy_email_normalization_and_mass_assignment_protection(): void
    {
        // Weak passwords rejected on web & API registration (guest)
        foreach (['short1A', 'alllowercase1', 'ALLUPPERCASE1', 'NoNumbersHere'] as $weak) {
            $this->post('/register', [
                'name' => 'Weak User',
                'email' => 'weak@cargotrace.test',
                'password' => $weak,
                'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');

            $this->postJson('/api/register', [
                'name' => 'Weak User',
                'email' => 'weak.api@cargotrace.test',
                'password' => $weak,
                'password_confirmation' => $weak,
            ])->assertStatus(422)
                ->assertJsonValidationErrors('password');
        }

        // Valid strong registration cannot spoof role or is_active and normalizes email
        $this->post('/register', [
            'name' => 'Legit Customer',
            'email' => '  LEGIT.Customer@CargoTrace.Test ',
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect('/customer/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'legit.customer@cargotrace.test',
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        // Admin user provisioning also enforces strong passwords
        $admin = User::factory()->admin()->create();
        foreach (['short1A', 'alllowercase1', 'ALLUPPERCASE1', 'NoNumbersHere'] as $weak) {
            $this->actingAs($admin)->post('/admin/users', [
                'name' => 'Weak Managed',
                'email' => 'weak.managed@cargotrace.test',
                'role' => User::ROLE_OPERATOR,
                'password' => $weak,
                'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');
        }
    }

    public function test_sanctum_token_expiration_and_revocation_on_deactivation_or_password_reset(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->customer()->create([
            'email' => 'lifecycle.api@cargotrace.test',
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);

        // 1. Issue API token -> valid immediately, then expires after configured TTL
        $token1 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])->assertOk()->json('data.token');

        $this->withToken($token1)->getJson('/api/user')->assertOk();

        $expirationMinutes = (int) config('sanctum.expiration', 1440);
        $this->assertGreaterThan(0, $expirationMinutes);

        $this->travel($expirationMinutes + 5)->minutes();
        $this->app['auth']->forgetGuards();

        $this->withToken($token1)->getJson('/api/user')->assertStatus(401);

        // Reset time and issue a fresh token, then reset password -> revokes all existing tokens
        $this->travelBack();
        $token2 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])->assertOk()->json('data.token');

        $this->assertGreaterThan(0, $user->tokens()->count());

        $this->flushHeaders();
        $this->app['auth']->shouldUse('web');
        $this->app['auth']->forgetGuards();

        $resetToken = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'RotatedPass456!',
            'password_confirmation' => 'RotatedPass456!',
        ])->assertRedirect('/login');

        $this->assertSame(0, $user->fresh()->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PASSWORD_RESET',
            'user_id' => $user->id,
        ]);

        $this->app['auth']->forgetGuards();
        $this->withToken($token2)->getJson('/api/user')->assertStatus(401);

        // 2. Login with new password -> admin deactivates user -> token revoked immediately
        $token3 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'RotatedPass456!',
        ])->assertOk()->json('data.token');

        $this->assertSame(1, $user->fresh()->tokens()->count());

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => false,
        ])->assertRedirect('/admin/users');

        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame(0, $user->fresh()->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'USER_DEACTIVATED',
            'entity_id' => $user->id,
        ]);

        $this->app['auth']->forgetGuards();
        $this->withToken($token3)->getJson('/api/user')->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'RotatedPass456!',
        ])->assertStatus(403);
    }

    public function test_rbac_and_idor_enforcement_across_web_and_api_resources(): void
    {
        $admin = User::factory()->admin()->create(['password' => Hash::make('StrongPass123!')]);
        $operator = User::factory()->operator()->create(['password' => Hash::make('StrongPass123!')]);
        $customerA = User::factory()->customer()->create(['password' => Hash::make('StrongPass123!')]);
        $customerB = User::factory()->customer()->create(['password' => Hash::make('StrongPass123!')]);

        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $shipmentA = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $shipmentB = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $eventB = TrackingEvent::create([
            'shipment_id' => $shipmentB->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now(),
            'location_name' => 'Priok Hub',
            'description' => 'Private B checkpoint',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $exceptionB = ShipmentException::create([
            'shipment_id' => $shipmentB->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Private B exception',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);

        $notifB = AppNotification::create([
            'user_id' => $customerB->id,
            'shipment_id' => $shipmentB->id,
            'exception_id' => $exceptionB->id,
            'type' => AppNotification::TYPE_EXCEPTION_CREATED,
            'event_key' => 'idor-notif-b',
            'title' => 'Private Alert',
            'message' => 'Confidential B message',
            'is_read' => false,
        ]);

        // Customer A blocked on Customer B's resources & operational/admin routes (Web)
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/map")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/tracking")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/exceptions")->assertForbidden();
        $this->actingAs($customerA)->get("/tracking-events/{$eventB->id}")->assertForbidden();
        $this->actingAs($customerA)->get("/exceptions/{$exceptionB->id}")->assertForbidden();
        $this->actingAs($customerA)->get("/exceptions/{$exceptionB->id}/edit")->assertForbidden();
        $this->actingAs($customerA)->patch("/exceptions/{$exceptionB->id}", ['status' => ShipmentException::STATUS_RESOLVED])->assertForbidden();
        $this->actingAs($customerA)->post('/geocode/lookup', ['query' => 'Jakarta'])->assertForbidden();
        $this->actingAs($customerA)->get("/notifications/{$notifB->id}/open")->assertForbidden();
        $this->actingAs($customerA)->post("/notifications/{$notifB->id}/read")->assertForbidden();
        $this->actingAs($customerA)->post("/notifications/{$notifB->id}/unread")->assertForbidden();
        $this->actingAs($customerA)->delete("/notifications/{$notifB->id}")->assertForbidden();

        // API IDOR checks for Customer A
        $custAToken = $this->postJson('/api/login', [
            'email' => $customerA->email,
            'password' => 'StrongPass123!',
        ])->assertOk()->json('data.token');

        $this->app['auth']->forgetGuards();
        $this->withToken($custAToken)->getJson("/api/shipments/{$shipmentB->id}")->assertStatus(403);
        $this->withToken($custAToken)->getJson("/api/shipments/{$shipmentB->id}/tracking")->assertStatus(403);
        $this->withToken($custAToken)->getJson("/api/shipments/{$shipmentB->id}/map")->assertStatus(403);
        $this->withToken($custAToken)->getJson("/api/shipments/{$shipmentB->id}/exceptions")->assertStatus(403);
        $this->withToken($custAToken)->postJson('/api/shipments', [])->assertStatus(403);
        $this->withToken($custAToken)->putJson("/api/shipments/{$shipmentA->id}", [])->assertStatus(403);
        $this->withToken($custAToken)->patchJson("/api/shipments/{$shipmentA->id}/eta", ['estimated_arrival' => now()->addDay()])->assertStatus(403);
        $this->withToken($custAToken)->deleteJson("/api/shipments/{$shipmentA->id}")->assertStatus(403);
        $this->withToken($custAToken)->patchJson("/api/exceptions/{$exceptionB->id}", ['status' => ShipmentException::STATUS_RESOLVED])->assertStatus(403);
        $this->withToken($custAToken)->getJson('/api/locations')->assertStatus(403);
        $this->withToken($custAToken)->postJson('/api/locations', [])->assertStatus(403);
        $this->withToken($custAToken)->postJson('/api/carriers', [])->assertStatus(403);
        $this->withToken($custAToken)->getJson('/api/locations/geocode?query=Jakarta')->assertStatus(403);

        // Operator cannot invoke admin-only endpoints (Web & API)
        $this->actingAs($operator)->patch("/locations/{$origin->id}/geocode-confirm", [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'confirmed' => true,
        ])->assertForbidden();

        $opToken = $this->postJson('/api/login', [
            'email' => $operator->email,
            'password' => 'StrongPass123!',
        ])->assertOk()->json('data.token');

        $this->app['auth']->forgetGuards();
        $this->withToken($opToken)->deleteJson("/api/shipments/{$shipmentA->id}")->assertStatus(403);
        $this->withToken($opToken)->postJson('/api/locations', [])->assertStatus(403);
        $this->withToken($opToken)->postJson('/api/carriers', [])->assertStatus(403);
    }

    public function test_stored_xss_payloads_are_safely_escaped_in_rendered_views(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([], 503),
        ]);

        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create([
            'name' => '<script>alert("xss-user")</script>',
        ]);

        $xssLocation = Location::factory()->create([
            'location_name' => 'Port <script>alert("xss-loc")</script>',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'address' => '<img src=x onerror=alert("xss-addr")>',
            'latitude' => -6.1045,
            'longitude' => 106.8805,
        ]);

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'origin_location_id' => $xssLocation->id,
            'cargo_type' => '<script>alert("xss-cargo")</script>',
            'notes' => '"><script>alert("xss-note")</script>',
            'created_by' => $operator->id,
        ]);

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now(),
            'location_id' => $xssLocation->id,
            'location_name' => $xssLocation->location_name,
            'latitude' => -6.1045,
            'longitude' => 106.8805,
            'description' => '<script>alert("xss-event")</script>',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => '<script>alert("xss-ex")</script>',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);

        AppNotification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'exception_id' => $exception->id,
            'type' => AppNotification::TYPE_EXCEPTION_CREATED,
            'event_key' => 'xss-notif-1',
            'title' => '<script>alert("xss-notif-title")</script>',
            'message' => '<script>alert("xss-notif-msg")</script>',
            'is_read' => false,
        ]);

        $indexRes = $this->actingAs($customer)->get('/shipments')->assertOk();
        $indexRes->assertDontSee('<script>alert("xss-cargo")</script>', false);
        $indexRes->assertSee('&lt;script&gt;alert(&quot;xss-cargo&quot;)&lt;/script&gt;', false);

        $mapRes = $this->actingAs($customer)->get("/shipments/{$shipment->id}/map")->assertOk();
        $mapRes->assertDontSee('<script>alert("xss-loc")</script>', false);
        $mapRes->assertDontSee('<script>alert("xss-event")</script>', false);
        $mapRes->assertDontSee('<img src=x onerror=alert("xss-addr")>', false);

        $exRes = $this->actingAs($customer)->get("/exceptions/{$exception->id}")->assertOk();
        $exRes->assertDontSee('<script>alert("xss-ex")</script>', false);

        $notifRes = $this->actingAs($customer)->get('/notifications')->assertOk();
        $notifRes->assertDontSee('<script>alert("xss-notif-title")</script>', false);
        $notifRes->assertDontSee('<script>alert("xss-notif-msg")</script>', false);
    }

    public function test_sql_like_wildcards_and_malformed_filter_inputs_are_neutralized(): void
    {
        $admin = User::factory()->admin()->create();

        Shipment::factory()->create([
            'shipment_number' => 'CT-LITERAL-100%MATCH',
            'cargo_type' => 'Special Cargo',
            'created_by' => $admin->id,
        ]);

        Shipment::factory()->create([
            'shipment_number' => 'CT-NORMAL-200',
            'cargo_type' => 'General Goods',
            'created_by' => $admin->id,
        ]);

        // Unescaped LIKE would treat "%" as "match all"; escaped LIKE must match ONLY literal "%"
        $wildcardRes = $this->actingAs($admin)->get('/shipments?q=%')->assertOk();
        $wildcardRes->assertSee('CT-LITERAL-100%MATCH');
        $wildcardRes->assertDontSee('CT-NORMAL-200');

        // Malformed date filters & SQL injection sort input fail safely with HTTP 200
        $this->actingAs($admin)
            ->get('/shipments?date_from=not-a-date&date_to=999999-99-99&sort_by=id;DROP%20TABLE%20users&sort_dir=sideways')
            ->assertOk()
            ->assertSee('CT-NORMAL-200');
    }

    public function test_database_transaction_rolls_back_atomically_on_failure_and_avoids_duplicate_delay_alerts(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'expected_arrival' => now()->addDays(3)->startOfMinute(),
            'estimated_arrival' => now()->addDays(3)->startOfMinute(),
            'is_delayed' => false,
            'created_by' => $operator->id,
        ]);

        $latestAt = now();
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
            'occurred_at' => $latestAt,
            'location_name' => 'Singapore Hub',
            'description' => 'Checkpoint recorded',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        // Exception with detected_at earlier than latest event throws inside transaction -> Exception row MUST roll back cleanly
        try {
            app(ExceptionService::class)->create($shipment, [
                'exception_type' => 'PORT_CONGESTION',
                'severity' => 'HIGH',
                'description' => 'Should roll back atomically',
                'detected_at' => $latestAt->copy()->subHours(2),
                'log_tracking_event' => true,
            ], $operator);

            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('detected_at', $e->errors());
        }

        $this->assertDatabaseCount('shipment_exceptions', 0);
        $this->assertDatabaseCount('notifications', 0);

        // Concurrent/repeated ETA delay updates emit DELAYED notification only when crossing on-time -> delayed boundary
        $etaService = app(EtaService::class);
        $etaService->updateEta($shipment, $shipment->expected_arrival->copy()->addHours(4), 'Minor weather', $operator);
        $etaService->updateEta($shipment->fresh(), $shipment->expected_arrival->copy()->addHours(10), 'Extended congestion', $operator);

        $this->assertSame(
            1,
            AppNotification::where('user_id', $customer->id)
                ->where('type', AppNotification::TYPE_SHIPMENT_DELAYED)
                ->count()
        );
        $this->assertSame('MEDIUM', $shipment->fresh()->delay_severity);
    }

    public function test_external_weather_and_geocoding_validate_bounds_and_never_fabricate_data_on_outage(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([], 503),
            'https://nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);

        $operator = User::factory()->operator()->create();

        // Out-of-range coordinates rejected with 422
        $this->actingAs($operator)
            ->getJson('/weather?latitude=95.5&longitude=-190.2')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->actingAs($operator)
            ->getJson('/api/weather?latitude=120&longitude=106')
            ->assertStatus(422);

        // Live provider outage returns real error status (503) without fabricated weather measurements
        $res = $this->actingAs($operator)
            ->getJson('/weather?latitude=-6.1045&longitude=106.8805&force=1')
            ->assertStatus(503);

        $res->assertJsonPath('success', false)
            ->assertJsonPath('data.ok', false);
        $this->assertNull($res->json('data.temperature_c'));

        // Geocoding query length & outage handling
        $this->actingAs($operator)
            ->postJson('/geocode/lookup', ['query' => 'x'])
            ->assertStatus(422);

        $this->actingAs($operator)
            ->postJson('/geocode/lookup', ['query' => 'Tanjung Priok'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }
}
