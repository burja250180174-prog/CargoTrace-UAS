<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\NotificationService;
use App\Services\ShipmentTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6EnhancedNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_realtime_notification_feed_endpoint_returns_scoped_updates_and_unread_count(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $operator = User::factory()->operator()->create();

        $shipmentA = Shipment::factory()->create([
            'shipment_number' => 'CT-FEED-001',
            'customer_id' => $customerA->id,
            'created_by' => $operator->id,
        ]);
        $shipmentB = Shipment::factory()->create([
            'shipment_number' => 'CT-FEED-002',
            'customer_id' => $customerB->id,
            'created_by' => $operator->id,
        ]);

        // Unauthenticated requests are rejected with 401 JSON
        $this->getJson('/notifications/feed')->assertStatus(401);

        /** @var NotificationService $service */
        $service = app(NotificationService::class);
        $service->notifyCustomer(
            $shipmentA,
            AppNotification::TYPE_STATUS_CHANGED,
            'Shipment Status Updated',
            'Shipment CT-FEED-001 changed from CREATED to BOOKED.',
            null,
            'feed-test-1'
        );
        $service->notifyCustomer(
            $shipmentB,
            AppNotification::TYPE_STATUS_CHANGED,
            'Private Customer B Alert',
            'Should never leak to Customer A.',
            null,
            'feed-test-b'
        );

        // First poll reflects unread_count=1 and only Customer A's item
        $res1 = $this->actingAs($customerA)->getJson('/notifications/feed')->assertOk();
        $res1->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonCount(1, 'data.notifications')
            ->assertJsonPath('data.notifications.0.title', 'Shipment Status Updated')
            ->assertJsonPath('data.notifications.0.shipment_number', 'CT-FEED-001')
            ->assertJsonPath('data.notifications.0.is_read', false);

        // Simulate new incoming event arriving without page reload -> next poll returns it immediately
        $this->travel(5)->seconds();
        $service->notifyCustomer(
            $shipmentA,
            AppNotification::TYPE_SHIPMENT_DELAYED,
            'Shipment Delay Detected',
            'Shipment CT-FEED-001 is delayed by 4 hours. Severity: LOW.',
            null,
            'feed-test-2'
        );

        $res2 = $this->actingAs($customerA)->getJson('/notifications/feed')->assertOk();
        $res2->assertJsonPath('data.unread_count', 2)
            ->assertJsonCount(2, 'data.notifications')
            ->assertJsonPath('data.notifications.0.type', AppNotification::TYPE_SHIPMENT_DELAYED);
    }

    public function test_notification_read_unread_delete_and_bulk_read_deletion_preserve_shipments_and_isolate_users(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $operator = User::factory()->operator()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'created_by' => $operator->id,
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_OPEN,
            'description' => 'Typhoon warning',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);

        $unreadKeep = AppNotification::create([
            'user_id' => $customerA->id,
            'shipment_id' => $shipment->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'event_key' => 'keep-unread-1',
            'title' => 'Unread Alert',
            'message' => 'Kept unread.',
            'is_read' => false,
        ]);

        $toToggle = AppNotification::create([
            'user_id' => $customerA->id,
            'shipment_id' => $shipment->id,
            'exception_id' => $exception->id,
            'type' => AppNotification::TYPE_EXCEPTION_CREATED,
            'event_key' => 'toggle-2',
            'title' => 'New Shipment Exception',
            'message' => 'Exception raised.',
            'is_read' => false,
        ]);

        $toDeleteSingle = AppNotification::create([
            'user_id' => $customerA->id,
            'shipment_id' => $shipment->id,
            'type' => AppNotification::TYPE_SHIPMENT_DELAYED,
            'event_key' => 'delete-3',
            'title' => 'Single Delete Alert',
            'message' => 'Remove individually.',
            'is_read' => true,
            'read_at' => now(),
        ]);

        // IDOR protection: Customer B blocked on all read/unread/delete actions for Customer A
        $this->actingAs($customerB)->post("/notifications/{$toToggle->id}/read")->assertForbidden();
        $this->actingAs($customerB)->post("/notifications/{$toToggle->id}/unread")->assertForbidden();
        $this->actingAs($customerB)->delete("/notifications/{$toToggle->id}")->assertForbidden();

        // Mark as read via JSON & verify feed count drops
        $this->actingAs($customerA)->postJson("/notifications/{$toToggle->id}/read")
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);
        $this->assertTrue($toToggle->fresh()->is_read);
        $this->assertNotNull($toToggle->fresh()->read_at);

        // Mark as unread via web POST & verify unread count rises back to 2
        $this->actingAs($customerA)->post("/notifications/{$toToggle->id}/unread")->assertRedirect();
        $this->assertFalse($toToggle->fresh()->is_read);
        $this->assertNull($toToggle->fresh()->read_at);

        // Individual delete removes notification ONLY; shipment & exception remain intact
        $this->actingAs($customerA)->delete("/notifications/{$toDeleteSingle->id}")->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $toDeleteSingle->id]);
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('shipment_exceptions', ['id' => $exception->id]);

        // Mark one read again then delete all READ notifications -> unread notification & shipment survive
        $this->actingAs($customerA)->post("/notifications/{$toToggle->id}/read")->assertRedirect();
        $this->actingAs($customerA)->delete('/notifications/read')->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $toToggle->id]);
        $this->assertDatabaseHas('notifications', ['id' => $unreadKeep->id, 'is_read' => false]);
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('shipment_exceptions', ['id' => $exception->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'NOTIFICATIONS_READ_CLEARED', 'user_id' => $customerA->id]);
    }

    public function test_notification_center_stats_tabs_type_filters_and_date_groups_in_jakarta_tz(): void
    {
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        // Today (unread)
        $todayNotif = AppNotification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'event_key' => 'grp-today',
            'title' => 'Alpha Alert',
            'message' => 'Created right now.',
            'is_read' => false,
        ]);

        // Yesterday (read)
        $yesterdayNotif = AppNotification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => AppNotification::TYPE_SHIPMENT_DELAYED,
            'event_key' => 'grp-yesterday',
            'title' => 'Beta Delay Alert',
            'message' => 'Logged 24h prior.',
            'is_read' => true,
            'read_at' => now('Asia/Jakarta')->subHours(20),
        ]);
        $yesterdayNotif->forceFill(['created_at' => now('Asia/Jakarta')->subDay()])->save();

        // Earlier (read)
        $earlierNotif = AppNotification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => AppNotification::TYPE_SHIPMENT_DELIVERED,
            'event_key' => 'grp-earlier',
            'title' => 'Gamma Delivery Alert',
            'message' => 'Logged 5 days prior.',
            'is_read' => true,
            'read_at' => now('Asia/Jakarta')->subDays(4),
        ]);
        $earlierNotif->forceFill(['created_at' => now('Asia/Jakarta')->subDays(5)])->save();

        $index = $this->actingAs($customer)->get('/notifications')->assertOk();
        $index->assertSee('SEMUA (3)')
            ->assertSee('BELUM DIBACA (1)')
            ->assertSee('SUDAH DIBACA (2)')
            ->assertSeeInOrder(['Hari Ini (Asia/Jakarta)', 'Kemarin', 'Sebelumnya'])
            ->assertSee($todayNotif->title)
            ->assertSee($yesterdayNotif->title)
            ->assertSee($earlierNotif->title)
            ->assertSee('Hapus yang Terbaca (2)');

        $this->actingAs($customer)->get('/notifications?status=unread')
            ->assertOk()
            ->assertViewHas('notifications', fn ($page) => $page->total() === 1 && $page->first()->id === $todayNotif->id)
            ->assertSee($todayNotif->title);

        $this->actingAs($customer)->get('/notifications?status=read&type=SHIPMENT_DELAYED')
            ->assertOk()
            ->assertViewHas('notifications', fn ($page) => $page->total() === 1 && $page->first()->id === $yesterdayNotif->id)
            ->assertSee($yesterdayNotif->title);
    }

    public function test_notification_meaningful_content_and_targeted_operator_recipient_policy(): void
    {
        $admin = User::factory()->admin()->create();
        $creatingOperator = User::factory()->operator()->create();
        $actingOperator = User::factory()->operator()->create();
        $unrelatedOperator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        $shipment = Shipment::factory()->create([
            'shipment_number' => 'CT-MSG-2026',
            'customer_id' => $customer->id,
            'current_status' => Shipment::STATUS_BOOKED,
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2),
            'is_delayed' => false,
            'created_by' => $creatingOperator->id,
        ]);

        /** @var ShipmentTrackingService $tracking */
        $tracking = app(ShipmentTrackingService::class);
        /** @var EtaService $eta */
        $eta = app(EtaService::class);
        /** @var ExceptionService $exceptions */
        $exceptions = app(ExceptionService::class);

        $t0 = now();
        // Acting operator moves BOOKED -> PICKED_UP -> IN_TRANSIT
        $tracking->addEvent($shipment, [
            'status' => Shipment::STATUS_PICKED_UP,
            'occurred_at' => $t0,
            'location_name' => 'Port of Tanjung Priok',
            'description' => 'Picked up',
        ], $actingOperator);

        $notif = AppNotification::where('user_id', $customer->id)
            ->where('type', AppNotification::TYPE_STATUS_CHANGED)
            ->firstOrFail();

        $this->assertEquals('Status Pengiriman Diperbarui', $notif->title);
        $this->assertStringContainsString('CT-MSG-2026', $notif->message);
        $this->assertStringContainsString('Dijadwalkan (BOOKED) menjadi Telah Dijemput (PICKED_UP)', $notif->message);
        $this->assertEquals(route('shipments.show', $shipment->id), $notif->targetUrl());

        // Targeted distribution: Customer + Admin + Creating Operator receive alert;
        // Acting operator is not self-notified and unrelated extra operator is not spammed
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => AppNotification::TYPE_STATUS_CHANGED]);
        $this->assertDatabaseHas('notifications', ['user_id' => $creatingOperator->id, 'type' => AppNotification::TYPE_STATUS_CHANGED]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $actingOperator->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $unrelatedOperator->id]);

        // Delay notification content
        $eta->updateEta($shipment->fresh(), $shipment->expected_arrival->copy()->addHours(12), 'Port queue', $actingOperator);
        $delayNotif = AppNotification::where('user_id', $customer->id)->where('type', AppNotification::TYPE_SHIPMENT_DELAYED)->firstOrFail();
        $this->assertEquals('Keterlambatan Pengiriman Terdeteksi', $delayNotif->title);
        $this->assertStringContainsString('Tingkat keparahan: Sedang (MEDIUM)', $delayNotif->message);

        // Exception create + resolve messages & exception URL
        $exception = $exceptions->create($shipment->fresh(), [
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'description' => 'Squall near strait',
            'detected_at' => $t0->copy()->addMinute(),
        ], $actingOperator);

        $exCreateNotif = AppNotification::where('user_id', $customer->id)->where('type', AppNotification::TYPE_EXCEPTION_CREATED)->firstOrFail();
        $this->assertEquals('Kendala Pengiriman Baru', $exCreateNotif->title);
        $this->assertStringContainsString('WEATHER_DELAY', $exCreateNotif->message);
        $this->assertEquals(route('exceptions.show', $exception->id), $exCreateNotif->targetUrl());

        $this->travel(2)->minutes();
        $exceptions->updateStatus($exception, [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Clear.',
        ], $actingOperator);

        $exResolveNotif = AppNotification::where('user_id', $customer->id)->where('type', AppNotification::TYPE_EXCEPTION_RESOLVED)->firstOrFail();
        $this->assertEquals('Kendala Pengiriman Diselesaikan', $exResolveNotif->title);
        $this->assertStringContainsString('telah diselesaikan', $exResolveNotif->message);

        // Delivered content
        $tracking->addEvent($shipment->fresh(), [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'occurred_at' => $t0->copy()->addMinutes(3),
            'location_name' => 'Singapore',
            'description' => 'Transit',
        ], $actingOperator);
        $tracking->addEvent($shipment->fresh(), [
            'status' => Shipment::STATUS_DELIVERED,
            'occurred_at' => $t0->copy()->addMinutes(4),
            'location_name' => 'Rotterdam',
            'description' => 'Arrived',
        ], $actingOperator);

        $delivNotif = AppNotification::where('user_id', $customer->id)->where('type', AppNotification::TYPE_SHIPMENT_DELIVERED)->firstOrFail();
        $this->assertEquals('Pengiriman Berhasil Terkirim', $delivNotif->title);
        $this->assertStringContainsString('telah tiba di lokasi tujuan', $delivNotif->message);
    }
}
