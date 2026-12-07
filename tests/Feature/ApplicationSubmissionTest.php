<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_applications_create_page_renders_active_services_via_inertia(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $response = $this->actingAs($this->createWargaUser())
            ->get('/applications/create');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Applications/Create')
            ->has('services', 3)
            ->where('services.0.name', 'Izin Mendirikan Bangunan (PBG)')
            ->where('services.1.name', 'Izin Usaha Mikro')
            ->where('services.2.name', 'Perekaman KTP-el')
        );
    }

    public function test_post_applications_creates_submitted_application_and_initial_log(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->actingAs($this->createWargaUser());
        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();

        $response = $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Budi Santoso (Fiktif)',
        ]);

        $response->assertRedirect('/applications/create');
        $response->assertSessionHas('success');

        $application = Application::where('applicant_name', 'Budi Santoso (Fiktif)')->first();

        $this->assertNotNull($application);
        $this->assertSame($service->id, $application->service_id);
        $this->assertSame(ApplicationStatus::SUBMITTED, $application->status);
        $this->assertNotNull($application->submitted_at);

        $this->assertDatabaseCount('application_logs', 1);

        $log = ApplicationLog::where('application_id', $application->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('Permohonan Diterima', $log->notes);
    }

    public function test_post_applications_validates_required_fields(): void
    {
        $response = $this->actingAs($this->createWargaUser())
            ->post('/applications', [
                'service_id' => '',
                'nik' => '',
                'applicant_name' => '',
            ]);

        $response->assertSessionHasErrors(['service_id', 'nik', 'applicant_name']);
        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_logs', 0);
    }
}
