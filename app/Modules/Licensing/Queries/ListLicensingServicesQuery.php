<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\ServiceRequirement;
use App\Modules\Licensing\Models\WorkflowStep;

/**
 * Mengambil daftar layanan perizinan beserta syarat dokumen, workflow steps, dan keterlacakan regulasi.
 */
class ListLicensingServicesQuery
{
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
            ])
            ->orderBy('name')
            ->get()
            ->map(static fn (Service $service): array => [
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
                    ->map(static fn (WorkflowStep $step): array => [
                        'id' => $step->id,
                        'step_order' => $step->step_order,
                        'name' => $step->name,
                        'role_required' => $step->role_required,
                        'sla_hours' => $step->sla_hours,
                        'legal_basis' => $step->legal_basis,
                        'is_assumption' => $step->is_assumption,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
