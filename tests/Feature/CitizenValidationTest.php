<?php

namespace Tests\Feature;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Modules\Population\Models\Citizen;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CitizenValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_seeder_populates_3_fictional_citizens_and_is_idempotent(): void
    {
        $this->seed([CitizenSeeder::class, CitizenSeeder::class]);

        $this->assertDatabaseCount('citizens', 3);

        $budi = Citizen::where('nik', '3201010000000001')->first();
        $this->assertNotNull($budi);
        $this->assertTrue(Str::isUuid($budi->id));
        $this->assertSame('Budi Santoso (Fiktif)', $budi->name);
        $this->assertTrue($budi->is_assumption);
    }

    public function test_licensing_seeder_includes_perekaman_ktp_el_under_disdukcapil(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->assertDatabaseCount('services', 3);
        $this->assertDatabaseCount('service_requirements', 7);
        $this->assertDatabaseCount('workflow_steps', 9);

        $service = Service::where('name', 'Perekaman KTP-el')
            ->with(['organization', 'requirements', 'workflowSteps'])
            ->first();

        $this->assertNotNull($service);
        $this->assertSame('Dinas Kependudukan dan Pencatatan Sipil', $service->organization->name);
        $this->assertTrue($service->is_assumption);
        $this->assertCount(2, $service->requirements);
        $this->assertCount(1, $service->workflowSteps);
        $this->assertSame(24, $service->workflowSteps->first()->sla_hours);
    }

    public function test_application_submission_fails_when_nik_is_not_registered_in_citizens(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Perekaman KTP-el')->firstOrFail();
        $this->actingAs($this->createWargaUser());

        $webResponse = $this->from('/applications/create')->post('/applications', [
            'service_id' => $service->id,
            'nik' => '9999999999999999',
            'applicant_name' => 'Warga Tidak Terdaftar (Fiktif)',
        ]);

        $webResponse->assertRedirect('/applications/create');
        $webResponse->assertSessionHasErrors([
            'nik' => 'NIK tidak terdaftar di Disdukcapil',
        ]);

        $apiResponse = $this->postJson('/applications', [
            'service_id' => $service->id,
            'nik' => '9999999999999999',
            'applicant_name' => 'Warga Tidak Terdaftar (Fiktif)',
        ]);

        $apiResponse->assertStatus(422);
        $apiResponse->assertJsonValidationErrors(['nik']);

        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_logs', 0);
    }

    public function test_application_submission_succeeds_with_valid_nik_and_appears_on_officer_dashboard(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Perekaman KTP-el')->firstOrFail();
        $this->actingAs($this->createWargaUser());

        $response = $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Budi Santoso (Fiktif)',
        ]);

        $response->assertRedirect('/applications/create');
        $response->assertSessionHas('success');

        $application = Application::where('nik', '3201010000000001')->first();
        $this->assertNotNull($application);
        $this->assertSame('Budi Santoso (Fiktif)', $application->citizen->name);

        $dashboard = $this->actingAs($this->createPetugasUser())
            ->get('/admin/applications');

        $dashboard->assertStatus(200);
        $dashboard->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Applications/Index')
            ->has('applications', 0)
        );

        $allTasks = $this->get('/admin/applications?scope=all');
        $allTasks->assertInertia(fn (Assert $page) => $page
            ->has('applications', 1)
            ->where('applications.0.nik', '3201010000000001')
            ->where('applications.0.applicant_name', 'Budi Santoso (Fiktif)')
        );
    }
}
