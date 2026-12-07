<?php

namespace Tests\Feature;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Modules\Organization\Models\Position;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_and_home_routes_return_200_with_metrics_structure(): void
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

        // 1) Approved dalam 12 jam
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Approved (Fiktif)',
        ]);
        $approvedApp = Application::where('applicant_name', 'Pemohon Approved (Fiktif)')->firstOrFail();
        Carbon::setTestNow(Carbon::parse('2026-12-01 20:00:00'));
        $this->actingAs($petugasUser)
            ->post("/admin/applications/{$approvedApp->id}/action", [
                'action' => 'approve',
                'actor_id' => $actor->id,
            ]);

        // 2) Rejected dalam 24 jam
        Carbon::setTestNow(Carbon::parse('2026-12-02 08:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Rejected (Fiktif)',
        ]);
        $rejectedApp = Application::where('applicant_name', 'Pemohon Rejected (Fiktif)')->firstOrFail();
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00:00'));
        $this->actingAs($petugasUser)
            ->post("/admin/applications/{$rejectedApp->id}/action", [
                'action' => 'reject',
                'actor_id' => $actor->id,
            ]);

        // 3) Overdue (diajukan 2026-12-01 09:00, SLA 96 jam -> lewat saat 2026-12-07 08:00)
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Overdue (Fiktif)',
        ]);

        // 4) Aktif masih dalam SLA
        Carbon::setTestNow(Carbon::parse('2026-12-07 07:00:00'));
        $this->actingAs($wargaUser)->post('/applications', [
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => 'Pemohon Aktif (Fiktif)',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        foreach (['/dashboard', '/'] as $endpoint) {
            $response = $this->get($endpoint);

            $response->assertStatus(200);
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('metrics.total_applications', 4)
                ->where('metrics.approved_count', 1)
                ->where('metrics.rejected_count', 1)
                ->where('metrics.overdue_count', 1)
                ->where('metrics.average_completion_hours', 18)
                ->has('metrics.applications_per_opd', 1)
                ->where('metrics.applications_per_opd.0.organization_name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
                ->where('metrics.applications_per_opd.0.count', 4)
            );
        }
    }

    public function test_dashboard_handles_empty_applications_gracefully(): void
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('metrics.total_applications', 0)
            ->where('metrics.approved_count', 0)
            ->where('metrics.rejected_count', 0)
            ->where('metrics.overdue_count', 0)
            ->where('metrics.average_completion_hours', 0)
            ->has('metrics.applications_per_opd', 0)
        );
    }

    public function test_about_route_renders_about_page(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page->component('About'));
    }
}
