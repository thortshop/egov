<?php

namespace Database\Seeders;

use App\Modules\Organization\Models\Organization;
use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementPackage;
use Illuminate\Database\Seeder;

class ProcurementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organization = Organization::query()->orderBy('name')->firstOrFail();

        ProcurementPackage::query()->updateOrCreate(
            ['name' => 'Pengadaan Perangkat Komputer (Simulasi)'],
            [
                'organization_id' => $organization->id,
                'pagu_anggaran' => 150000000,
                'hps' => 125000000,
                'status' => ProcurementStatus::OPEN,
                'kak' => 'Pengadaan perangkat komputer untuk kebutuhan simulasi pemerintahan.',
                'legal_basis' => config('procurement.legal_basis'),
                'source_document' => config('procurement.source_document'),
                'is_assumption' => true,
                'assumption_note' => config('procurement.package_assumption_note'),
            ],
        );
    }
}
