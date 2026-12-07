<?php

namespace Tests\Feature;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CrossOpdWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pbg_service_is_seeded_with_3_requirements_and_5_cross_opd_workflow_steps(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->assertDatabaseCount('services', 3);
        $this->assertDatabaseCount('service_requirements', 7);
        $this->assertDatabaseCount('workflow_steps', 9);

        $pbg = Service::where('name', 'Izin Mendirikan Bangunan (PBG)')
            ->with(['organization', 'requirements', 'workflowSteps.organization'])
            ->first();

        $this->assertNotNull($pbg);
        $this->assertSame('Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu', $pbg->organization->name);
        $this->assertTrue($pbg->is_active);
        $this->assertTrue($pbg->is_assumption);

        $this->assertCount(3, $pbg->requirements);
        $this->assertEqualsCanonicalizing(
            ['Fotokopi KTP', 'Sertifikat Tanah', 'Gambar Rancangan Bangunan'],
            $pbg->requirements->pluck('name')->all()
        );

        $steps = $pbg->workflowSteps()->with('organization')->orderBy('step_order')->get();
        $this->assertCount(5, $steps);

        $this->assertSame(
            [
                'Penerimaan Berkas',
                'Verifikasi Teknis Tata Ruang',
                'Verifikasi Lingkungan',
                'Rapat TPA/TPA',
                'Penandatanganan Izin',
            ],
            $steps->pluck('name')->all()
        );

        $this->assertSame(
            [
                'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
                'Dinas Pekerjaan Umum dan Tata Ruang',
                'Dinas Lingkungan Hidup',
                'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
                'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
            ],
            $steps->map(fn (WorkflowStep $step): ?string => $step->organization?->name)->all()
        );

        $this->assertSame([24, 72, 48, 24, 24], $steps->pluck('sla_hours')->all());
    }

    public function test_admin_applications_dashboard_exposes_cross_opd_workflow_steps_and_flags(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $wargaUser = $this->createWargaUser();
        $petugasUser = $this->createPetugasUser();
        $pbg = Service::where('name', 'Izin Mendirikan Bangunan (PBG)')->firstOrFail();

        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $pbg->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Hendra Kusuma (Fiktif)',
        ])->assertRedirect('/applications/create');

        $response = $this->actingAs($petugasUser)->get('/admin/applications');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Applications/Index')
            ->has('applications', 1)
            ->where('applications.0.service_name', 'Izin Mendirikan Bangunan (PBG)')
            ->where('applications.0.total_sla_hours', 192)
            ->has('applications.0.workflow_steps', 5)
            ->where('applications.0.workflow_steps.0.organization_name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
            ->where('applications.0.workflow_steps.0.is_cross_opd', false)
            ->where('applications.0.workflow_steps.1.organization_name', 'Dinas Pekerjaan Umum dan Tata Ruang')
            ->where('applications.0.workflow_steps.1.is_cross_opd', true)
            ->where('applications.0.workflow_steps.2.organization_name', 'Dinas Lingkungan Hidup')
            ->where('applications.0.workflow_steps.2.is_cross_opd', true)
        );
    }
}
