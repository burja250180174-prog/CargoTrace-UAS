<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Seed realistic international logistics carriers.
     */
    public function run(): void
    {
        $carriers = [
            [
                'carrier_name' => 'Maersk Line Global',
                'carrier_code' => 'MAEU',
                'contact_person' => 'Hendrik Santoso',
                'email' => 'ops.id@maersk-demo.example',
                'phone' => '+62 21 5082 1100',
                'address' => 'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan',
                'description' => 'Global containerized ocean freight carrier covering Asia-Europe and Trans-Pacific lanes.',
                'is_active' => true,
            ],
            [
                'carrier_name' => 'DHL Global Forwarding',
                'carrier_code' => 'DHLGF',
                'contact_person' => 'Siti Rahmawati',
                'email' => 'freight@dhl-demo.example',
                'phone' => '+62 21 5091 3400',
                'address' => 'Soekarno-Hatta Cargo Area, Tangerang',
                'description' => 'Priority air freight and customs-cleared multimodal forwarding.',
                'is_active' => true,
            ],
            [
                'carrier_name' => 'CMA CGM Asia Pacific',
                'carrier_code' => 'CMDU',
                'contact_person' => 'Marcus Lim',
                'email' => 'apac@cmacgm-demo.example',
                'phone' => '+65 6371 2000',
                'address' => '9 North Buona Vista Drive, Singapore',
                'description' => 'Maritime container shipping across Southeast Asia, East Asia, and Europe.',
                'is_active' => true,
            ],
            [
                'carrier_name' => 'Nippon Express Cargo',
                'carrier_code' => 'NEXC',
                'contact_person' => 'Kenji Takahashi',
                'email' => 'dispatch@nippon-demo.example',
                'phone' => '+81 3 5801 1111',
                'address' => '2-10-1 Higashi-Shimbashi, Minato-ku, Tokyo',
                'description' => 'Precision electronics and cold-chain international freight.',
                'is_active' => true,
            ],
            [
                'carrier_name' => 'Pacific Legacy Freight',
                'carrier_code' => 'PLFC',
                'contact_person' => 'Arif Nugroho',
                'email' => 'support@pacificlegacy-demo.example',
                'phone' => '+62 31 329 4410',
                'address' => 'Jl. Perak Timur No. 88, Surabaya',
                'description' => 'Regional feeder vessel operator (currently suspended for fleet maintenance).',
                'is_active' => false,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                ['carrier_code' => $carrier['carrier_code']],
                $carrier
            );
        }
    }
}
