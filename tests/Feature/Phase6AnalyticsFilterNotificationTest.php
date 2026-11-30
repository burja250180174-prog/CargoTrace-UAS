<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\NotificationService;
use App\Services\ShipmentTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6AnalyticsFilterNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_kpis_handle_empty_db_and_compute_role_scoped_metrics(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create(['name' => 'Alpha Logistics Client']);
        $customerB = User::factory()->customer()->create(['name' => 'Beta Exports Client']);

        /** @var DashboardService $dashboard */
        $dashboard = app(DashboardService::class);

        // Empty DB produces zero KPIs without division-by-zero
        $empty = $dashboard->getAnalytics($admin);
        $this->assertEquals(0, $empty['kpis']['total_shipments']);
        $this->assertEquals(0.0, $empty['kpis']['delay_rate']);
        $this->assertEquals(0.0, $empty['kpis']['exception_rate']);
        $this->assertTrue($empty['charts']['status']['empty']);
        $this->assertTrue($empty['charts']['trends']['empty']);

        $carrier1 = Carrier::factory()->create(['carrier_name' => 'Maersk Ocean Line', 'is_active' => true]);
        $carrier2 = Carrier::factory()->create(['carrier_name' => 'DHL Global Forwarding', 'is_active' => true]);

        // Customer A: 2 shipments (1 IN_TRANSIT + delayed + 2 open exceptions on SAME shipment, 1 DELIVERED on time)
        $s1 = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier1->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_minutes' => 180,
            'delay_severity' => 'LOW',
            'created_by' => $operator->id,
        ]);
        Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier2->id,
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'created_by' => $operator->id,
        ]);

        // Customer B: 2 shipments (1 IN_TRANSIT + delayed, 1 BOOKED on time + resolved exception only)
        $s3 = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier1->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_minutes' => 600,
            'delay_severity' => 'MEDIUM',
            'created_by' => $operator->id,
        ]);
        $s4 = Shipment::factory()->create([
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier1->id,
            'current_status' => Shipment::STATUS_BOOKED,
            'is_delayed' => false,
            'created_by' => $operator->id,
        ]);

        // Two open/investigating exceptions on s1 -> must count distinct shipment ONCE in exception_rate
        ShipmentException::create([
            'shipment_id' => $s1->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Customs manifest check',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);
        ShipmentException::create([
            'shipment_id' => $s1->id,
            'exception_type' => 'PORT_CONGESTION',
            'severity' => 'MEDIUM',
            'status' => ShipmentException::STATUS_INVESTIGATING,
            'description' => 'Berth queue delay',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);
        // Resolved exception on s4 -> must NOT count toward open_exceptions or exception_rate
        ShipmentException::create([
            'shipment_id' => $s4->id,
            'exception_type' => 'DOCUMENTATION_ISSUE',
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_RESOLVED,
            'description' => 'Resolved paper slip',
            'detected_at' => now()->subHour(),
            'resolved_at' => now(),
            'reported_by' => $operator->id,
            'resolved_by' => $operator->id,
        ]);

        // Verify Admin Analytics (4 total, 2 in transit, 1 delivered, 2 delayed = 50%, 2 open exceptions on 1 distinct shipment = 25%)
        $adminStats = $dashboard->getAnalytics($admin);
        $this->assertEquals(4, $adminStats['kpis']['total_shipments']);
        $this->assertEquals(2, $adminStats['kpis']['in_transit']);
        $this->assertEquals(1, $adminStats['kpis']['delivered']);
        $this->assertEquals(2, $adminStats['kpis']['delayed']);
        $this->assertEquals(2, $adminStats['kpis']['open_exceptions']);
        $this->assertEquals(50.0, $adminStats['kpis']['delay_rate']);
        $this->assertEquals(25.0, $adminStats['kpis']['exception_rate']);
        $this->assertEquals(2, $adminStats['kpis']['total_customers']);
        $this->assertEquals(2, $adminStats['kpis']['total_carriers']);

        // Verify Charts match DB aggregates
        $this->assertEquals(2, $adminStats['charts']['status']['map'][Shipment::STATUS_IN_TRANSIT]);
        $this->assertEquals(1, $adminStats['charts']['status']['map'][Shipment::STATUS_DELIVERED]);
        $this->assertEquals('Maersk Ocean Line', $adminStats['charts']['carrier']['labels'][0]);
        $this->assertEquals(3, $adminStats['charts']['carrier']['values'][0]);
        $this->assertCount(1, $adminStats['charts']['trends']['values']);
        $this->assertEquals(4, $adminStats['charts']['trends']['values'][0]);
        $this->assertEquals(1, $adminStats['charts']['exceptions_by_type']['map']['CUSTOMS_HOLD']);
        $this->assertEquals(1, $adminStats['charts']['exceptions_by_severity']['map']['HIGH']);

        // Verify Customer A sees strictly own stats (2 shipments, 1 in transit, 1 delivered, 1 delayed = 50%)
        $custStats = $dashboard->getAnalytics($customerA);
        $this->assertEquals(2, $custStats['kpis']['total_shipments']);
        $this->assertEquals(1, $custStats['kpis']['in_transit']);
        $this->assertEquals(1, $custStats['kpis']['delivered']);
        $this->assertEquals(1, $custStats['kpis']['delayed']);
        $this->assertEquals(2, $custStats['kpis']['open_exceptions']);
        $this->assertTrue($custStats['charts']['carrier']['empty']);

        // Web Routes + Date Filter + Custom Invalid Range Validation
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Total Pelanggan');
        $this->actingAs($operator)->get('/operator/dashboard')->assertOk()->assertSee('Pengiriman Operasional');
        $this->actingAs($customerB)->get('/customer/dashboard')
            ->assertOk()
            ->assertSee($s3->shipment_number)
            ->assertDontSee($s1->shipment_number);

        $this->actingAs($admin)
            ->get('/admin/dashboard?period=last_month')
            ->assertOk()
            ->assertSee('Tidak ada data pengiriman ditemukan untuk periode laporan yang dipilih.');

        $this->actingAs($admin)
            ->get('/admin/dashboard?period=custom&start_date=2026-12-10&end_date=2026-12-01')
            ->assertSessionHasErrors('end_date');

        $this->actingAs($admin)
            ->getJson('/dashboard/analytics?period=today')
            ->assertOk()
            ->assertJsonPath('data.kpis.total_shipments', 4);
    }

    public function test_shipment_search_filters_sorting_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        $custA = User::factory()->customer()->create(['name' => 'Garuda Retail Tbk']);
        $custB = User::factory()->customer()->create(['name' => 'Pacific Foods Ltd']);
        $carrierM = Carrier::factory()->create(['carrier_name' => 'Maersk Line Indonesia']);
        $carrierD = Carrier::factory()->create(['carrier_name' => 'DHL Air Express']);
        $jakarta = Location::factory()->create(['location_name' => 'Tanjung Priok', 'city' => 'Jakarta']);
        $singapore = Location::factory()->create(['location_name' => 'Tuas Mega Port', 'city' => 'Singapore']);
        $rotterdam = Location::factory()->create(['location_name' => 'Maasvlakte II', 'city' => 'Rotterdam']);

        $baseTime = now()->startOfDay()->addDays(5);

        $early = Shipment::factory()->create([
            'shipment_number' => 'CT-P6-EARLY-01',
            'customer_id' => $custA->id,
            'carrier_id' => $carrierM->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $singapore->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'expected_arrival' => $baseTime->copy()->addHours(10),
            'estimated_arrival' => $baseTime->copy()->addHours(6),
            'is_delayed' => false,
            'created_by' => $admin->id,
        ]);

        $delayed = Shipment::factory()->create([
            'shipment_number' => 'CT-P6-DELAY-02',
            'customer_id' => $custB->id,
            'carrier_id' => $carrierD->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'expected_arrival' => $baseTime->copy()->addHours(10),
            'estimated_arrival' => $baseTime->copy()->addHours(18),
            'is_delayed' => true,
            'delay_minutes' => 480,
            'delay_severity' => 'MEDIUM',
            'created_by' => $admin->id,
        ]);

        // Search by customer name & carrier name (authorized Admin)
        $this->actingAs($admin)->get('/shipments?q=Garuda')
            ->assertOk()
            ->assertSee('CT-P6-EARLY-01')
            ->assertDontSee('CT-P6-DELAY-02');

        $this->actingAs($admin)->get('/shipments?q=DHL')
            ->assertOk()
            ->assertSee('CT-P6-DELAY-02')
            ->assertDontSee('CT-P6-EARLY-01');

        // Customer A cannot see Customer B even if searching Pacific Foods
        $this->actingAs($custA)->get('/shipments?q=Pacific')
            ->assertOk()
            ->assertDontSee('CT-P6-DELAY-02');

        // Filter by Delay Status (EARLY vs DELAYED)
        $this->actingAs($admin)->get('/shipments?delay_status=EARLY')
            ->assertOk()
            ->assertSee('CT-P6-EARLY-01')
            ->assertDontSee('CT-P6-DELAY-02');

        $this->actingAs($admin)->get('/shipments?delay_status=DELAYED')
            ->assertOk()
            ->assertSee('CT-P6-DELAY-02')
            ->assertDontSee('CT-P6-EARLY-01');

        // Filter by Origin & Destination & invalid sort column whitelist fallback
        $this->actingAs($admin)->get("/shipments?destination_location_id={$rotterdam->id}&sort_by=DROP_TABLE_HACK")
            ->assertOk()
            ->assertSee('CT-P6-DELAY-02')
            ->assertDontSee('CT-P6-EARLY-01');

        // Sort by estimated_arrival ascending puts EARLY before DELAYED
        $sorted = $this->actingAs($admin)->get('/shipments?sort_by=estimated_arrival&sort_dir=asc')->assertOk();
        $sorted->assertSeeInOrder(['CT-P6-EARLY-01', 'CT-P6-DELAY-02']);

        // Create extra records to test server-side pagination + query preservation
        Shipment::factory()->count(11)->create([
            'customer_id' => $custA->id,
            'carrier_id' => $carrierM->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $singapore->id,
            'created_by' => $admin->id,
        ]);

        $page1 = $this->actingAs($admin)->get("/shipments?carrier_id={$carrierM->id}&per_page=10&page=1")->assertOk();
        $page1->assertSee('Halaman 1 dari 2');
        $this->actingAs($admin)->get("/shipments?carrier_id={$carrierM->id}&per_page=10&page=2")
            ->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee("carrier_id={$carrierM->id}");
    }

    public function test_notification_events_recipients_deduplication_and_isolation(): void
    {
        $admin = User::factory()->admin()->create();
        $operatorCreator = User::factory()->operator()->create();
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'current_status' => Shipment::STATUS_CREATED,
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2),
            'is_delayed' => false,
            'created_by' => $operatorCreator->id,
        ]);

        /** @var ShipmentTrackingService $tracking */
        $tracking = app(ShipmentTrackingService::class);
        /** @var EtaService $eta */
        $eta = app(EtaService::class);
        /** @var ExceptionService $exceptions */
        $exceptions = app(ExceptionService::class);
        /** @var NotificationService $notifications */
        $notifications = app(NotificationService::class);

        $t0 = now();
        // 1. Status change (CREATED -> BOOKED) triggers notifications for Customer A + Admin + creating Operator (actor skipped)
        $tracking->addEvent($shipment, [
            'status' => Shipment::STATUS_BOOKED,
            'occurred_at' => $t0,
            'location_name' => 'Jakarta Hub',
            'description' => 'Booked slot',
        ], $operator);

        $this->assertDatabaseHas('notifications', ['user_id' => $customerA->id, 'type' => AppNotification::TYPE_STATUS_CHANGED]);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => AppNotification::TYPE_STATUS_CHANGED]);
        $this->assertDatabaseHas('notifications', ['user_id' => $operatorCreator->id, 'type' => AppNotification::TYPE_STATUS_CHANGED]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $operator->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $customerB->id]);

        // 2. Shipment becomes delayed -> SHIPMENT_DELAYED triggered for Customer A & Operations
        $eta->updateEta($shipment->fresh(), $shipment->expected_arrival->copy()->addHours(10), 'Weather detour', $operator);
        $this->assertDatabaseHas('notifications', ['user_id' => $customerA->id, 'type' => AppNotification::TYPE_SHIPMENT_DELAYED]);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => AppNotification::TYPE_SHIPMENT_DELAYED]);

        // 3 & 4. Exception created & resolved -> links exception_id for Customer A & Operations
        $exception = $exceptions->create($shipment->fresh(), [
            'exception_type' => 'PORT_CONGESTION',
            'severity' => 'HIGH',
            'description' => 'Outer anchorage backlog',
            'detected_at' => $t0->copy()->addMinute(),
        ], $operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customerA->id,
            'exception_id' => $exception->id,
            'type' => AppNotification::TYPE_EXCEPTION_CREATED,
        ]);

        $this->travel(2)->minutes();

        $exceptions->updateStatus($exception, [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Berth cleared.',
        ], $operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customerA->id,
            'exception_id' => $exception->id,
            'type' => AppNotification::TYPE_EXCEPTION_RESOLVED,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'exception_id' => $exception->id,
            'type' => AppNotification::TYPE_EXCEPTION_RESOLVED,
        ]);

        // 5. Transition to DELIVERED -> SHIPMENT_DELIVERED triggered
        $tracking->addEvent($shipment->fresh(), ['status' => Shipment::STATUS_PICKED_UP, 'occurred_at' => $t0->copy()->addMinutes(2), 'description' => 'Picked up'], $operator);
        $tracking->addEvent($shipment->fresh(), ['status' => Shipment::STATUS_IN_TRANSIT, 'occurred_at' => $t0->copy()->addMinutes(3), 'description' => 'Sailing'], $operator);
        $tracking->addEvent($shipment->fresh(), ['status' => Shipment::STATUS_DELIVERED, 'occurred_at' => $t0->copy()->addMinutes(4), 'description' => 'Delivered'], $operator);

        $this->assertDatabaseHas('notifications', ['user_id' => $customerA->id, 'type' => AppNotification::TYPE_SHIPMENT_DELIVERED]);

        // Duplicate prevention via deterministic event_key
        $beforeCount = AppNotification::where('user_id', $customerA->id)->count();
        $dup = $notifications->sendToUser($customerA->id, $shipment->id, AppNotification::TYPE_SHIPMENT_DELIVERED, 'Dup', 'Dup', null, "shipment:{$shipment->id}:delivered");
        $this->assertNull($dup);
        $this->assertEquals($beforeCount, AppNotification::where('user_id', $customerA->id)->count());
        $this->assertEquals($beforeCount, $notifications->getUnreadCount($customerA));

        // Open notification marks read & redirects; Customer B blocked with 403
        $custNotif = AppNotification::where('user_id', $customerA->id)->firstOrFail();
        $this->actingAs($customerB)->get("/notifications/{$custNotif->id}/open")->assertForbidden();
        $this->actingAs($customerB)->post("/notifications/{$custNotif->id}/read")->assertForbidden();

        $this->actingAs($customerA)->get('/notifications')->assertOk()->assertSee($custNotif->title);
        $this->actingAs($customerA)->get("/notifications/{$custNotif->id}/open")->assertRedirect();
        $this->assertTrue($custNotif->fresh()->is_read);
        $this->assertEquals($beforeCount - 1, $notifications->getUnreadCount($customerA));

        // Mark All Read marks remaining unread notifications & records audit log
        $this->actingAs($customerA)->post('/notifications/read-all')->assertRedirect();
        $this->assertEquals(0, $notifications->getUnreadCount($customerA));
        $this->assertDatabaseHas('audit_logs', ['action' => 'NOTIFICATIONS_MARKED_ALL_READ', 'user_id' => $customerA->id]);
    }
}
