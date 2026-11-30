<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    /**
     * Seed realistic international shipments with cargo items.
     */
    public function run(): void
    {
        $operator = User::where('email', 'operator@cargotrace.io')->first()
            ?? User::where('role', User::ROLE_OPERATOR)->first();
        $customerA = User::where('email', 'customer@cargotrace.io')->first();
        $customerB = User::where('email', 'acme@cargotrace.io')->first();

        $maersk = Carrier::where('carrier_code', 'MAEU')->first();
        $dhl = Carrier::where('carrier_code', 'DHLGF')->first();
        $cma = Carrier::where('carrier_code', 'CMDU')->first();
        $nippon = Carrier::where('carrier_code', 'NEXC')->first();

        $jakarta = Location::where('city', 'Jakarta')->first();
        $singapore = Location::where('city', 'Singapore')->first();
        $rotterdam = Location::where('city', 'Rotterdam')->first();
        $tokyo = Location::where('city', 'Tokyo')->first();
        $losAngeles = Location::where('city', 'Los Angeles')->first();
        $surabaya = Location::where('city', 'Surabaya')->first();

        if (! $operator || ! $customerA || ! $customerB || ! $maersk || ! $dhl || ! $cma || ! $nippon || ! $jakarta || ! $singapore || ! $rotterdam || ! $tokyo || ! $losAngeles || ! $surabaya) {
            return;
        }

        $shipments = [
            [
                'shipment_number' => 'CT-2026-100001',
                'customer_id' => $customerA->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $jakarta->id,
                'destination_location_id' => $rotterdam->id,
                'cargo_type' => 'Containerized Electronics',
                'weight' => 14250.50,
                'volume' => 42.800,
                'expected_departure' => now()->subDays(12),
                'expected_arrival' => now()->addDays(6),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'notes' => '40ft High-Cube dry container sealed at Tanjung Priok.',
                'created_by' => $operator->id,
                'items' => [
                    [
                        'item_name' => 'Industrial Power Inverters',
                        'description' => 'Shock-mounted export crates, moisture barrier packed.',
                        'quantity' => 24,
                        'unit' => 'Crates',
                        'weight' => 8400.00,
                        'volume' => 24.500,
                    ],
                    [
                        'item_name' => 'Network Switch Chassis',
                        'description' => 'Anti-static palletized cartons.',
                        'quantity' => 16,
                        'unit' => 'Pallets',
                        'weight' => 5850.50,
                        'volume' => 18.300,
                    ],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-100002',
                'customer_id' => $customerA->id,
                'carrier_id' => $dhl->id,
                'origin_location_id' => $singapore->id,
                'destination_location_id' => $tokyo->id,
                'cargo_type' => 'Precision Semiconductors',
                'weight' => 1840.00,
                'volume' => 6.250,
                'expected_departure' => now()->subDays(5),
                'expected_arrival' => now()->subDay(),
                'current_status' => Shipment::STATUS_DELIVERED,
                'notes' => 'Priority express air-sea corridor.',
                'created_by' => $operator->id,
                'items' => [
                    [
                        'item_name' => 'Sensor Control Boards',
                        'description' => 'Vacuum-sealed ESD trays inside climate-safe cases.',
                        'quantity' => 40,
                        'unit' => 'Cases',
                        'weight' => 1840.00,
                        'volume' => 6.250,
                    ],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-100003',
                'customer_id' => $customerB->id,
                'carrier_id' => $cma->id,
                'origin_location_id' => $surabaya->id,
                'destination_location_id' => $losAngeles->id,
                'cargo_type' => 'Apparel & Textiles',
                'weight' => 9650.00,
                'volume' => 36.400,
                'expected_departure' => now()->subDays(3),
                'expected_arrival' => now()->addDays(15),
                'current_status' => Shipment::STATUS_PICKED_UP,
                'notes' => 'Export garment batch with phytosanitary clearance.',
                'created_by' => $operator->id,
                'items' => [
                    [
                        'item_name' => 'Woven Cotton Outerwear',
                        'description' => 'Export-grade corrugated master cartons.',
                        'quantity' => 320,
                        'unit' => 'Cartons',
                        'weight' => 6400.00,
                        'volume' => 24.000,
                    ],
                    [
                        'item_name' => 'Denim Fabric Rolls',
                        'description' => 'Wrapped industrial textile rolls on wooden skids.',
                        'quantity' => 50,
                        'unit' => 'Rolls',
                        'weight' => 3250.00,
                        'volume' => 12.400,
                    ],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-100004',
                'customer_id' => $customerB->id,
                'carrier_id' => $nippon->id,
                'origin_location_id' => $jakarta->id,
                'destination_location_id' => $singapore->id,
                'cargo_type' => 'Temperature-Controlled Medical',
                'weight' => 2450.25,
                'volume' => 9.100,
                'expected_departure' => now()->addDays(2),
                'expected_arrival' => now()->addDays(5),
                'current_status' => Shipment::STATUS_BOOKED,
                'notes' => 'Reefer container pre-cooled to 4°C.',
                'created_by' => $operator->id,
                'items' => [
                    [
                        'item_name' => 'Diagnostic Lab Kits',
                        'description' => 'Insulated thermal containers with data loggers.',
                        'quantity' => 18,
                        'unit' => 'Pallets',
                        'weight' => 2450.25,
                        'volume' => 9.100,
                    ],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-100005',
                'customer_id' => $customerA->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $tokyo->id,
                'destination_location_id' => $jakarta->id,
                'cargo_type' => 'Industrial Machinery',
                'weight' => 18200.00,
                'volume' => 52.000,
                'expected_departure' => now()->addDays(4),
                'expected_arrival' => now()->addDays(14),
                'current_status' => Shipment::STATUS_CREATED,
                'notes' => 'Heavy lift flat-rack allocation pending berth confirmation.',
                'created_by' => $operator->id,
                'items' => [
                    [
                        'item_name' => 'CNC Milling Assembly',
                        'description' => 'Steel-banded heavy machinery crate.',
                        'quantity' => 2,
                        'unit' => 'Units',
                        'weight' => 18200.00,
                        'volume' => 52.000,
                    ],
                ],
            ],
        ];

        foreach ($shipments as $entry) {
            $items = $entry['items'];
            unset($entry['items']);

            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => $entry['shipment_number']],
                $entry
            );

            if ($shipment->items()->count() === 0) {
                $shipment->items()->createMany($items);
            }
        }
    }
}
