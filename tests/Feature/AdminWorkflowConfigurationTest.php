<?php

namespace Tests\Feature;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Licensing\Services\SlaCalculatorService;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminWorkflowConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);
    }

    public function test_workflow_configuration_page_is_available_only_in_officer_mode(): void
    {
        $this->get('/admin/workflows')->assertForbidden();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->get('/admin/workflows');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Workflows/Index')
            ->has('services', 3)
            ->has('organizations')
        );
    }

    public function test_officer_can_change_sla_and_new_applications_use_the_updated_total(): void
    {
        $service = Service::query()
            ->where('name', 'Izin Usaha Mikro')
            ->firstOrFail();
        $step = $service->workflowSteps()->orderBy('step_order')->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 60]);

        $response->assertRedirect('/admin/workflows');
        $this->assertDatabaseHas('workflow_steps', [
            'id' => $step->id,
            'sla_hours' => 60,
        ]);

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Setelah Perubahan SLA (Fiktif)',
        ])->assertRedirect();

        $application = Application::query()
            ->where('applicant_name', 'Pemohon Setelah Perubahan SLA (Fiktif)')
            ->firstOrFail();
        $result = app(SlaCalculatorService::class)->evaluate($application, Carbon::parse('2026-12-01 08:00:00'));

        $this->assertSame(132, $result['total_sla_hours']);
    }

    public function test_officer_can_add_a_workflow_step_at_the_end_of_a_service(): void
    {
        $service = Service::query()
            ->where('name', 'Perekaman KTP-el')
            ->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->post("/admin/workflows/{$service->id}/steps", [
                'name' => 'Pemeriksaan Akhir (Simulasi)',
                'role_required' => 'Operator',
                'sla_hours' => 12,
                'organization_id' => $service->organization_id,
                'legal_basis' => 'Asumsi simulasi: pemeriksaan akhir tambahan.',
                'source_document' => null,
                'is_assumption' => true,
            ]);

        $response->assertRedirect('/admin/workflows');
        $this->assertDatabaseHas('workflow_steps', [
            'service_id' => $service->id,
            'step_order' => 2,
            'name' => 'Pemeriksaan Akhir (Simulasi)',
            'sla_hours' => 12,
            'is_assumption' => true,
        ]);
    }

    public function test_new_application_sla_tracks_added_and_deleted_workflow_steps(): void
    {
        $service = Service::query()
            ->where('name', 'Perekaman KTP-el')
            ->firstOrFail();
        $attributes = [
            'name' => 'Pemeriksaan Tambahan (Simulasi)',
            'role_required' => 'Operator',
            'sla_hours' => 12,
            'organization_id' => $service->organization_id,
            'legal_basis' => 'Asumsi simulasi: pemeriksaan tambahan.',
            'source_document' => null,
            'is_assumption' => true,
        ];

        $this->withSession(['simulator_role' => 'petugas'])
            ->post("/admin/workflows/{$service->id}/steps", $attributes)
            ->assertRedirect('/admin/workflows');

        $addedStep = $service->workflowSteps()->where('name', $attributes['name'])->firstOrFail();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Dengan Langkah Tambahan (Fiktif)',
        ])->assertRedirect();
        $withStep = Application::query()
            ->where('applicant_name', 'Pemohon Dengan Langkah Tambahan (Fiktif)')
            ->firstOrFail();

        $this->assertSame(
            36,
            app(SlaCalculatorService::class)->evaluate($withStep, Carbon::parse('2026-12-01 08:00:00'))['total_sla_hours']
        );

        $this->withSession(['simulator_role' => 'petugas'])
            ->delete("/admin/workflows/{$addedStep->id}")
            ->assertRedirect('/admin/workflows');

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Setelah Langkah Dihapus (Fiktif)',
        ])->assertRedirect();
        $withoutStep = Application::query()
            ->where('applicant_name', 'Pemohon Setelah Langkah Dihapus (Fiktif)')
            ->firstOrFail();

        $this->assertSame(
            24,
            app(SlaCalculatorService::class)->evaluate($withoutStep, Carbon::parse('2026-12-01 08:00:00'))['total_sla_hours']
        );
    }

    public function test_officer_can_delete_a_workflow_step_without_application_history(): void
    {
        $step = WorkflowStep::query()
            ->whereHas('service', fn ($query) => $query->where('name', 'Izin Usaha Mikro'))
            ->where('step_order', 3)
            ->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->delete("/admin/workflows/{$step->id}");

        $response->assertRedirect('/admin/workflows');
        $this->assertDatabaseMissing('workflow_steps', ['id' => $step->id]);
    }

    public function test_workflow_step_with_application_history_cannot_be_deleted(): void
    {
        $service = Service::query()
            ->where('name', 'Izin Usaha Mikro')
            ->firstOrFail();
        $step = $service->workflowSteps()->orderBy('step_order')->firstOrFail();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Dengan Riwayat (Fiktif)',
        ])->assertRedirect();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->delete("/admin/workflows/{$step->id}");

        $response->assertRedirect('/admin/workflows');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('workflow_steps', ['id' => $step->id]);
    }

    public function test_warga_mode_cannot_change_workflow_configuration(): void
    {
        $step = WorkflowStep::query()->firstOrFail();

        $this->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 12])
            ->assertForbidden();
    }

    public function test_switching_to_warga_from_workflow_configuration_redirects_out_of_admin_area(): void
    {
        $response = $this->from('/admin/workflows')
            ->withSession(['simulator_role' => 'petugas'])
            ->post('/simulator/role', ['role' => 'warga']);

        $response->assertRedirect('/applications/create');
        $response->assertSessionHas('simulator_role', 'warga');
    }

    public function test_sla_hours_must_be_a_positive_integer(): void
    {
        $step = WorkflowStep::query()->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 0]);

        $response->assertSessionHasErrors('sla_hours');
        $this->assertDatabaseMissing('workflow_steps', [
            'id' => $step->id,
            'sla_hours' => 0,
        ]);
    }

    public function test_service_must_keep_at_least_one_workflow_step(): void
    {
        $step = WorkflowStep::query()
            ->whereHas('service', fn ($query) => $query->where('name', 'Perekaman KTP-el'))
            ->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->delete("/admin/workflows/{$step->id}");

        $response->assertRedirect('/admin/workflows');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('workflow_steps', ['id' => $step->id]);
    }
}
