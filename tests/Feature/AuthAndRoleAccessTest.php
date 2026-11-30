<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_and_login_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('CargoTrace');
        $this->get('/login')->assertOk()->assertSee('Masuk ke CargoTrace');
        $this->get('/register')->assertOk()->assertSee('Buat akun CargoTrace Anda');
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/operator/dashboard')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
    }

    public function test_valid_login_redirects_each_role_to_its_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('Secret123!'),
        ]);
        $operator = User::factory()->operator()->create([
            'password' => Hash::make('Secret123!'),
        ]);
        $customer = User::factory()->customer()->create([
            'password' => Hash::make('Secret123!'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Secret123!',
        ])->assertRedirect('/admin/dashboard');
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $operator->email,
            'password' => 'Secret123!',
        ])->assertRedirect('/operator/dashboard');
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'Secret123!',
        ])->assertRedirect('/customer/dashboard');
    }

    public function test_invalid_login_fails_validation(): void
    {
        $user = User::factory()->customer()->create([
            'password' => Hash::make('Secret123!'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in_or_access_dashboard(): void
    {
        $inactive = User::factory()->customer()->inactive()->create([
            'password' => Hash::make('Secret123!'),
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($inactive)
            ->get('/customer/dashboard')
            ->assertRedirect('/login');
    }

    public function test_registration_creates_customer_role_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@cargotrace.io',
            'company_name' => 'Global Freight Co',
            'phone' => '+62 811 2233 4455',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@cargotrace.io',
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
    }

    public function test_role_middleware_enforces_strict_access_control(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/operator/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/customer/dashboard')->assertForbidden();

        $this->actingAs($operator)->get('/operator/dashboard')->assertOk();
        $this->actingAs($operator)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($operator)->get('/customer/dashboard')->assertForbidden();

        $this->actingAs($customer)->get('/customer/dashboard')->assertOk();
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/operator/dashboard')->assertForbidden();
    }

    public function test_api_health_endpoint_returns_operational_status(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'service' => 'CargoTrace',
                'status' => 'operational',
            ]);
    }

    public function test_admin_cannot_delete_user_linked_to_tracking_or_exceptions(): void
    {
        $admin = User::factory()->admin()->create();
        $trackerOperator = User::factory()->operator()->create();
        $reporterOperator = User::factory()->operator()->create();

        $shipment = Shipment::factory()->create([
            'created_by' => $admin->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now(),
            'location_name' => 'Jakarta',
            'description' => 'Initial event',
            'is_exception' => false,
            'created_by' => $trackerOperator->id,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Inspection hold',
            'detected_at' => now(),
            'reported_by' => $reporterOperator->id,
        ]);

        $this->actingAs($admin)
            ->from('/admin/users')
            ->delete("/admin/users/{$trackerOperator->id}")
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('user');

        $this->actingAs($admin)
            ->from('/admin/users')
            ->delete("/admin/users/{$reporterOperator->id}")
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $trackerOperator->id]);
        $this->assertDatabaseHas('users', ['id' => $reporterOperator->id]);
    }
}
