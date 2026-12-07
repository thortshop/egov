<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminApplicationActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_applications_index_requires_petugas_mode(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->actingAs($this->createWargaUser())
            ->get('/admin/applications')
            ->assertForbidden();

        $response = $this->actingAs($this->createPetugasUser())
            ->get('/admin/applications');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Applications/Index')
            ->has('applications')
            ->has('positions')
        );
    }

    public function test_officer_can_approve_application_and_record_audit_log(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();
        $actor = Position::where('title', 'Kepala Dinas')->firstOrFail();
        $petugasUser = $this->createPetugasUser();

        $this->actingAs($petugasUser);
        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Rina Kartika (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Rina Kartika (Fiktif)')->firstOrFail();

        $response = $this->post("/admin/applications/{$application->id}/action", [
            'action' => 'approve',
            'actor_id' => $actor->id,
            'notes' => 'Seluruh syarat lengkap dan izin disetujui.',
        ]);

        $response->assertRedirect('/admin/applications');
        $response->assertSessionHas('success');

        $application->refresh();
        $this->assertSame(ApplicationStatus::APPROVED, $application->status);
        $this->assertNotNull($application->completed_at);

        $this->assertDatabaseCount('application_logs', 2);

        $latestLog = ApplicationLog::where('application_id', $application->id)
            ->where('action', ApplicationAction::APPROVE->value)
            ->where('notes', 'Seluruh syarat lengkap dan izin disetujui.')
            ->first();

        $this->assertNotNull($latestLog);
        $this->assertSame($actor->id, $latestLog->actor_id);
    }

    public function test_officer_can_reject_application_and_record_audit_log(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();
        $petugasUser = $this->createPetugasUser();

        $this->actingAs($petugasUser);
        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Dedi Pratama (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Dedi Pratama (Fiktif)')->firstOrFail();

        $response = $this->post("/admin/applications/{$application->id}/action", [
            'action' => 'reject',
            'notes' => 'Surat keterangan usaha tidak sesuai.',
        ]);

        $response->assertRedirect('/admin/applications');

        $application->refresh();
        $this->assertSame(ApplicationStatus::REJECTED, $application->status);
        $this->assertNotNull($application->completed_at);

        $latestLog = ApplicationLog::where('application_id', $application->id)
            ->where('action', ApplicationAction::REJECT->value)
            ->first();

        $this->assertNotNull($latestLog);
        $this->assertSame('Surat keterangan usaha tidak sesuai.', $latestLog->notes);
    }

    public function test_warga_mode_cannot_execute_officer_action(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->actingAs($this->createWargaUser());
        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Andi Wijaya (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Andi Wijaya (Fiktif)')->firstOrFail();

        $this->post("/admin/applications/{$application->id}/action", [
            'action' => 'approve',
            'notes' => 'Mencoba akses tanpa mode petugas.',
        ])->assertStatus(403);

        $application->refresh();
        $this->assertSame(ApplicationStatus::SUBMITTED, $application->status);
    }

    public function test_user_seeder_assigns_officers_to_positions_in_their_own_organizations(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            UserSeeder::class,
        ]);

        $petugas = User::where('email', 'petugas@egov.test')->firstOrFail();
        $pupr = User::where('email', 'pupr@egov.test')->firstOrFail();

        $this->assertSame('Kepala Dinas', $petugas->position->title);
        $this->assertSame(
            'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
            $petugas->position->organization->name,
        );
        $this->assertSame('Kepala Dinas', $pupr->position->title);
        $this->assertSame('Dinas Pekerjaan Umum dan Tata Ruang', $pupr->position->organization->name);
        $this->assertTrue(Hash::check('password', $petugas->password));
        $this->assertTrue(Hash::check('password', $pupr->password));
    }

    public function test_dashboard_defaults_to_active_tasks_in_the_users_opd_and_can_show_all_tasks(): void
    {
        [$dpmptspUser, $puprUser, $dpmptspTask, $puprTask] = $this->createOpdTasks();

        $response = $this->actingAs($puprUser)->get('/admin/applications');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Applications/Index')
            ->where('opd.name', 'Dinas Pekerjaan Umum dan Tata Ruang')
            ->has('applications', 1)
            ->where('applications.0.applicant_name', $puprTask->applicant_name)
        );

        $dpmptspResponse = $this->actingAs($dpmptspUser)->get('/admin/applications');
        $dpmptspResponse->assertInertia(fn (Assert $page) => $page
            ->where('opd.name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
            ->has('applications', 1)
            ->where('applications.0.applicant_name', $dpmptspTask->applicant_name)
        );

        $allTasksResponse = $this->actingAs($puprUser)->get('/admin/applications?scope=all');

        $allTasksResponse->assertInertia(fn (Assert $page) => $page
            ->has('applications', 3)
        );

        $this->assertNotSame($dpmptspUser->id, $puprUser->id);
        $this->assertNotSame($dpmptspTask->id, $puprTask->id);
    }

    public function test_pupr_officer_can_process_only_tasks_currently_assigned_to_pupr(): void
    {
        [, $puprUser, $dpmptspTask, $puprTask] = $this->createOpdTasks();

        $this->actingAs($puprUser)
            ->post("/admin/applications/{$dpmptspTask->id}/action", [
                'action' => 'approve',
                'actor_id' => $puprUser->position_id,
            ])
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::SUBMITTED, $dpmptspTask->refresh()->status);

        $this->post("/admin/applications/{$puprTask->id}/action", [
            'action' => 'approve',
            'actor_id' => $puprUser->position_id,
        ])->assertRedirect('/admin/applications');

        $this->assertSame(ApplicationStatus::APPROVED, $puprTask->refresh()->status);
        $this->assertSame($puprUser->position_id, $puprTask->logs()->latest('created_at')->firstOrFail()->actor_id);
    }

    /**
     * @return array{User, User, Application, Application}
     */
    private function createOpdTasks(): array
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            UserSeeder::class,
            LicensingSeeder::class,
        ]);

        $dpmptspUser = User::where('email', 'petugas@egov.test')->firstOrFail();
        $puprUser = User::where('email', 'pupr@egov.test')->firstOrFail();
        $service = Service::where('name', 'Izin Mendirikan Bangunan (PBG)')->firstOrFail();
        $dpmptsp = Organization::where('name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')->firstOrFail();
        $pupr = $puprUser->position->organization;
        $dpmptspStep = WorkflowStep::where('service_id', $service->id)
            ->where('organization_id', $dpmptsp->id)
            ->orderBy('step_order')
            ->firstOrFail();
        $puprStep = WorkflowStep::where('service_id', $service->id)
            ->where('organization_id', $pupr->id)
            ->firstOrFail();

        $dpmptspTask = $this->createTaskAtStep($service, $dpmptspStep, $dpmptspUser->position_id, 'Tugas DPMPTSP (Fiktif)');
        $puprTask = $this->createTaskAtStep($service, $puprStep, $puprUser->position_id, 'Tugas PUPR (Fiktif)');
        $completedPuprTask = $this->createTaskAtStep($service, $puprStep, $puprUser->position_id, 'Tugas PUPR Selesai (Fiktif)');
        $completedPuprTask->update([
            'status' => ApplicationStatus::APPROVED,
            'completed_at' => now(),
        ]);

        return [$dpmptspUser, $puprUser, $dpmptspTask, $puprTask];
    }

    private function createTaskAtStep(
        Service $service,
        WorkflowStep $step,
        string $actorId,
        string $applicantName,
    ): Application {
        $application = Application::create([
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => $applicantName,
            'status' => ApplicationStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        ApplicationLog::create([
            'application_id' => $application->id,
            'workflow_step_id' => $step->id,
            'actor_id' => $actorId,
            'action' => ApplicationAction::APPROVE,
            'notes' => 'Permohonan Diterima',
        ]);

        return $application;
    }
}
