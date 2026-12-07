<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SimulationReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_petugas_can_view_report_with_metrics_and_overdue_rates_per_opd(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $dpmptspService = Service::query()->where('name', 'Izin Usaha Mikro')->firstOrFail();
        $disdukcapilService = Service::query()->where('name', 'Perekaman KTP-el')->firstOrFail();

        foreach (range(1, 2) as $number) {
            $this->createReportApplication(
                $dpmptspService,
                "Pemohon Terlambat DPMPTSP {$number} (Fiktif)",
                Carbon::parse('2026-12-03 07:00:00'),
            );
        }

        $this->createReportApplication(
            $dpmptspService,
            'Pemohon DPMPTSP Dalam SLA (Fiktif)',
            Carbon::parse('2026-12-03 09:00:00'),
        );
        $this->createReportApplication(
            $dpmptspService,
            'Pemohon Disetujui (Fiktif)',
            Carbon::parse('2026-12-06 08:00:00'),
            ApplicationStatus::APPROVED,
            Carbon::parse('2026-12-06 20:00:00'),
        );
        $this->createReportApplication(
            $disdukcapilService,
            'Pemohon Terlambat Disdukcapil (Fiktif)',
            Carbon::parse('2026-12-06 07:00:00'),
        );
        $this->createReportApplication(
            $disdukcapilService,
            'Pemohon Terlambat Disdukcapil Kedua (Fiktif)',
            Carbon::parse('2026-12-06 07:00:00'),
        );
        $this->createReportApplication(
            $disdukcapilService,
            'Pemohon Ditolak (Fiktif)',
            Carbon::parse('2026-12-05 08:00:00'),
            ApplicationStatus::REJECTED,
            Carbon::parse('2026-12-06 08:00:00'),
        );

        $this->actingAs($this->createPetugasUser())
            ->get('/reports/simulation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Simulation')
                ->where('metrics.total_applications', 7)
                ->where('metrics.approved_count', 1)
                ->where('metrics.rejected_count', 1)
                ->where('metrics.overdue_count', 4)
                ->where('metrics.average_completion_hours', 18)
                ->where('metrics.applications_per_opd.0.organization_name', $dpmptspService->organization->name)
                ->where('metrics.applications_per_opd.0.count', 4)
                ->has('metrics.overdue_per_opd', 2)
                ->where('metrics.overdue_per_opd.0.organization_name', $disdukcapilService->organization->name)
                ->where('metrics.overdue_per_opd.0.application_count', 3)
                ->where('metrics.overdue_per_opd.0.overdue_count', 2)
                ->where('metrics.overdue_per_opd.0.overdue_rate', 66.7)
                ->where('metrics.overdue_per_opd.1.organization_name', $dpmptspService->organization->name)
                ->where('metrics.overdue_per_opd.1.application_count', 4)
                ->where('metrics.overdue_per_opd.1.overdue_count', 2)
                ->where('metrics.overdue_per_opd.1.overdue_rate', 50)
            );
    }

    public function test_report_handles_empty_simulation_data(): void
    {
        $this->seed(PositionSeeder::class);

        $this->actingAs($this->createPetugasUser())
            ->get('/reports/simulation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Simulation')
                ->where('metrics.total_applications', 0)
                ->where('metrics.overdue_count', 0)
                ->has('metrics.overdue_per_opd', 0)
            );
    }

    public function test_only_petugas_can_view_the_simulation_report(): void
    {
        $this->actingAs($this->createWargaUser())
            ->get('/reports/simulation')
            ->assertForbidden();
    }

    private function createReportApplication(
        Service $service,
        string $applicantName,
        Carbon $submittedAt,
        ApplicationStatus $status = ApplicationStatus::SUBMITTED,
        ?Carbon $completedAt = null,
    ): void {
        Application::query()->create([
            'service_id' => $service->id,
            'nik' => '3201010000000001',
            'applicant_name' => $applicantName,
            'status' => $status,
            'submitted_at' => $submittedAt,
            'completed_at' => $completedAt,
        ]);
    }
}
