<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $departure = now()->addDays(1);
        $arrival = (clone $departure)->addDays(7);

        return [
            'shipment_number' => strtoupper(fake()->unique()->bothify('CT-2026-######')),
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'cargo_type' => fake()->randomElement(['Containerized Freight', 'Electronics', 'Temperature-Controlled', 'Industrial Machinery']),
            'weight' => fake()->randomFloat(2, 150, 18000),
            'volume' => fake()->randomFloat(3, 1.5, 65.0),
            'expected_departure' => $departure,
            'expected_arrival' => $arrival,
            'current_status' => Shipment::STATUS_CREATED,
            'notes' => fake()->sentence(),
            'created_by' => User::factory()->operator(),
        ];
    }
}
