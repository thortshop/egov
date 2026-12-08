<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Procurement\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            [
                'name' => 'CV Vendor Simulasi Satu',
                'email' => 'vendor1@egov.test',
                'npwp' => '00.000.000.0-000.001',
            ],
            [
                'name' => 'PT Vendor Simulasi Dua',
                'email' => 'vendor2@egov.test',
                'npwp' => '00.000.000.0-000.002',
            ],
            [
                'name' => 'CV Vendor Simulasi Tiga',
                'email' => 'vendor3@egov.test',
                'npwp' => '00.000.000.0-000.003',
            ],
        ] as $definition) {
            $user = User::query()->updateOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => 'password',
                    'position_id' => null,
                ],
            );

            Vendor::query()->updateOrCreate(
                ['npwp' => $definition['npwp']],
                [
                    'user_id' => $user->id,
                    'name' => $definition['name'],
                    'is_assumption' => true,
                    'assumption_note' => config('procurement.vendor_assumption_note'),
                ],
            );
        }
    }
}
