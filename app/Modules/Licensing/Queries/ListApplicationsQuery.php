<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationDocument;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Licensing\Services\SlaCalculatorService;
use App\Modules\Licensing\Support\WorkflowStepPresenter;
use App\Modules\Organization\Models\Position;
use Illuminate\Support\Facades\Storage;

/**
 * Mengambil daftar permohonan masuk beserta evaluasi SLA, pengurutan urgensi,
 * riwayat audit trail, dan opsi jabatan petugas.
 */
class ListApplicationsQuery
{
    public function __construct(
        private readonly SlaCalculatorService $slaCalculator,
        private readonly SimulatorClock $clock,
        private readonly WorkflowStepPresenter $stepPresenter,
    ) {}

    /**
     * Ambil daftar permohonan untuk tampilan Mode Petugas, diurutkan dari yang paling mendesak/terlambat.
     *
     * @return list<array{
     *     id: string,
     *     applicant_name: string,
     *     nik: ?string,
     *     status: string,
     *     raw_status: string,
     *     is_overdue: bool,
     *     sla_label: string,
     *     deadline_at: string,
     *     total_sla_hours: int,
     *     remaining_seconds: ?int,
     *     service_name: string,
     *     organization_name: string,
     *     submitted_at: ?string,
     *     completed_at: ?string,
     *     workflow_steps: list<array{
     *         id: string,
     *         step_order: int,
     *         name: string,
     *         role_required: string,
     *         sla_hours: int,
     *         organization_name: string,
     *         is_cross_opd: bool,
     *         legal_basis: ?string,
     *         is_assumption: bool
     *     }>,
     *     logs: list<array{
     *         id: string,
     *         step_name: string,
     *         organization_name: string,
     *         is_cross_opd: bool,
     *         actor_title: string,
     *         actor_echelon: string,
     *         action: string,
     *         notes: ?string,
     *         created_at: ?string
     *     }>
     * }>
     */
    public function applications(): array
    {
        $referenceTime = $this->clock->now();

        return Application::query()
            ->with([
                'service.organization',
                'service.workflowSteps' => static fn ($query) => $query->orderBy('step_order'),
                'service.workflowSteps.organization',
                'documents.serviceRequirement',
                'logs' => static fn ($query) => $query->orderBy('created_at'),
                'logs.workflowStep.organization',
                'logs.actor',
            ])
            ->latest('created_at')
            ->get()
            ->map(function (Application $application) use ($referenceTime): array {
                $sla = $this->slaCalculator->evaluate($application, $referenceTime);
                $serviceOrganizationId = $application->service->organization_id;
                $serviceOrganizationName = $application->service->organization->name;

                return [
                    'id' => $application->id,
                    'applicant_name' => $application->applicant_name,
                    'nik' => $application->nik,
                    'status' => $sla['effective_status'],
                    'raw_status' => $application->status->value,
                    'is_overdue' => $sla['is_overdue'],
                    'sla_label' => $sla['sla_label'],
                    'deadline_at' => $sla['deadline_at'],
                    'total_sla_hours' => $sla['total_sla_hours'],
                    'remaining_seconds' => $sla['remaining_seconds'],
                    'service_name' => $application->service->name,
                    'organization_name' => $serviceOrganizationName,
                    'submitted_at' => $application->submitted_at?->format('Y-m-d H:i'),
                    'completed_at' => $application->completed_at?->format('Y-m-d H:i'),
                    'documents' => $application->documents
                        ->map(static fn (ApplicationDocument $document): array => [
                            'id' => $document->id,
                            'requirement_name' => $document->serviceRequirement->name,
                            'file_url' => Storage::disk('public')->url($document->file_path),
                            'is_image' => in_array(
                                strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION)),
                                ['jpg', 'jpeg', 'png'],
                                true,
                            ),
                            'is_verified' => $document->is_verified,
                        ])
                        ->values()
                        ->all(),
                    'workflow_steps' => $application->service->workflowSteps
                        ->sortBy('step_order')
                        ->map(fn (WorkflowStep $step): array => $this->stepPresenter->present(
                            $step,
                            $serviceOrganizationId,
                            $serviceOrganizationName
                        ))
                        ->values()
                        ->all(),
                    'logs' => $application->logs
                        ->map(function (ApplicationLog $log) use ($serviceOrganizationId, $serviceOrganizationName): array {
                            $stepMeta = $this->stepPresenter->present(
                                $log->workflowStep,
                                $serviceOrganizationId,
                                $serviceOrganizationName
                            );

                            return [
                                'id' => $log->id,
                                'step_name' => $stepMeta['name'],
                                'organization_name' => $stepMeta['organization_name'],
                                'is_cross_opd' => $stepMeta['is_cross_opd'],
                                'actor_title' => $log->actor->title,
                                'actor_echelon' => $log->actor->echelon->value,
                                'action' => $log->action->value,
                                'notes' => $log->notes,
                                'created_at' => $log->created_at?->format('Y-m-d H:i'),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->sort(static function (array $a, array $b): int {
                $aCompleted = $a['remaining_seconds'] === null;
                $bCompleted = $b['remaining_seconds'] === null;

                if ($aCompleted !== $bCompleted) {
                    return $aCompleted ? 1 : -1;
                }

                if ($aCompleted) {
                    return strcmp((string) $b['submitted_at'], (string) $a['submitted_at']);
                }

                return $a['remaining_seconds'] <=> $b['remaining_seconds'];
            })
            ->values()
            ->all();
    }

    /**
     * Ambil daftar jabatan struktural sebagai pilihan aktor petugas.
     *
     * @return list<array{id: string, title: string, echelon: string}>
     */
    public function positions(): array
    {
        return Position::query()
            ->orderBy('echelon')
            ->orderBy('title')
            ->get()
            ->map(static fn (Position $position): array => [
                'id' => $position->id,
                'title' => $position->title,
                'echelon' => $position->echelon->value,
            ])
            ->values()
            ->all();
    }
}
