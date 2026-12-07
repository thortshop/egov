<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Licensing\Services\SlaCalculatorService;
use Illuminate\Support\Facades\Schema;

/**
 * Menghitung metrik observability perizinan untuk halaman Dashboard utama.
 */
class DashboardMetricsQuery
{
    public function __construct(
        private readonly SlaCalculatorService $slaCalculator,
        private readonly SimulatorClock $clock,
    ) {}

    /**
     * Ambil ringkasan metrik permohonan, rata-rata penyelesaian, dan distribusi per OPD.
     *
     * @return array{
     *     total_applications: int,
     *     approved_count: int,
     *     rejected_count: int,
     *     overdue_count: int,
     *     average_completion_hours: float|int,
     *     applications_per_opd: list<array{organization_name: string, count: int}>,
     *     overdue_per_opd: list<array{
     *         organization_name: string,
     *         application_count: int,
     *         overdue_count: int,
     *         overdue_rate: float
     *     }>
     * }
     */
    public function execute(): array
    {
        if (! Schema::hasTable('applications')) {
            return [
                'total_applications' => 0,
                'approved_count' => 0,
                'rejected_count' => 0,
                'overdue_count' => 0,
                'average_completion_hours' => 0,
                'applications_per_opd' => [],
                'overdue_per_opd' => [],
            ];
        }

        $referenceTime = $this->clock->now();

        $applications = Application::query()
            ->with(['service.organization', 'service.workflowSteps'])
            ->get();

        $approvedCount = 0;
        $rejectedCount = 0;
        $overdueCount = 0;
        $completionSeconds = [];
        $opdCounts = [];
        $opdOverdueCounts = [];

        foreach ($applications as $application) {
            if ($application->status === ApplicationStatus::APPROVED) {
                $approvedCount++;
            } elseif ($application->status === ApplicationStatus::REJECTED) {
                $rejectedCount++;
            }

            $sla = $this->slaCalculator->evaluate($application, $referenceTime);
            if ($sla['is_overdue']) {
                $overdueCount++;
            }

            if ($application->submitted_at !== null && $application->completed_at !== null) {
                $completionSeconds[] = max(
                    0,
                    $application->submitted_at->diffInSeconds($application->completed_at, false)
                );
            }

            $opdName = $application->service->organization->name;
            $opdCounts[$opdName] = ($opdCounts[$opdName] ?? 0) + 1;
            if ($sla['is_overdue']) {
                $opdOverdueCounts[$opdName] = ($opdOverdueCounts[$opdName] ?? 0) + 1;
            }
        }

        arsort($opdCounts);

        $applicationsPerOpd = [];
        foreach ($opdCounts as $organizationName => $count) {
            $applicationsPerOpd[] = [
                'organization_name' => $organizationName,
                'count' => $count,
            ];
        }

        $overduePerOpd = [];
        foreach ($opdCounts as $organizationName => $count) {
            $overduePerOpd[] = [
                'organization_name' => $organizationName,
                'application_count' => $count,
                'overdue_count' => $opdOverdueCounts[$organizationName] ?? 0,
                'overdue_rate' => round((($opdOverdueCounts[$organizationName] ?? 0) / $count) * 100, 1),
            ];
        }

        usort($overduePerOpd, static function (array $left, array $right): int {
            $rateComparison = $right['overdue_rate'] <=> $left['overdue_rate'];
            if ($rateComparison !== 0) {
                return $rateComparison;
            }

            $countComparison = $right['overdue_count'] <=> $left['overdue_count'];

            return $countComparison !== 0
                ? $countComparison
                : strcmp($left['organization_name'], $right['organization_name']);
        });

        $averageCompletionHours = count($completionSeconds) > 0
            ? round((array_sum($completionSeconds) / count($completionSeconds)) / 3600, 1)
            : 0;

        return [
            'total_applications' => $applications->count(),
            'approved_count' => $approvedCount,
            'rejected_count' => $rejectedCount,
            'overdue_count' => $overdueCount,
            'average_completion_hours' => $averageCompletionHours,
            'applications_per_opd' => $applicationsPerOpd,
            'overdue_per_opd' => $overduePerOpd,
        ];
    }
}
