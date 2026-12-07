<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Licensing\Services\SlaCalculatorService;
use App\Modules\Licensing\Support\WorkflowStepPresenter;

class ListCitizenApplicationsQuery
{
    public function __construct(
        private readonly SlaCalculatorService $slaCalculator,
        private readonly SimulatorClock $clock,
        private readonly WorkflowStepPresenter $stepPresenter,
    ) {}

    /**
     * @return list<array{
     *     id: string,
     *     service_name: string,
     *     organization_name: string,
     *     status: string,
     *     raw_status: string,
     *     is_overdue: bool,
     *     sla_label: string,
     *     deadline_at: string,
     *     total_sla_hours: int,
     *     submitted_at: ?string,
     *     completed_at: ?string,
     *     logs: list<array{
     *         id: string,
     *         step_name: string,
     *         organization_name: string,
     *         actor_title: string,
     *         actor_echelon: string,
     *         action: string,
     *         notes: ?string,
     *         created_at: ?string
     *     }>
     * }>
     */
    public function applications(?string $nik): array
    {
        if ($nik === null || $nik === '') {
            return [];
        }

        $referenceTime = $this->clock->now();

        return Application::query()
            ->where('nik', $nik)
            ->with([
                'service.organization',
                'service.workflowSteps',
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
                    'service_name' => $application->service->name,
                    'organization_name' => $serviceOrganizationName,
                    'status' => $sla['effective_status'],
                    'raw_status' => $application->status->value,
                    'is_overdue' => $sla['is_overdue'],
                    'sla_label' => $sla['sla_label'],
                    'deadline_at' => $sla['deadline_at'],
                    'total_sla_hours' => $sla['total_sla_hours'],
                    'submitted_at' => $application->submitted_at?->format('Y-m-d H:i'),
                    'completed_at' => $application->completed_at?->format('Y-m-d H:i'),
                    'logs' => $application->logs
                        ->map(function (ApplicationLog $log) use ($serviceOrganizationId, $serviceOrganizationName): array {
                            $step = $this->stepPresenter->present(
                                $log->workflowStep,
                                $serviceOrganizationId,
                                $serviceOrganizationName,
                            );

                            return [
                                'id' => $log->id,
                                'step_name' => $step['name'],
                                'organization_name' => $step['organization_name'],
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
            ->values()
            ->all();
    }
}
