<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Licensing\Support\WorkflowStepPresenter;

/**
 * Mengambil daftar layanan perizinan beserta syarat dokumen, workflow steps, dan keterlacakan regulasi.
 */
class ListLicensingServicesQuery
{
    public function __construct(
        private readonly WorkflowStepPresenter $stepPresenter,
    ) {}

    /**
     * Ambil seluruh layanan perizinan beserta relasi terkait.
     *
     * @return list<array{
     *     id: string,
     *     name: string,
     *     description: ?string,
     *     is_active: bool,
     *     organization_name: string,
     *     legal_basis: ?string,
     *     source_document: ?string,
     *     is_assumption: bool,
     *     requirements: list<array{
     *         id: string,
     *         name: string,
     *         is_mandatory: bool,
     *         legal_basis: ?string,
     *         is_assumption: bool
     *     }>,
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
     *     }>
     * }>
     */
    public function execute(): array
    {
        return Service::query()
            ->with([
                'organization',
                'requirements' => static fn ($query) => $query->orderBy('name'),
                'workflowSteps' => static fn ($query) => $query->orderBy('step_order'),
                'workflowSteps.organization',
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'is_active' => $service->is_active,
                'organization_name' => $service->organization->name,
                'legal_basis' => $service->legal_basis,
                'source_document' => $service->source_document,
                'is_assumption' => $service->is_assumption,
                'requirements' => $service->requirements
                    ->map(static fn (ServiceRequirement $requirement): array => [
                        'id' => $requirement->id,
                        'name' => $requirement->name,
                        'is_mandatory' => $requirement->is_mandatory,
                        'legal_basis' => $requirement->legal_basis,
                        'is_assumption' => $requirement->is_assumption,
                    ])
                    ->values()
                    ->all(),
                'workflow_steps' => $service->workflowSteps
                    ->map(fn (WorkflowStep $step): array => $this->stepPresenter->present(
                        $step,
                        $service->organization_id,
                        $service->organization->name
                    ))
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
