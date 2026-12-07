<?php

namespace Database\Seeders;

use App\Modules\Licensing\Models\Application;
use Illuminate\Database\Seeder;

/**
 * Membuat kumpulan historis permohonan sintetis untuk simulasi dashboard.
 */
class HistoricalDataSeeder extends Seeder
{
    public function run(): void
    {
        Application::factory()->count(50)->create();
    }
}
