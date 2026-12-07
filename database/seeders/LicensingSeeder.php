<?php

namespace Database\Seeders;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Seeder;

/**
 * Mengisi data awal layanan perizinan simulasi ("Izin Usaha Mikro" dan "Izin Mendirikan Bangunan (PBG)").
 * Ditandai is_assumption = true karena dokumen SOP detail belum dilampirkan.
 */
class LicensingSeeder extends Seeder
{
    private const DPMPTSP_NAME = 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu';

    private const PUPR_NAME = 'Dinas Pekerjaan Umum dan Tata Ruang';

    private const DLH_NAME = 'Dinas Lingkungan Hidup';

    private const DISDUKCAPIL_NAME = 'Dinas Kependudukan dan Pencatatan Sipil';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organizations = Organization::query()
            ->whereIn('name', [
                self::DPMPTSP_NAME,
                self::PUPR_NAME,
                self::DLH_NAME,
                self::DISDUKCAPIL_NAME,
            ])
            ->get()
            ->keyBy('name');

        foreach ($this->serviceDefinitions() as $definition) {
            $owner = $organizations->get($definition['organization_name'])
                ?? throw new \RuntimeException("OPD [{$definition['organization_name']}] belum tersedia.");

            $service = Service::query()->updateOrCreate(
                [
                    'organization_id' => $owner->id,
                    'name' => $definition['name'],
                ],
                [
                    'description' => $definition['description'],
                    'is_active' => true,
                    'legal_basis' => null,
                    'source_document' => null,
                    'is_assumption' => true,
                ]
            );

            foreach ($definition['requirements'] as $requirement) {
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

            foreach ($definition['workflow_steps'] as $step) {
                $stepOrg = $organizations->get($step['organization_name'])
                    ?? throw new \RuntimeException("OPD [{$step['organization_name']}] belum tersedia.");

                WorkflowStep::query()->updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'step_order' => $step['step_order'],
                    ],
                    [
                        'organization_id' => $stepOrg->id,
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
    }

    /**
     * Definisi layanan perizinan beserta syarat dan langkah workflow lintas-OPD.
     *
     * @return list<array{
     *     name: string,
     *     description: string,
     *     organization_name: string,
     *     requirements: list<array{name: string, is_mandatory: bool}>,
     *     workflow_steps: list<array{
     *         step_order: int,
     *         name: string,
     *         organization_name: string,
     *         role_required: string,
     *         sla_hours: int
     *     }>
     * }>
     */
    private function serviceDefinitions(): array
    {
        return [
            [
                'name' => 'Izin Usaha Mikro',
                'description' => 'Layanan simulasi penerbitan Izin Usaha Mikro pada DPMPTSP Kabupaten Kuningan (asumsi SOP awal).',
                'organization_name' => self::DPMPTSP_NAME,
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'is_mandatory' => true],
                    ['name' => 'Surat Keterangan Usaha', 'is_mandatory' => true],
                ],
                'workflow_steps' => [
                    [
                        'step_order' => 1,
                        'name' => 'Penerimaan & Verifikasi Berkas',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Operator',
                        'sla_hours' => 24,
                    ],
                    [
                        'step_order' => 2,
                        'name' => 'Survei Lapangan',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Eselon IV.a',
                        'sla_hours' => 48,
                    ],
                    [
                        'step_order' => 3,
                        'name' => 'Penandatanganan Izin',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Eselon II.b',
                        'sla_hours' => 24,
                    ],
                ],
            ],
            [
                'name' => 'Izin Mendirikan Bangunan (PBG)',
                'description' => 'Layanan simulasi Persetujuan Bangunan Gedung (PBG) lintas-OPD antara DPMPTSP, Dinas PUTR, dan Dinas Lingkungan Hidup.',
                'organization_name' => self::DPMPTSP_NAME,
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'is_mandatory' => true],
                    ['name' => 'Sertifikat Tanah', 'is_mandatory' => true],
                    ['name' => 'Gambar Rancangan Bangunan', 'is_mandatory' => true],
                ],
                'workflow_steps' => [
                    [
                        'step_order' => 1,
                        'name' => 'Penerimaan Berkas',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Operator',
                        'sla_hours' => 24,
                    ],
                    [
                        'step_order' => 2,
                        'name' => 'Verifikasi Teknis Tata Ruang',
                        'organization_name' => self::PUPR_NAME,
                        'role_required' => 'Eselon III.b',
                        'sla_hours' => 72,
                    ],
                    [
                        'step_order' => 3,
                        'name' => 'Verifikasi Lingkungan',
                        'organization_name' => self::DLH_NAME,
                        'role_required' => 'Eselon III.b',
                        'sla_hours' => 48,
                    ],
                    [
                        'step_order' => 4,
                        'name' => 'Rapat TPA/TPA',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Eselon IV.a',
                        'sla_hours' => 24,
                    ],
                    [
                        'step_order' => 5,
                        'name' => 'Penandatanganan Izin',
                        'organization_name' => self::DPMPTSP_NAME,
                        'role_required' => 'Eselon II.b',
                        'sla_hours' => 24,
                    ],
                ],
            ],
            [
                'name' => 'Perekaman KTP-el',
                'description' => 'Layanan simulasi perekaman KTP-el pada Disdukcapil; seluruh identitas dan prosedur merupakan asumsi fiktif.',
                'organization_name' => self::DISDUKCAPIL_NAME,
                'requirements' => [
                    ['name' => 'Kartu Keluarga (Simulasi)', 'is_mandatory' => true],
                    ['name' => 'Formulir Perekaman (Simulasi)', 'is_mandatory' => true],
                ],
                'workflow_steps' => [
                    [
                        'step_order' => 1,
                        'name' => 'Perekaman & Verifikasi Identitas',
                        'organization_name' => self::DISDUKCAPIL_NAME,
                        'role_required' => 'Operator',
                        'sla_hours' => 24,
                    ],
                ],
            ],
        ];
    }
}
