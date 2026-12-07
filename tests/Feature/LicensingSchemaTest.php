<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LicensingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_licensing_seeder_creates_dummy_service_requirements_and_workflow_steps(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            LicensingSeeder::class,
        ]);

        $dpmptsp = Organization::where(
            'name',
            'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu'
        )->firstOrFail();

        $service = Service::where('name', 'Izin Usaha Mikro')->first();

        $this->assertNotNull($service);
        $this->assertTrue(Str::isUuid($service->id));
        $this->assertTrue($service->organization->is($dpmptsp));
        $this->assertTrue($service->is_active);
        $this->assertTrue($service->is_assumption);

        $this->assertCount(2, $service->requirements);
        $this->assertEqualsCanonicalizing(
            ['Fotokopi KTP', 'Surat Keterangan Usaha'],
            $service->requirements->pluck('name')->all()
        );
        $this->assertTrue($service->requirements->every(fn (ServiceRequirement $req): bool => $req->is_assumption));

        $steps = $service->workflowSteps()->orderBy('step_order')->get();
        $this->assertCount(3, $steps);
        $this->assertSame(
            ['Penerimaan & Verifikasi Berkas', 'Survei Lapangan', 'Penandatanganan Izin'],
            $steps->pluck('name')->all()
        );
        $this->assertSame([24, 48, 24], $steps->pluck('sla_hours')->all());
        $this->assertTrue($steps->every(fn (WorkflowStep $step): bool => $step->is_assumption));
    }

    public function test_licensing_seeder_is_idempotent(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            LicensingSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->assertDatabaseCount('services', 3);
        $this->assertDatabaseCount('service_requirements', 7);
        $this->assertDatabaseCount('workflow_steps', 9);
    }

    public function test_application_and_application_log_relationships_work(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();
        $firstStep = $service->workflowSteps()->where('step_order', 1)->firstOrFail();
        $actor = Position::where('title', 'Kepala Dinas')->firstOrFail();

        $application = Application::create([
            'service_id' => $service->id,
            'applicant_name' => 'Siti Aminah (Fiktif)',
            'status' => ApplicationStatus::SUBMITTED,
            'submitted_at' => now(),
            'completed_at' => null,
        ]);

        $log = ApplicationLog::create([
            'application_id' => $application->id,
            'workflow_step_id' => $firstStep->id,
            'actor_id' => $actor->id,
            'action' => ApplicationAction::APPROVE,
            'notes' => 'Berkas lengkap dan sesuai persyaratan simulasi.',
        ]);

        $this->assertTrue($application->service->is($service));
        $this->assertTrue($service->applications->contains($application));
        $this->assertSame(ApplicationStatus::SUBMITTED, $application->status);

        $this->assertTrue($log->application->is($application));
        $this->assertTrue($log->workflowStep->is($firstStep));
        $this->assertTrue($log->actor->is($actor));
        $this->assertSame(ApplicationAction::APPROVE, $log->action);
        $this->assertNotNull($log->created_at);
        $this->assertTrue($application->logs->contains($log));
    }
}
