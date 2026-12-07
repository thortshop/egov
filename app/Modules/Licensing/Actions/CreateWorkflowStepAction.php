<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateWorkflowStepAction
{
    /**
     * @param array{
     *     name: string,
     *     role_required: string,
     *     sla_hours: int,
     *     organization_id: ?string,
     *     legal_basis: string,
     *     source_document: ?string,
     *     is_assumption: bool
     * } $attributes
     */
    public function execute(Service $service, array $attributes): WorkflowStep
    {
        $workflowStep = DB::transaction(function () use ($service, $attributes): WorkflowStep {
            $lockedService = Service::query()
                ->lockForUpdate()
                ->findOrFail($service->id);
            $stepOrder = (int) $lockedService->workflowSteps()->max('step_order') + 1;

            return $lockedService->workflowSteps()->create([
                ...$attributes,
                'organization_id' => $attributes['organization_id'] ?? $lockedService->organization_id,
                'step_order' => $stepOrder,
            ]);
        });

        Log::info('Workflow step created.', [
            'workflow_step_id' => $workflowStep->id,
            'service_id' => $workflowStep->service_id,
            'step_order' => $workflowStep->step_order,
            'name' => $workflowStep->name,
        ]);

        return $workflowStep;
    }
}
