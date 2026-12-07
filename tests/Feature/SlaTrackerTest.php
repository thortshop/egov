<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Services\SlaCalculatorService;
use App\Modules\Organization\Models\Position;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SlaTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sla_calculator_detects_remaining_and_overdue_time(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00'));
        $this->actingAs($this->createWargaUser());

        $service = Service::where('name', 'Izin Usaha Mikro')->with('workflowSteps')->firstOrFail();

        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Uji SLA (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Pemohon Uji SLA (Fiktif)')->firstOrFail();
        $calculator = app(SlaCalculatorService::class);

        $beforeDeadline = $calculator->evaluate($application, Carbon::parse('2026-12-04 20:00:00'));
        $this->assertSame(96, $beforeDeadline['total_sla_hours']);
        $this->assertFalse($beforeDeadline['is_overdue']);
        $this->assertSame('submitted', $beforeDeadline['effective_status']);
        $this->assertSame('Sisa Waktu: 12 Jam', $beforeDeadline['sla_label']);

        $afterDeadline = $calculator->evaluate($application, Carbon::parse('2026-12-07 08:00:00'));
        $this->assertTrue($afterDeadline['is_overdue']);
        $this->assertSame('overdue', $afterDeadline['effective_status']);
        $this->assertSame('Terlambat: 2 Hari', $afterDeadline['sla_label']);
    }

    public function test_completed_application_does_not_become_overdue(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00'));

        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();
        $actor = Position::where('title', 'Kepala Dinas')->firstOrFail();
        $wargaUser = $this->createWargaUser();
        $petugasUser = $this->createPetugasUser();

        $this->actingAs($wargaUser);
        $this->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Selesai (Fiktif)',
        ]);

        $application = Application::where('applicant_name', 'Pemohon Selesai (Fiktif)')->firstOrFail();

        $this->actingAs($petugasUser)
            ->post("/admin/applications/{$application->id}/action", [
                'action' => ApplicationAction::APPROVE->value,
                'actor_id' => $actor->id,
                'notes' => 'Disetujui tepat waktu.',
            ]);

        $application->refresh();
        $calculator = app(SlaCalculatorService::class);

        $result = $calculator->evaluate($application, Carbon::parse('2026-12-20 08:00:00'));

        $this->assertFalse($result['is_overdue']);
        $this->assertSame('approved', $result['effective_status']);
        $this->assertSame('Selesai', $result['sla_label']);
    }

    public function test_admin_applications_sorts_most_overdue_and_urgent_first_under_time_travel(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $service = Service::where('name', 'Izin Usaha Mikro')->firstOrFail();
        $actor = Position::where('title', 'Kepala Dinas')->firstOrFail();
        $wargaUser = $this->createWargaUser();
        $petugasUser = $this->createPetugasUser();

        // 1) Sudah disetujui (selesai)
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'A - Sudah Selesai (Fiktif)',
        ]);
        $approvedApp = Application::where('applicant_name', 'A - Sudah Selesai (Fiktif)')->firstOrFail();
        $this->actingAs($petugasUser)
            ->post("/admin/applications/{$approvedApp->id}/action", [
                'action' => 'approve',
                'actor_id' => $actor->id,
            ]);

        // 2) Baru diajukan 1 hari sebelum time-travel selesai (masih dalam SLA)
        Carbon::setTestNow(Carbon::parse('2026-12-05 08:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'B - Mendesak Dalam SLA (Fiktif)',
        ]);

        // 3) Diajukan paling lama, akan overdue saat time-travel
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'C - Paling Terlambat (Fiktif)',
        ]);

        // Set jam sekarang ke 2026-12-05 08:00 lalu maju 2 hari -> 2026-12-07 08:00 (C terlambat ~47 jam, B sisa 48 jam)
        Carbon::setTestNow(Carbon::parse('2026-12-05 08:00:00'));

        $response = $this->actingAs($petugasUser)
            ->post('/simulator/time-travel', ['days' => 2]);
        $response->assertRedirect();

        $dashboard = $this->get('/admin/applications?scope=all');

        $dashboard->assertStatus(200);
        $dashboard->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Applications/Index')
            ->has('applications', 3)
            ->where('applications.0.applicant_name', 'C - Paling Terlambat (Fiktif)')
            ->where('applications.0.status', 'overdue')
            ->where('applications.0.is_overdue', true)
            ->where('applications.1.applicant_name', 'B - Mendesak Dalam SLA (Fiktif)')
            ->where('applications.1.is_overdue', false)
            ->where('applications.2.applicant_name', 'A - Sudah Selesai (Fiktif)')
            ->where('applications.2.status', 'approved')
        );
    }
}
