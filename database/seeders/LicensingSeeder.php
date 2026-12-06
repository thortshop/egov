<?php

namespace Database\Seeders;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Seeder;

/**
 * Mengisi data awal layanan perizinan dummy ("Izin Usaha Mikro") di bawah DPMPTSP.
 * Ditandai is_assumption = true karena dokumen SOP detail belum dilampirkan.
 */
class LicensingSeeder extends Seeder
{
    private const DPMPTSP_NAME = 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dpmptsp = Organization::query()
            ->where('name', self::DPMPTSP_NAME)
            ->firstOrFail();

        $service = Service::query()->updateOrCreate(
            [
                'organization_id' => $dpmptsp->id,
                'name' => 'Izin Usaha Mikro',
            ],
            [
                'description' => 'Layanan simulasi penerbitan Izin Usaha Mikro pada DPMPTSP Kabupaten Kuningan (asumsi SOP awal).',
                'is_active' => true,
                'legal_basis' => null,
                'source_document' => null,
                'is_assumption' => true,
            ]
        );

        foreach ($this->requirements() as $requirement) {
            ServiceRequirement::query()->updateOrCreate(
                [
                    'service_id' => $service->id,
                    'name' => $requirement['name'],
                ],
                [
                    'is_mandatory' => $requirement['is_mandatory'],
                    'legal_basis' => null,
                    'source_document' => null,
                    'is_assumption' => true,
                ]
            );
        }

        foreach ($this->workflowSteps() as $step) {
            WorkflowStep::query()->updateOrCreate(
                [
                    'service_id' => $service->id,
                    'step_order' => $step['step_order'],
                ],
                [
                    'name' => $step['name'],
                    'role_required' => $step['role_required'],
                    'sla_hours' => $step['sla_hours'],
                    'legal_basis' => null,
                    'source_document' => null,
                    'is_assumption' => true,
                ]
            );
        }
    }

    /**
     * Syarat dokumen asumsi untuk Izin Usaha Mikro.
     *
     * @return list<array{name: string, is_mandatory: bool}>
     */
    private function requirements(): array
    {
        return [
            ['name' => 'Fotokopi KTP', 'is_mandatory' => true],
            ['name' => 'Surat Keterangan Usaha', 'is_mandatory' => true],
        ];
    }

    /**
     * Tahapan alur kerja asumsi untuk Izin Usaha Mikro.
     *
     * @return list<array{step_order: int, name: string, role_required: string, sla_hours: int}>
     */
    private function workflowSteps(): array
    {
        return [
            [
                'step_order' => 1,
                'name' => 'Penerimaan & Verifikasi Berkas',
                'role_required' => 'Operator',
                'sla_hours' => 24,
            ],
            [
                'step_order' => 2,
                'name' => 'Survei Lapangan',
                'role_required' => 'Eselon IV.a',
                'sla_hours' => 48,
            ],
            [
                'step_order' => 3,
                'name' => 'Penandatanganan Izin',
                'role_required' => 'Eselon II.b',
                'sla_hours' => 24,
            ],
        ];
    }
}
