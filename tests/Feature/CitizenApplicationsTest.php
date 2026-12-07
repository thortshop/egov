<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Position;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CitizenApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_can_only_see_their_own_applications_with_sla_and_audit_trail(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::query()->where('name', 'Izin Usaha Mikro')->firstOrFail();
        $warga = User::factory()->create([
            'nik' => '3201010000000001',
            'position_id' => null,
        ]);
        $ownApplication = Application::factory()->create([
            'service_id' => $service->id,
            'nik' => $warga->nik,
            'applicant_name' => 'Budi Santoso (Fiktif)',
            'status' => ApplicationStatus::SUBMITTED,
            'submitted_at' => now()->subHours(2),
            'completed_at' => null,
        ]);
        Application::factory()->create([
            'service_id' => $service->id,
            'nik' => '3201010000000002',
            'applicant_name' => 'Siti Aminah (Fiktif)',
            'status' => ApplicationStatus::SUBMITTED,
            'submitted_at' => now()->subHour(),
            'completed_at' => null,
        ]);

        $step = WorkflowStep::query()->where('service_id', $service->id)->firstOrFail();
        $actor = Position::query()->where('title', 'Kepala Dinas')->firstOrFail();
        ApplicationLog::query()->create([
            'application_id' => $ownApplication->id,
            'workflow_step_id' => $step->id,
            'actor_id' => $actor->id,
            'action' => ApplicationAction::REVISION,
            'notes' => 'Berkas sedang diverifikasi (simulasi).',
        ]);

        $this->actingAs($warga)
            ->get('/my-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Applications/Index')
                ->has('applications', 1)
                ->where('applications.0.id', $ownApplication->id)
                ->where('applications.0.service_name', $service->name)
                ->where('applications.0.total_sla_hours', 96)
                ->where('applications.0.logs.0.actor_title', $actor->title)
                ->where('applications.0.logs.0.action', ApplicationAction::REVISION->value)
                ->where('applications.0.logs.0.notes', 'Berkas sedang diverifikasi (simulasi).')
            );
    }

    public function test_warga_without_a_nik_does_not_receive_applications_with_null_nik(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::query()->where('name', 'Izin Usaha Mikro')->firstOrFail();
        Application::factory()->create([
            'service_id' => $service->id,
            'nik' => null,
            'status' => ApplicationStatus::SUBMITTED,
            'completed_at' => null,
        ]);

        $this->actingAs($this->createWargaUser())
            ->get('/my-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Applications/Index')
                ->has('applications', 0)
            );
    }

    public function test_guest_must_log_in_to_view_their_applications(): void
    {
        $this->get('/my-applications')->assertRedirect('/login');
    }
}
