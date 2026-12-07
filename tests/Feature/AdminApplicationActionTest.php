<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Organization\Models\Position;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminApplicationActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_switcher_updates_simulator_role_in_session(): void
    {
        $response = $this->post('/simulator/role', [
            'role' => 'petugas',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('simulator_role', 'petugas');
    }

    public function test_admin_applications_index_requires_petugas_mode(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->get('/admin/applications')->assertStatus(403);

        $response = $this->withSession(['simulator_role' => 'petugas'])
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

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Rina Kartika (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Rina Kartika (Fiktif)')->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->post("/admin/applications/{$application->id}/action", [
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

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Dedi Pratama (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Dedi Pratama (Fiktif)')->firstOrFail();

        $response = $this->withSession(['simulator_role' => 'petugas'])
            ->post("/admin/applications/{$application->id}/action", [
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
}
