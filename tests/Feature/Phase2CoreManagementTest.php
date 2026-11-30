<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2CoreManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_eloquent_relationships_work_across_core_models(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $admin->id,
        ]);

        $item = ShipmentItem::factory()->create([
            'shipment_id' => $shipment->id,
        ]);

        $this->assertTrue($shipment->customer->is($customer));
        $this->assertTrue($shipment->carrier->is($carrier));
        $this->assertTrue($shipment->originLocation->is($origin));
        $this->assertTrue($shipment->destinationLocation->is($destination));
        $this->assertTrue($shipment->creator->is($admin));
        $this->assertTrue($shipment->items->contains($item));

        $this->assertTrue($customer->shipments->contains($shipment));
        $this->assertTrue($admin->createdShipments->contains($shipment));
        $this->assertTrue($carrier->shipments->contains($shipment));
        $this->assertTrue($origin->originShipments->contains($shipment));
        $this->assertTrue($destination->destinationShipments->contains($shipment));
        $this->assertTrue($item->shipment->is($shipment));
    }

    public function test_operator_can_create_and_update_shipment_with_items(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $response = $this->actingAs($operator)->post('/shipments', [
            'shipment_number' => 'CT-2026-990001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Industrial Electronics',
            'weight' => 1500.50,
            'volume' => 12.250,
            'expected_departure' => now()->addDay()->format('Y-m-d\TH:i'),
            'expected_arrival' => now()->addDays(6)->format('Y-m-d\TH:i'),
            'current_status' => Shipment::STATUS_CREATED,
            'notes' => 'Handle with care',
            'items' => [
                [
                    'item_name' => 'Control Unit',
                    'description' => 'Sealed box',
                    'quantity' => 5,
                    'unit' => 'Crates',
                    'weight' => 300,
                    'volume' => 2.5,
                ],
            ],
        ]);

        $shipment = Shipment::where('shipment_number', 'CT-2026-990001')->firstOrFail();
        $response->assertRedirect("/shipments/{$shipment->id}");

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'created_by' => $operator->id,
            'current_status' => Shipment::STATUS_CREATED,
        ]);
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_name' => 'Control Unit',
            'quantity' => 5,
        ]);

        // Update shipment
        $this->actingAs($operator)
            ->put("/shipments/{$shipment->id}", [
                'shipment_number' => 'CT-2026-990001',
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => 'Precision Medical Hardware',
                'weight' => 1600.00,
                'volume' => 13.000,
                'expected_departure' => now()->addDay()->format('Y-m-d\TH:i'),
                'expected_arrival' => now()->addDays(7)->format('Y-m-d\TH:i'),
                'current_status' => Shipment::STATUS_BOOKED,
                'notes' => 'Updated notes',
                'items' => [
                    [
                        'item_name' => 'Diagnostic Scanner',
                        'description' => 'Shock pallet',
                        'quantity' => 2,
                        'unit' => 'Pallets',
                        'weight' => 800,
                        'volume' => 6.5,
                    ],
                ],
            ])
            ->assertRedirect("/shipments/{$shipment->id}");

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Precision Medical Hardware',
            'current_status' => Shipment::STATUS_BOOKED,
        ]);
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_name' => 'Diagnostic Scanner',
        ]);
    }

    public function test_shipment_validation_rejects_duplicate_numbers_and_invalid_dates(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        Shipment::factory()->create([
            'shipment_number' => 'CT-2026-DUP001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator)
            ->post('/shipments', [
                'shipment_number' => 'CT-2026-DUP001',
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $origin->id,
                'cargo_type' => 'Freight',
                'weight' => 100,
                'volume' => 1.5,
                'expected_departure' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'expected_arrival' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'items' => [],
            ])
            ->assertSessionHasErrors([
                'shipment_number',
                'destination_location_id',
                'expected_arrival',
                'items',
            ]);
    }

    public function test_customer_cannot_view_other_customers_shipment_or_modify_shipments(): void
    {
        $operator = User::factory()->operator()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $shipmentA = Shipment::factory()->create([
            'shipment_number' => 'CT-2026-CUSTA1',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $shipmentB = Shipment::factory()->create([
            'shipment_number' => 'CT-2026-CUSTB1',
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
        ]);

        $this->actingAs($customerA)
            ->get('/shipments')
            ->assertOk()
            ->assertSee('CT-2026-CUSTA1')
            ->assertDontSee('CT-2026-CUSTB1');

        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}")->assertOk();
        $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}")->assertForbidden();
        $this->actingAs($customerA)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}/edit")->assertForbidden();
        $this->actingAs($customerA)->delete("/shipments/{$shipmentA->id}")->assertForbidden();
    }

    public function test_only_admin_can_manage_carriers_and_locations(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        // Admin creates and updates carrier
        $this->actingAs($admin)->post('/carriers', [
            'carrier_name' => 'Oceanic Test Carrier',
            'carrier_code' => 'OTCR',
            'contact_person' => 'Budi Santoso',
            'email' => 'budi@oceanic.test',
            'phone' => '+62 21 5550 7777',
            'address' => 'Jakarta',
            'is_active' => true,
        ])->assertRedirect();

        $carrier = Carrier::where('carrier_code', 'OTCR')->firstOrFail();

        $this->actingAs($admin)->put("/carriers/{$carrier->id}", [
            'carrier_name' => 'Oceanic Updated Carrier',
            'carrier_code' => 'OTCR',
            'contact_person' => 'Budi Santoso',
            'email' => 'budi@oceanic.test',
            'phone' => '+62 21 5550 7777',
            'address' => 'Jakarta',
            'is_active' => false,
        ])->assertRedirect("/carriers/{$carrier->id}");

        $this->assertDatabaseHas('carriers', [
            'id' => $carrier->id,
            'carrier_name' => 'Oceanic Updated Carrier',
            'is_active' => false,
        ]);

        // Admin creates location and coordinate validation works
        $this->actingAs($admin)->post('/locations', [
            'location_name' => 'Invalid Coords Hub',
            'city' => 'Nowhere',
            'country' => 'Test',
            'address' => 'Test St',
            'latitude' => 120.5,
            'longitude' => -200.5,
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($admin)->post('/locations', [
            'location_name' => 'Belawan Container Hub',
            'city' => 'Medan',
            'country' => 'Indonesia',
            'address' => 'Pelabuhan Belawan',
            'latitude' => 3.7889000,
            'longitude' => 98.6852000,
        ])->assertRedirect();

        $location = Location::where('location_name', 'Belawan Container Hub')->firstOrFail();

        // Operator can view carriers/locations, cannot create/edit/delete
        $this->actingAs($operator)->get('/carriers')->assertOk();
        $this->actingAs($operator)->get('/locations')->assertOk();
        $this->actingAs($operator)->get('/carriers/create')->assertForbidden();
        $this->actingAs($operator)->post('/carriers', [])->assertForbidden();
        $this->actingAs($operator)->get("/locations/{$location->id}/edit")->assertForbidden();
        $this->actingAs($operator)->delete("/locations/{$location->id}")->assertForbidden();

        // Customer cannot view or manage carriers/locations
        $this->actingAs($customer)->get('/carriers')->assertForbidden();
        $this->actingAs($customer)->get('/locations')->assertForbidden();
    }

    public function test_admin_can_delete_shipment_while_operator_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create(['created_by' => $operator->id]);

        $this->actingAs($operator)->delete("/shipments/{$shipment->id}")->assertForbidden();
        $this->actingAs($admin)->delete("/shipments/{$shipment->id}")->assertRedirect('/shipments');

        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }
}
