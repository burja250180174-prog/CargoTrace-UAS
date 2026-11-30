<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class Phase72PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_page_and_navigation_are_accessible_to_all_roles_and_block_guests(): void
    {
        $this->get('/settings/password')->assertRedirect('/login');
        $this->put('/settings/password', [])->assertRedirect('/login');

        $roles = [
            User::factory()->admin()->create(),
            User::factory()->operator()->create(),
            User::factory()->customer()->create(),
        ];

        foreach ($roles as $user) {
            $page = $this->actingAs($user)
                ->get('/settings/password')
                ->assertOk();

            $page->assertSee('Keamanan Akun')
                ->assertSee('Ganti Password')
                ->assertSee('Password Saat Ini')
                ->assertSee('Password Baru')
                ->assertSee('Konfirmasi Password Baru')
                ->assertSee('Simpan Password Baru')
                ->assertSee('autocomplete="current-password"', false)
                ->assertSee('autocomplete="new-password"', false);

            $dashboard = $this->actingAs($user)
                ->get(route($user->dashboardRoute()))
                ->assertOk();

            $dashboard->assertSee('Ganti Password')
                ->assertSee(route('settings.password.edit'));
        }
    }

    public function test_password_change_validation_rules_and_no_audit_leakage_on_failure(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $customer = User::factory()->customer()->create([
            'password' => Hash::make('OldValidPass1!'),
        ]);
        $otherUser = User::factory()->admin()->create([
            'password' => Hash::make('AdminKeepPass1!'),
        ]);

        // Missing fields
        $this->actingAs($customer)
            ->from('/settings/password')
            ->put('/settings/password', [])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors(['current_password', 'password', 'password_confirmation']);

        // Incorrect current password
        $wrongRes = $this->actingAs($customer)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'WrongPass123!',
                'password' => 'NewStrongPass2!',
                'password_confirmation' => 'NewStrongPass2!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('current_password');

        $this->assertStringNotContainsString(
            $customer->password,
            implode(' ', session('errors')->all())
        );

        // Weak new passwords
        foreach (['short1A', 'alllowercase1', 'ALLUPPERCASE1', 'NoNumbersHere'] as $weak) {
            $this->actingAs($customer)
                ->from('/settings/password')
                ->put('/settings/password', [
                    'current_password' => 'OldValidPass1!',
                    'password' => $weak,
                    'password_confirmation' => $weak,
                ])
                ->assertRedirect('/settings/password')
                ->assertSessionHasErrors('password');
        }

        // Same password as current
        $this->actingAs($customer)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'OldValidPass1!',
                'password' => 'OldValidPass1!',
                'password_confirmation' => 'OldValidPass1!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('password');

        // Mismatched confirmation
        $this->actingAs($customer)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'OldValidPass1!',
                'password' => 'NewStrongPass2!',
                'password_confirmation' => 'MismatchPass2!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('password');

        // Too long password (> 128)
        $tooLong = str_repeat('Aa1', 50);
        $this->actingAs($customer)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'OldValidPass1!',
                'password' => $tooLong,
                'password_confirmation' => $tooLong,
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('password');

        // Password untouched & zero PASSWORD_CHANGED audits generated on failed attempts
        $this->assertTrue(Hash::check('OldValidPass1!', $customer->fresh()->password));
        $this->assertTrue(Hash::check('AdminKeepPass1!', $otherUser->fresh()->password));
        $this->assertSame(0, AuditLog::where('action', 'PASSWORD_CHANGED')->count());
    }

    public function test_successful_password_change_preserves_current_session_rotates_id_and_revokes_other_sessions_and_tokens(): void
    {
        Config::set('session.driver', 'database');

        $user = User::factory()->customer()->create([
            'email' => 'self.change@cargotrace.test',
            'password' => Hash::make('OldValidPass1!'),
            'is_active' => true,
        ]);
        $otherUser = User::factory()->operator()->create([
            'password' => Hash::make('OperatorPass1!'),
            'is_active' => true,
        ]);

        // Log in cleanly using database session driver
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'OldValidPass1!',
        ])->assertRedirect('/customer/dashboard');

        $this->get('/settings/password')->assertOk();
        $oldSessionId = session()->getId();
        $oldCsrfToken = csrf_token();

        // Insert a second session for the same user (e.g. another browser/device) + another user's session
        DB::table('sessions')->insert([
            [
                'id' => 'other-device-session-123',
                'user_id' => $user->id,
                'ip_address' => '192.0.2.10',
                'user_agent' => 'Other Browser',
                'payload' => base64_encode('other'),
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'unrelated-user-session-456',
                'user_id' => $otherUser->id,
                'ip_address' => '192.0.2.20',
                'user_agent' => 'Operator Browser',
                'payload' => base64_encode('operator'),
                'last_activity' => now()->timestamp,
            ],
        ]);

        // Create Sanctum tokens for this user and unrelated user
        $revokedToken1 = $user->createToken('mobile-token')->plainTextToken;
        $revokedToken2 = $user->createToken('desktop-token')->plainTextToken;
        $otherToken = $otherUser->createToken('operator-token')->plainTextToken;

        // Execute password change including disallowed role/user_id mass-assignment attempts
        $response = $this->put('/settings/password', [
            'user_id' => $otherUser->id,
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
            'current_password' => 'OldValidPass1!',
            'password' => 'NewSecurePass99!',
            'password_confirmation' => 'NewSecurePass99!',
        ]);

        $response->assertRedirect('/settings/password')
            ->assertSessionHas('status');

        // Current user stays logged in & next authenticated request succeeds cleanly
        $this->assertAuthenticatedAs($user);
        $this->get('/customer/dashboard')->assertOk();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldCsrfToken, csrf_token());

        // User's password updated securely, role/status & other user untouched
        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewSecurePass99!', $freshUser->password));
        $this->assertFalse(Hash::check('OldValidPass1!', $freshUser->password));
        $this->assertSame(User::ROLE_CUSTOMER, $freshUser->role);
        $this->assertTrue($freshUser->is_active);
        $this->assertTrue(Hash::check('OperatorPass1!', $otherUser->fresh()->password));

        // Other device DB session deleted; unrelated user's session kept
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-123']);
        $this->assertDatabaseHas('sessions', ['id' => 'unrelated-user-session-456']);

        // All Sanctum tokens belonging to user deleted; other user's token preserved
        $this->assertSame(0, $freshUser->tokens()->count());
        $this->assertSame(1, $otherUser->tokens()->count());

        // Safe audit record exists without leaking plaintext passwords, hashes, or tokens
        $audit = AuditLog::where('action', 'PASSWORD_CHANGED')->where('user_id', $user->id)->first();
        $this->assertNotNull($audit);
        $this->assertSame('User', $audit->entity_type);
        $this->assertSame($user->id, $audit->entity_id);
        $this->assertStringNotContainsString('OldValidPass1!', $audit->description);
        $this->assertStringNotContainsString('NewSecurePass99!', $audit->description);
        $this->assertStringNotContainsString($freshUser->password, $audit->description);
        $this->assertStringNotContainsString($revokedToken1, $audit->description);

        // Logout web session first so Bearer token auth is tested independently of browser session cookie
        $this->actingAs($freshUser)->post('/logout')->assertRedirect('/login');

        // Verify revoked Sanctum Bearer tokens reject API calls while unrelated operator token works
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($revokedToken1)->getJson('/api/user')->assertStatus(401);
        $this->withToken($revokedToken2)->getJson('/api/user')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/user')->assertOk();

        // Verify old password fails while new password authenticates cleanly on web login
        $this->flushHeaders();
        $this->app['auth']->shouldUse('web');
        $this->app['auth']->forgetGuards();

        $this->post('/login', [
            'email' => $freshUser->email,
            'password' => 'OldValidPass1!',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $freshUser->email,
            'password' => 'NewSecurePass99!',
        ])->assertRedirect('/customer/dashboard');
    }

    public function test_non_database_session_driver_works_safely_and_transaction_rolls_back_on_error(): void
    {
        Config::set('session.driver', 'array');

        $operator = User::factory()->operator()->create([
            'password' => Hash::make('ArrayDriver1!'),
        ]);
        $token = $operator->createToken('op-token')->plainTextToken;

        $this->actingAs($operator)
            ->put('/settings/password', [
                'current_password' => 'ArrayDriver1!',
                'password' => 'ArrayDriver2!',
                'password_confirmation' => 'ArrayDriver2!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHas('status');

        $this->assertAuthenticatedAs($operator);
        $this->assertSame(0, $operator->fresh()->tokens()->count());
        $this->assertTrue(Hash::check('ArrayDriver2!', $operator->fresh()->password));

        // Simulate failure at the end of DB::transaction via AuditLog::creating -> full atomic rollback
        $freshOperator = $operator->fresh();
        $reissuedToken = $freshOperator->createToken('after-change')->plainTextToken;
        AuditLog::creating(static function (): void {
            throw new RuntimeException('Simulated audit failure.');
        });

        $this->withoutExceptionHandling();
        $thrown = false;
        try {
            $this->actingAs($freshOperator)->put('/settings/password', [
                'current_password' => 'ArrayDriver2!',
                'password' => 'ShouldRollback3!',
                'password_confirmation' => 'ShouldRollback3!',
            ]);
        } catch (RuntimeException $e) {
            $thrown = true;
            $this->assertSame('Simulated audit failure.', $e->getMessage());
        } finally {
            AuditLog::flushEventListeners();
            $this->withExceptionHandling();
        }
        $this->assertTrue($thrown, 'Expected transaction rollback exception was not thrown.');

        // Password and token MUST be restored atomically after rollback
        $this->assertTrue(Hash::check('ArrayDriver2!', $operator->fresh()->password));
        $this->assertFalse(Hash::check('ShouldRollback3!', $operator->fresh()->password));
        $this->assertSame(1, $operator->fresh()->tokens()->count());
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($reissuedToken)->getJson('/api/user')->assertOk();
    }

    public function test_password_change_enforces_csrf_and_dedicated_rate_limiting(): void
    {
        $userA = User::factory()->customer()->create([
            'password' => Hash::make('RateLimitPass1!'),
        ]);
        $userB = User::factory()->operator()->create([
            'password' => Hash::make('RateLimitPass1!'),
        ]);

        // 1. CSRF verification with runningUnitTests disabled on PreventRequestForgery
        $this->app->bind(PreventRequestForgery::class, function ($app) {
            return new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $this->actingAs($userA)->get('/settings/password')->assertOk();
        $validCsrf = csrf_token();

        $this->actingAs($userA)
            ->put('/settings/password', [
                'current_password' => 'RateLimitPass1!',
                'password' => 'CsrfTestPass2!',
                'password_confirmation' => 'CsrfTestPass2!',
            ])
            ->assertStatus(419);

        $this->actingAs($userA)
            ->put('/settings/password', [
                '_token' => $validCsrf,
                'current_password' => 'WrongFirstTry1!',
                'password' => 'CsrfTestPass2!',
                'password_confirmation' => 'CsrfTestPass2!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('current_password');

        // Rebind default unit-test bypass before finishing rate limit loop with repeated invalid inputs
        // (1 attempt already counted above for userA + 4 more invalid attempts -> 6th hits HTTP 429)
        $csrf = csrf_token();
        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($userA)
                ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->put('/settings/password', [
                    '_token' => $csrf,
                    'current_password' => 'WrongTryAgain1!',
                    'password' => 'NewBlockedPass2!',
                    'password_confirmation' => 'NewBlockedPass2!',
                ])
                ->assertSessionHasErrors('current_password');
        }

        $throttled = $this->actingAs($userA)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->put('/settings/password', [
                '_token' => $csrf,
                'current_password' => 'RateLimitPass1!',
                'password' => 'NewBlockedPass2!',
                'password_confirmation' => 'NewBlockedPass2!',
            ]);
        $throttled->assertStatus(429);
        $this->assertTrue($throttled->headers->has('Retry-After'));

        // Different user from the same IP is isolated and succeeds cleanly
        $this->actingAs($userB)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/settings/password')
            ->assertOk();
        $userBCsrf = csrf_token();

        $this->actingAs($userB)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->put('/settings/password', [
                '_token' => $userBCsrf,
                'current_password' => 'RateLimitPass1!',
                'password' => 'UserBUpdatedPass2!',
                'password_confirmation' => 'UserBUpdatedPass2!',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('RateLimitPass1!', $userA->fresh()->password));
        $this->assertTrue(Hash::check('UserBUpdatedPass2!', $userB->fresh()->password));
    }
}
