<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            UserSeeder::class,
            VendorSeeder::class,
            LicensingSeeder::class,
            MarriageSeeder::class,
            ComplaintSeeder::class,
            ProcurementSeeder::class,
            TaxSeeder::class,
            DatasetSeeder::class,
        ]);
    }
}
