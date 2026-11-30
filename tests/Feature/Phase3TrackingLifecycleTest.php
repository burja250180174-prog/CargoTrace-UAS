<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Phase3TrackingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_event_validation_and_creation_records_creator_and_preserves_history(): void
    {
        $operator = User::factory()->operator()->create();
        $location = Location::factory()->create([
            'location_name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
        ]);
        $shipment = Shipment::factory()->create([
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        // Reject nonexistent shipment
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => 999999,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'Invalid shipment',
        ])->assertSessionHasErrors('shipment_id');

        // Reject invalid status
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => 'UNKNOWN_STATE',
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'Invalid status',
        ])->assertSessionHasErrors('status');

        // Reject invalid coordinates and half-provided coordinates
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'latitude' => 95.5,
            'longitude' => -210.0,
            'description' => 'Bad coordinates',
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'latitude' => 1.26,
            'description' => 'Missing longitude',
        ])->assertSessionHasErrors('longitude');

        // Reject invalid timestamp
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => 'not-a-valid-date',
            'description' => 'Invalid timestamp',
        ])->assertSessionHasErrors('occurred_at');

        // Create valid tracking event via standalone route
        $t1 = now()->addMinutes(10);
        $this->actingAs($operator)->post('/tracking-events', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t1->format('Y-m-d H:i:s'),
            'location_id' => $location->id,
            'description' => 'Vessel booking confirmed.',
        ])->assertRedirect("/shipments/{$shipment->id}");

        $firstEvent = TrackingEvent::firstOrFail();
        $this->assertEquals($operator->id, $firstEvent->created_by);
        $this->assertEquals($location->id, $firstEvent->location_id);
        $this->assertTrue($firstEvent->location->is($location));
        $this->assertTrue($firstEvent->creator->is($operator));
        $this->assertTrue($firstEvent->shipment->is($shipment));

        // Add second event and confirm first record is preserved unchanged
        $t2 = $t1->copy()->addHours(2);
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_PICKED_UP,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t2->format('Y-m-d H:i:s'),
            'location_name' => 'Jakarta Terminal',
            'description' => 'Cargo picked up by carrier.',
        ])->assertRedirect("/shipments/{$shipment->id}");

        $this->assertEquals(2, $shipment->trackingEvents()->count());
        $this->assertEquals('Vessel booking confirmed.', $firstEvent->fresh()->description);
        $this->assertEquals(Shipment::STATUS_PICKED_UP, $shipment->fresh()->current_status);
    }

    public function test_shipment_lifecycle_rejects_all_invalid_transitions_and_enforces_terminal_delivered(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create([
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        // INVALID: CREATED -> DELIVERED
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_DELIVERED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'Skip to delivered',
        ])->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_CREATED, $shipment->fresh()->current_status);

        // VALID: CREATED -> BOOKED
        $t = now();
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->format('Y-m-d H:i:s'),
            'description' => 'Booked',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(Shipment::STATUS_BOOKED, $shipment->fresh()->current_status);

        // INVALID: BOOKED -> IN_TRANSIT
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHour()->format('Y-m-d H:i:s'),
            'description' => 'Skip pick up',
        ])->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_BOOKED, $shipment->fresh()->current_status);

        // VALID: BOOKED -> PICKED_UP -> IN_TRANSIT
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_PICKED_UP,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHours(2)->format('Y-m-d H:i:s'),
            'description' => 'Picked up',
        ])->assertSessionHasNoErrors();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHours(3)->format('Y-m-d H:i:s'),
            'description' => 'In transit',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(Shipment::STATUS_IN_TRANSIT, $shipment->fresh()->current_status);

        // INVALID: IN_TRANSIT -> PICKED_UP (backward)
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_PICKED_UP,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHours(4)->format('Y-m-d H:i:s'),
            'description' => 'Backward transition',
        ])->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_IN_TRANSIT, $shipment->fresh()->current_status);

        // VALID: IN_TRANSIT -> DELIVERED
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_DELIVERED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHours(5)->format('Y-m-d H:i:s'),
            'description' => 'Delivered',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->current_status);

        // INVALID: DELIVERED -> CREATED
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t->copy()->addHours(6)->format('Y-m-d H:i:s'),
            'description' => 'Reopen delivered shipment',
        ])->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->current_status);
    }

    public function test_chronological_validation_rejects_earlier_timestamps_and_preserves_existing(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create([
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        $t0800 = now()->startOfDay()->addHours(8);
        $t1400 = now()->startOfDay()->addHours(14);
        $t1000 = now()->startOfDay()->addHours(10);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t0800->format('Y-m-d H:i:s'),
            'description' => 'Initial event at 08:00',
        ])->assertSessionHasNoErrors();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t1400->format('Y-m-d H:i:s'),
            'description' => 'Booked at 14:00',
        ])->assertSessionHasNoErrors();

        // Out-of-order 10:00 event must be rejected
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_PICKED_UP,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t1000->format('Y-m-d H:i:s'),
            'description' => 'Invalid earlier pickup at 10:00',
        ])->assertSessionHasErrors('occurred_at');

        $this->assertEquals(2, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_BOOKED, $shipment->fresh()->current_status);
    }

    public function test_timeline_display_current_location_and_normal_vs_exception_categories(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => Shipment::STATUS_CREATED,
            'created_by' => $operator->id,
        ]);

        // Empty timeline handled cleanly
        $this->actingAs($customer)
            ->get("/shipments/{$shipment->id}/tracking")
            ->assertOk()
            ->assertSee('Belum ada riwayat pelacakan yang tercatat untuk pengiriman ini.')
            ->assertSee('Lokasi saat ini belum tersedia.');

        $t1 = now()->subHours(3);
        $t2 = now()->subHours(1);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'occurred_at' => $t1->format('Y-m-d H:i:s'),
            'location_name' => 'Port of Tanjung Priok',
            'description' => 'Scheduled departure slot.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => Shipment::STATUS_BOOKED,
            'event_category' => TrackingEvent::CATEGORY_EXCEPTION,
            'occurred_at' => $t2->format('Y-m-d H:i:s'),
            'location_name' => 'Port of Singapore',
            'description' => 'Minor customs document check.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)
            ->get("/shipments/{$shipment->id}/tracking")
            ->assertOk()
            ->assertSee('Port of Tanjung Priok')
            ->assertSee('Port of Singapore')
            ->assertSee('Normal')
            ->assertSee('Kendala')
            ->assertSee('Kejadian Terbaru');

        $this->assertEquals('Port of Singapore', $shipment->fresh()->currentLocationLabel());
    }

    public function test_tracking_authorization_and_history_immutability(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $shipmentA = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'created_by' => $operator->id,
        ]);

        $event = TrackingEvent::create([
            'shipment_id' => $shipmentA->id,
            'status' => Shipment::STATUS_CREATED,
            'status_after_event' => Shipment::STATUS_CREATED,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_CREATED,
            'occurred_at' => now(),
            'location_name' => 'Jakarta',
            'description' => 'Created',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        // Admin & Operator allowed
        $this->actingAs($admin)->get('/tracking-events')->assertOk();
        $this->actingAs($admin)->get('/tracking-events/create')->assertOk();
        $this->actingAs($admin)->get("/tracking-events/{$event->id}")->assertOk();
        $this->actingAs($operator)->get("/shipments/{$shipmentA->id}/tracking")->assertOk();

        // Customer A can view own timeline & event detail, cannot create
        $this->actingAs($customerA)->get('/tracking-events')->assertOk()->assertSee($shipmentA->shipment_number);
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/tracking")->assertOk();
        $this->actingAs($customerA)->get("/tracking-events/{$event->id}")->assertOk();
        $this->actingAs($customerA)->get('/tracking-events/create')->assertForbidden();
        $this->actingAs($customerA)->post('/tracking-events', [])->assertForbidden();
        $this->actingAs($customerA)->post("/shipments/{$shipmentA->id}/tracking", [])->assertForbidden();

        // Customer B cannot view Customer A's timeline or event detail
        $this->actingAs($customerB)->get("/shipments/{$shipmentA->id}/tracking")->assertForbidden();
        $this->actingAs($customerB)->get("/tracking-events/{$event->id}")->assertForbidden();
        $this->actingAs($customerB)->get('/tracking-events')->assertOk()->assertDontSee($shipmentA->shipment_number);

        // Policy enforces historical immutability for all roles
        $this->assertFalse($admin->can('update', $event));
        $this->assertFalse($admin->can('delete', $event));
        $this->assertFalse($operator->can('update', $event));
        $this->assertFalse($customerA->can('delete', $event));
    }

    public function test_automatic_initial_tracking_event_and_idempotent_backfill_command(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create(['location_name' => 'Origin Hub', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::factory()->create();

        $service = app(ShipmentService::class);
        $created = $service->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight' => 250.00,
            'volume' => 2.500,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'items' => [
                ['item_name' => 'Panel', 'description' => 'Packed', 'quantity' => 2, 'unit' => 'Boxes'],
            ],
        ], $operator);

        $this->assertEquals(1, $created->trackingEvents()->count());
        $initial = $created->trackingEvents()->firstOrFail();
        $this->assertEquals(Shipment::STATUS_CREATED, $initial->effectiveStatus());
        $this->assertEquals(TrackingEvent::CATEGORY_NORMAL, $initial->effectiveCategory());
        $this->assertEquals('Pengiriman telah dibuat.', $initial->description);

        // Simulate legacy Phase 2 shipment missing tracking history
        $legacyShipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        // Dry run does not write
        Artisan::call('cargotrace:backfill-initial-tracking', ['--dry-run' => true]);
        $this->assertEquals(0, $legacyShipment->trackingEvents()->count());

        // Real backfill creates missing initial event once
        Artisan::call('cargotrace:backfill-initial-tracking');
        $this->assertEquals(1, $legacyShipment->trackingEvents()->count());
        $this->assertEquals(1, $created->trackingEvents()->count());

        // Second run is idempotent
        Artisan::call('cargotrace:backfill-initial-tracking');
        $this->assertEquals(1, $legacyShipment->trackingEvents()->count());
    }

    public function test_tracking_ledger_filter_matches_status_and_category_correctly(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create(['created_by' => $operator->id]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'status_after_event' => Shipment::STATUS_IN_TRANSIT,
            'event_category' => TrackingEvent::CATEGORY_NORMAL,
            'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
            'occurred_at' => now(),
            'location_name' => 'PSA Tuas Transit',
            'description' => 'Transit milestone',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator)
            ->get('/tracking-events?status=IN_TRANSIT&event_category=NORMAL')
            ->assertOk()
            ->assertSee('PSA Tuas Transit');
    }
}
