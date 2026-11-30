<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase71VerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_csrf_middleware_enforces_token_validation_when_not_bypassed_for_unit_tests(): void
    {
        // Rebind Laravel's CSRF middleware to force genuine token checks even inside PHPUnit
        $this->app->bind(PreventRequestForgery::class, function ($app) {
            return new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $operator = User::factory()->operator()->create([
            'password' => Hash::make('StrongPass123!'),
        ]);
        $shipment = Shipment::factory()->create([
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        // Initialize session CSRF token cleanly via GET /login
        $this->get('/login')->assertOk();
        $validToken = csrf_token();
        $this->assertNotEmpty($validToken);

        // Missing CSRF token on state-changing web POST -> HTTP 419
        $this->post('/login', [
            'email' => $operator->email,
            'password' => 'StrongPass123!',
        ])->assertStatus(419);

        // Forged CSRF token -> HTTP 419
        $this->post('/login', [
            '_token' => 'forged-invalid-csrf-token',
            'email' => $operator->email,
            'password' => 'StrongPass123!',
        ])->assertStatus(419);

        // Authenticated operator without CSRF token on tracking mutation -> HTTP 419
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'location_name' => 'Jakarta',
            'description' => 'Should fail CSRF check',
        ])->assertStatus(419);

        // Authenticated operator WITH valid session CSRF token succeeds
        $this->actingAs($operator)->post('/tracking-events', [
            '_token' => $validToken,
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'location_name' => 'Jakarta',
            'description' => 'CSRF valid transition',
        ])->assertRedirect("/shipments/{$shipment->id}");
    }

    public function test_complete_role_based_access_matrix_and_idor_across_web_and_api(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 29.0,
                    'apparent_temperature' => 31.5,
                    'relative_humidity_2m' => 78,
                    'weather_code' => 2,
                    'wind_speed_10m' => 11.2,
                    'wind_direction_10m' => 110,
                    'precipitation' => 0.0,
                    'cloud_cover' => 40,
                    'is_day' => 1,
                ],
                'timezone_abbreviation' => 'WIB',
            ], 200),
            'https://nominatim.openstreetmap.org/*' => Http::response([
                [
                    'display_name' => 'Port of Surabaya, Indonesia',
                    'lat' => '-7.2055',
                    'lon' => '112.7347',
                    'address' => ['city' => 'Surabaya', 'country' => 'Indonesia'],
                ],
            ], 200),
        ]);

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
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        $shipmentB = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        $eventA = TrackingEvent::create([
            'shipment_id' => $shipmentA->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now()->subHours(2),
            'location_name' => 'Jakarta',
            'description' => 'Event A',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $eventB = TrackingEvent::create([
            'shipment_id' => $shipmentB->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now()->subHours(2),
            'location_name' => 'Surabaya',
            'description' => 'Event B',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $exA = ShipmentException::create([
            'shipment_id' => $shipmentA->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Exception A',
            'detected_at' => now()->subHour(),
            'reported_by' => $operator->id,
        ]);

        $exB = ShipmentException::create([
            'shipment_id' => $shipmentB->id,
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Exception B',
            'detected_at' => now()->subHour(),
            'reported_by' => $operator->id,
        ]);

        $notifA = AppNotification::create([
            'user_id' => $customerA->id,
            'shipment_id' => $shipmentA->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'event_key' => 'matrix-a',
            'title' => 'Notif A',
            'message' => 'Message A',
            'is_read' => false,
        ]);

        $notifB = AppNotification::create([
            'user_id' => $customerB->id,
            'shipment_id' => $shipmentB->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'event_key' => 'matrix-b',
            'title' => 'Notif B',
            'message' => 'Message B',
            'is_read' => false,
        ]);

        // --- WEB MATRIX: ADMIN ---
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/operator/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/customer/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/carriers')->assertOk();
        $this->actingAs($admin)->get('/carriers/create')->assertOk();
        $this->actingAs($admin)->get('/locations')->assertOk();
        $this->actingAs($admin)->get('/locations/create')->assertOk();
        $this->actingAs($admin)->get("/shipments/{$shipmentA->id}")->assertOk();
        $this->actingAs($admin)->get("/tracking-events/{$eventB->id}")->assertOk();
        $this->actingAs($admin)->get("/exceptions/{$exB->id}/edit")->assertOk();
        $this->actingAs($admin)->getJson('/dashboard/analytics')->assertOk();

        // --- WEB MATRIX: OPERATOR ---
        $this->actingAs($operator)->get('/operator/dashboard')->assertOk();
        $this->actingAs($operator)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($operator)->get('/customer/dashboard')->assertForbidden();
        $this->actingAs($operator)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($operator)->get('/admin/settings')->assertForbidden();
        $this->actingAs($operator)->get('/carriers')->assertOk();
        $this->actingAs($operator)->get('/carriers/create')->assertForbidden();
        $this->actingAs($operator)->get('/locations')->assertOk();
        $this->actingAs($operator)->get('/locations/create')->assertForbidden();
        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->get("/shipments/{$shipmentB->id}/edit")->assertOk();
        $this->actingAs($operator)->delete("/shipments/{$shipmentB->id}")->assertForbidden();
        $this->actingAs($operator)->get('/tracking-events/create')->assertOk();
        $this->actingAs($operator)->get('/exceptions/create')->assertOk();
        $this->actingAs($operator)->postJson('/geocode/lookup', ['query' => 'Surabaya'])->assertOk();
        $this->actingAs($operator)->getJson('/dashboard/analytics')->assertOk();

        // --- WEB MATRIX: CUSTOMER + IDOR ISOLATION ---
        $this->actingAs($customerA)->get('/customer/dashboard')->assertOk();
        $this->actingAs($customerA)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customerA)->get('/operator/dashboard')->assertForbidden();
        $this->actingAs($customerA)->get('/admin/users')->assertForbidden();
        $this->actingAs($customerA)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($customerA)->get('/admin/settings')->assertForbidden();
        $this->actingAs($customerA)->get('/carriers')->assertForbidden();
        $this->actingAs($customerA)->get('/locations')->assertForbidden();
        $this->actingAs($customerA)->get('/shipments')->assertOk();
        $this->actingAs($customerA)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/map")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/tracking")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/exceptions")->assertOk();
        $this->actingAs($customerA)->get("/tracking-events/{$eventA->id}")->assertOk();
        $this->actingAs($customerA)->get("/exceptions/{$exA->id}")->assertOk();
        $this->actingAs($customerA)->get('/notifications')->assertOk();
        $this->actingAs($customerA)->getJson('/dashboard/analytics')->assertOk();
        $this->actingAs($customerA)->post("/notifications/{$notifA->id}/read")->assertRedirect();

        // IDOR + forbidden customer writes
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/map")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/tracking")->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}/exceptions")->assertForbidden();
        $this->actingAs($customerA)->get("/tracking-events/{$eventB->id}")->assertForbidden();
        $this->actingAs($customerA)->get("/exceptions/{$exB->id}")->assertForbidden();
        $this->actingAs($customerA)->get('/tracking-events/create')->assertForbidden();
        $this->actingAs($customerA)->get('/exceptions/create')->assertForbidden();
        $this->actingAs($customerA)->post('/tracking-events', [])->assertForbidden();
        $this->actingAs($customerA)->post('/exceptions', [])->assertForbidden();
        $this->actingAs($customerA)->post("/shipments/{$shipmentA->id}/eta", [])->assertForbidden();
        $this->actingAs($customerA)->get("/notifications/{$notifB->id}/open")->assertForbidden();
        $this->actingAs($customerA)->post("/notifications/{$notifB->id}/read")->assertForbidden();
        $this->actingAs($customerA)->post("/notifications/{$notifB->id}/unread")->assertForbidden();
        $this->actingAs($customerA)->delete("/notifications/{$notifB->id}")->assertForbidden();

        // --- REST API MATRIX ---
        $adminToken = $this->postJson('/api/login', ['email' => $admin->email, 'password' => 'StrongPass123!'])->assertOk()->json('data.token');
        $opToken = $this->postJson('/api/login', ['email' => $operator->email, 'password' => 'StrongPass123!'])->assertOk()->json('data.token');
        $custToken = $this->postJson('/api/login', ['email' => $customerA->email, 'password' => 'StrongPass123!'])->assertOk()->json('data.token');

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($custToken)->getJson('/api/shipments')->assertOk();
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentA->id}")->assertOk();
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentB->id}")->assertStatus(403);
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentB->id}/tracking")->assertStatus(403);
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentB->id}/map")->assertStatus(403);
        $this->withToken($custToken)->getJson("/api/shipments/{$shipmentB->id}/exceptions")->assertStatus(403);
        $this->withToken($custToken)->postJson("/api/shipments/{$shipmentA->id}/tracking", [])->assertStatus(403);
        $this->withToken($custToken)->postJson("/api/shipments/{$shipmentA->id}/exceptions", [])->assertStatus(403);
        $this->withToken($custToken)->getJson('/api/carriers')->assertStatus(403);
        $this->withToken($custToken)->getJson('/api/locations')->assertStatus(403);
        $this->withToken($custToken)->getJson('/api/locations/geocode?query=Surabaya')->assertStatus(403);
        $this->withToken($custToken)->getJson('/api/weather?latitude=-6.1&longitude=106.8')->assertOk();

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($opToken)->getJson('/api/carriers')->assertOk();
        $this->withToken($opToken)->getJson('/api/locations')->assertOk();
        $this->withToken($opToken)->getJson('/api/locations/geocode?query=Surabaya')->assertOk();
        $this->withToken($opToken)->postJson('/api/carriers', [])->assertStatus(403);
        $this->withToken($opToken)->postJson('/api/locations', [])->assertStatus(403);
        $this->withToken($opToken)->deleteJson("/api/shipments/{$shipmentA->id}")->assertStatus(403);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->deleteJson("/api/shipments/{$shipmentA->id}")->assertOk();
    }

    public function test_rate_limiting_retry_after_headers_and_user_ip_isolation(): void
    {
        $victim = User::factory()->customer()->create([
            'email' => 'victim@cargotrace.test',
            'password' => Hash::make('StrongPass123!'),
        ]);
        $bystander = User::factory()->customer()->create([
            'email' => 'bystander@cargotrace.test',
            'password' => Hash::make('StrongPass123!'),
        ]);

        // Throttle victim@cargotrace.test from IP 10.10.10.1 (limit: 5/min per email+IP)
        for ($i = 0; $i < 5; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
                ->postJson('/api/login', [
                    'email' => $victim->email,
                    'password' => 'WrongPassword1',
                ]);
            $res->assertStatus(401);
        }

        $blocked = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->postJson('/api/login', [
                'email' => $victim->email,
                'password' => 'StrongPass123!',
            ]);
        $blocked->assertStatus(429);
        $this->assertTrue($blocked->headers->has('Retry-After'));

        // Bystander from the SAME IP 10.10.10.1 MUST NOT be blocked (email+IP key isolation)
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->postJson('/api/login', [
                'email' => $bystander->email,
                'password' => 'StrongPass123!',
            ])->assertOk();

        // Victim from a DIFFERENT IP 10.10.10.2 MUST NOT be blocked by attacker's IP bucket
        $bystanderToken = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->postJson('/api/login', [
                'email' => $victim->email,
                'password' => 'StrongPass123!',
            ])->assertOk()->json('data.token');

        // Normal legitimate authenticated API usage (e.g., 30 calls << 120/min) succeeds cleanly
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        for ($j = 0; $j < 30; $j++) {
            $ok = $this->withToken($bystanderToken)->getJson('/api/user')->assertOk();
            $this->assertSame('120', (string) $ok->headers->get('X-RateLimit-Limit'));
        }

        // Registration limiter: 10/min per IP -> 11th returns 429 with Retry-After, while another IP works
        for ($k = 0; $k < 10; $k++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.20.1'])
                ->postJson('/api/register', [
                    'name' => 'Spam Check',
                    'email' => 'not-an-email',
                    'password' => 'weak',
                ])->assertStatus(422);
        }

        $regBlocked = $this->withServerVariables(['REMOTE_ADDR' => '10.20.20.1'])
            ->postJson('/api/register', [
                'name' => 'Spam Check',
                'email' => 'not-an-email',
                'password' => 'weak',
            ])->assertStatus(429);
        $this->assertTrue($regBlocked->headers->has('Retry-After'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.20.2'])
            ->postJson('/api/register', [
                'name' => 'Legit Register',
                'email' => 'legit.ip2@cargotrace.test',
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
            ])->assertCreated();
    }

    public function test_session_and_token_revocation_across_deactivation_role_change_and_password_resets(): void
    {
        $admin = User::factory()->admin()->create();

        $createSessionAndToken = function (User $target): void {
            DB::table('sessions')->insert([
                'id' => Str::random(40),
                'user_id' => $target->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode('test'),
                'last_activity' => now()->timestamp,
            ]);
            $target->createToken('active-session-token');
        };

        // 1. Admin deactivates user -> revokes BOTH Sanctum tokens & DB sessions
        $userDeactivate = User::factory()->operator()->create(['is_active' => true]);
        $createSessionAndToken($userDeactivate);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $userDeactivate->id)->count());
        $this->assertSame(1, $userDeactivate->tokens()->count());

        $this->actingAs($admin)->put("/admin/users/{$userDeactivate->id}", [
            'name' => $userDeactivate->name,
            'email' => $userDeactivate->email,
            'role' => User::ROLE_OPERATOR,
            'is_active' => false,
        ])->assertRedirect('/admin/users');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $userDeactivate->id)->count());
        $this->assertSame(0, $userDeactivate->tokens()->count());

        // 2. Admin changes user role (operator -> customer) -> revokes BOTH tokens & DB sessions
        $userRoleChange = User::factory()->operator()->create(['is_active' => true]);
        $createSessionAndToken($userRoleChange);

        $this->actingAs($admin)->put("/admin/users/{$userRoleChange->id}", [
            'name' => $userRoleChange->name,
            'email' => $userRoleChange->email,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ])->assertRedirect('/admin/users');

        $this->assertSame(User::ROLE_CUSTOMER, $userRoleChange->fresh()->role);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $userRoleChange->id)->count());
        $this->assertSame(0, $userRoleChange->tokens()->count());

        // 3. Admin resets user password -> revokes BOTH tokens & DB sessions
        $userAdminPw = User::factory()->customer()->create(['is_active' => true]);
        $createSessionAndToken($userAdminPw);

        $this->actingAs($admin)->put("/admin/users/{$userAdminPw->id}", [
            'name' => $userAdminPw->name,
            'email' => $userAdminPw->email,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'password' => 'AdminReset99!',
            'password_confirmation' => 'AdminReset99!',
        ])->assertRedirect('/admin/users');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $userAdminPw->id)->count());
        $this->assertSame(0, $userAdminPw->tokens()->count());

        // 4. User resets own password -> revokes BOTH tokens & DB sessions
        $userSelfReset = User::factory()->customer()->create([
            'password' => Hash::make('OldSelfPass1!'),
            'is_active' => true,
        ]);
        $createSessionAndToken($userSelfReset);

        $this->flushHeaders();
        $this->app['auth']->shouldUse('web');
        $this->app['auth']->forgetGuards();
        Auth::logout();

        $resetToken = Password::createToken($userSelfReset);
        $this->post('/reset-password', [
            'token' => $resetToken,
            'email' => $userSelfReset->email,
            'password' => 'NewSelfPass2!',
            'password_confirmation' => 'NewSelfPass2!',
        ])->assertRedirect('/login');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $userSelfReset->id)->count());
        $this->assertSame(0, $userSelfReset->tokens()->count());
    }

    public function test_hsts_header_production_csp_and_reflected_xss_escaping(): void
    {
        // Over HTTPS, HSTS is sent
        $httpsRes = $this->get('https://localhost/login')->assertOk();
        $httpsRes->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $csp = (string) $httpsRes->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString('https://tile.openstreetmap.org', $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $scriptDirective = collect(explode(';', $csp))
            ->map(fn (string $d): string => trim($d))
            ->first(fn (string $d): bool => str_starts_with($d, 'script-src'));
        $this->assertNotNull($scriptDirective);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptDirective);

        // Over plain HTTP, HSTS is omitted
        $httpRes = $this->get('http://localhost/login')->assertOk();
        $this->assertFalse($httpRes->headers->has('Strict-Transport-Security'));

        // Reflected XSS in query parameters on search/filter pages is escaped safely
        $admin = User::factory()->admin()->create();
        $xssRes = $this->actingAs($admin)->get('/shipments?q='.urlencode('"><script>alert(123)</script>'))->assertOk();
        $xssRes->assertDontSee('"><script>alert(123)</script>', false);

        $userXssRes = $this->actingAs($admin)->get('/admin/users?q='.urlencode('"><img src=x onerror=alert(1)>'))->assertOk();
        $userXssRes->assertDontSee('"><img src=x onerror=alert(1)>', false);
    }

    public function test_indonesian_localization_preserved_across_primary_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        $this->get('/login')->assertOk()->assertSee('Masuk ke CargoTrace');
        $this->get('/register')->assertOk()->assertSee('Buat akun CargoTrace Anda');
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Dasbor');
        $this->actingAs($operator)->get('/operator/dashboard')->assertOk()->assertSee('Pengiriman Operasional');
        $this->actingAs($customer)->get('/customer/dashboard')->assertOk();
        $this->actingAs($customer)->get('/notifications')->assertOk()->assertSee('Pusat Notifikasi');
    }
}
