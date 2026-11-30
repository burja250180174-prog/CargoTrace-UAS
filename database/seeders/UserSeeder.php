<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed baseline Administrator, Logistics Operator, and Customer accounts.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Rafi Pratama',
                'email' => 'admin@cargotrace.io',
                'role' => User::ROLE_ADMIN,
                'company_name' => 'CargoTrace Global HQ',
                'phone' => '+62 21 5550 1001',
                'is_active' => true,
                'password' => 'CargoAdmin!2026',
            ],
            [
                'name' => 'Nadia Kusuma',
                'email' => 'operator@cargotrace.io',
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'CargoTrace Operations Center',
                'phone' => '+62 21 5550 1002',
                'is_active' => true,
                'password' => 'CargoOperator!2026',
            ],
            [
                'name' => 'Daniel Tanuwijaya',
                'email' => 'customer@cargotrace.io',
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Nusantara Electronics Tbk',
                'phone' => '+62 21 5550 2001',
                'is_active' => true,
                'password' => 'CargoCustomer!2026',
            ],
            [
                'name' => 'Clara Wijaya',
                'email' => 'acme@cargotrace.io',
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Pacific Garment Exports',
                'phone' => '+65 6555 8821',
                'is_active' => true,
                'password' => 'CargoCustomer!2026',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'company_name' => $account['company_name'],
                    'phone' => $account['phone'],
                    'is_active' => $account['is_active'],
                    'email_verified_at' => now(),
                    'password' => Hash::make($account['password']),
                ]
            );
        }
    }
}
