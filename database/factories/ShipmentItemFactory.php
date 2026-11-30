<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipmentItem>
 */
class ShipmentItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'item_name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'quantity' => fake()->numberBetween(1, 50),
            'unit' => fake()->randomElement(['Pallets', 'Crates', 'Cartons', 'Units']),
            'weight' => fake()->randomFloat(2, 10, 1200),
            'volume' => fake()->randomFloat(3, 0.25, 12.0),
        ];
    }
}
