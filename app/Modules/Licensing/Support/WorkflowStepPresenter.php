<?php

namespace App\Modules\Licensing\Support;

use App\Modules\Licensing\Models\WorkflowStep;

/**
 * Memetakan entitas WorkflowStep menjadi array tampilan beserta indikator lintas-OPD.
 */
class WorkflowStepPresenter
{
    /**
     * Format satu langkah workflow dengan nama OPD penanggung jawab dan flag lintas-OPD.
     *
     * @return array{
     *     id: string,
     *     step_order: int,
     *     name: string,
     *     role_required: string,
     *     sla_hours: int,
     *     organization_name: string,
     *     is_cross_opd: bool,
     *     legal_basis: ?string,
     *     is_assumption: bool
     * }
     */
    public function present(
        WorkflowStep $step,
        string $serviceOrganizationId,
        string $serviceOrganizationName,
    ): array {
        $stepOrgId = $step->organization_id ?? $serviceOrganizationId;
        $stepOrgName = $step->organization?->name ?? $serviceOrganizationName;

        return [
            'id' => $step->id,
            'step_order' => $step->step_order,
            'name' => $step->name,
            'role_required' => $step->role_required,
            'sla_hours' => $step->sla_hours,
            'organization_name' => $stepOrgName,
            'is_cross_opd' => $stepOrgId !== $serviceOrganizationId,
            'legal_basis' => $step->legal_basis,
            'is_assumption' => $step->is_assumption,
        ];
    }
}
