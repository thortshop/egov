<?php

namespace App\Modules\Licensing\Services;

use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use Illuminate\Support\Carbon;

/**
 * Menghitung batas waktu SLA dan status keterlambatan (overdue) permohonan perizinan.
 */
class SlaCalculatorService
{
    /**
     * Evaluasi status SLA suatu permohonan terhadap waktu referensi simulasi.
     *
     * @return array{
     *     total_sla_hours: int,
     *     deadline_at: string,
     *     is_overdue: bool,
     *     effective_status: string,
     *     remaining_seconds: ?int,
     *     sla_label: string
     * }
     */
    public function evaluate(Application $application, Carbon $referenceTime): array
    {
        $application->loadMissing('service.workflowSteps');

        $totalSlaHours = (int) $application->service->workflowSteps->sum('sla_hours');
        $startAt = ($application->submitted_at ?? $application->created_at ?? $referenceTime)->copy();
        $deadlineAt = $startAt->copy()->addHours($totalSlaHours);

        $isCompleted = $application->completed_at !== null
            || in_array($application->status, [ApplicationStatus::APPROVED, ApplicationStatus::REJECTED], true);

        if ($isCompleted) {
            return [
                'total_sla_hours' => $totalSlaHours,
                'deadline_at' => $deadlineAt->format('Y-m-d H:i'),
                'is_overdue' => false,
                'effective_status' => $application->status->value,
                'remaining_seconds' => null,
                'sla_label' => 'Selesai',
            ];
        }

        $remainingSeconds = (int) $referenceTime->diffInSeconds($deadlineAt, false);
        $isOverdue = $referenceTime->gt($deadlineAt);

        return [
            'total_sla_hours' => $totalSlaHours,
            'deadline_at' => $deadlineAt->format('Y-m-d H:i'),
            'is_overdue' => $isOverdue,
            'effective_status' => $isOverdue ? 'overdue' : $application->status->value,
            'remaining_seconds' => $remainingSeconds,
            'sla_label' => $this->formatDurationLabel($remainingSeconds, $isOverdue),
        ];
    }

    /**
     * Bentuk label durasi sisa waktu atau keterlambatan yang mudah dibaca.
     */
    private function formatDurationLabel(int $remainingSeconds, bool $isOverdue): string
    {
        $prefix = $isOverdue ? 'Terlambat: ' : 'Sisa Waktu: ';
        $absSeconds = abs($remainingSeconds);
        $totalHours = (int) floor($absSeconds / 3600);

        if ($totalHours >= 24) {
            $days = intdiv($totalHours, 24);
            $hours = $totalHours % 24;

            return $hours === 0
                ? "{$prefix}{$days} Hari"
                : "{$prefix}{$days} Hari {$hours} Jam";
        }

        if ($totalHours >= 1) {
            return "{$prefix}{$totalHours} Jam";
        }

        $minutes = max(1, (int) floor($absSeconds / 60));

        return "{$prefix}{$minutes} Menit";
    }
}
