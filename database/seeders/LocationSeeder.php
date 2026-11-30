<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed realistic international port, airport, and logistics hub locations.
     */
    public function run(): void
    {
        $locations = [
            [
                'location_name' => 'Port of Tanjung Priok',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok, Jakarta Utara',
                'latitude' => -6.1045000,
                'longitude' => 106.8805000,
                'description' => 'Primary Indonesian international container seaport.',
            ],
            [
                'location_name' => 'Port of Singapore (PSA Tuas)',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'address' => '1 HarbourDrive, PSA Vista, Singapore',
                'latitude' => 1.2644000,
                'longitude' => 103.8220000,
                'description' => 'Major Southeast Asian transshipment hub.',
            ],
            [
                'location_name' => 'Port of Rotterdam (Maasvlakte II)',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'address' => 'Wilhelminakade 909, 3072 AP Rotterdam',
                'latitude' => 51.9555000,
                'longitude' => 4.0410000,
                'description' => 'Deep-sea European gateway terminal.',
            ],
            [
                'location_name' => 'Port of Tokyo (Ohi Terminal)',
                'city' => 'Tokyo',
                'country' => 'Japan',
                'address' => '2-1-2 Yashio, Shinagawa-ku, Tokyo',
                'latitude' => 35.6119000,
                'longitude' => 139.7764000,
                'description' => 'High-throughput East Asian container terminal.',
            ],
            [
                'location_name' => 'Port of Los Angeles (Pier 400)',
                'city' => 'Los Angeles',
                'country' => 'United States',
                'address' => '2500 Navy Way, San Pedro, CA 90731',
                'latitude' => 33.7292000,
                'longitude' => -118.2620000,
                'description' => 'Trans-Pacific US West Coast container terminal.',
            ],
            [
                'location_name' => 'Tanjung Perak Terminal',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'address' => 'Jl. Kalimas Baru No. 194, Surabaya',
                'latitude' => -7.2022000,
                'longitude' => 112.7332000,
                'description' => 'East Java maritime export hub.',
            ],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                [
                    'location_name' => $location['location_name'],
                    'city' => $location['city'],
                ],
                $location
            );
        }
    }
}
