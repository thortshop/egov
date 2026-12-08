<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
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

            $workflowStep = $lockedService->workflowSteps()->create([
                ...$attributes,
                'organization_id' => $attributes['organization_id'] ?? $lockedService->organization_id,
                'step_order' => $stepOrder,
            ]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'workflow_step.created',
                'description' => "Menambahkan langkah {$workflowStep->name} pada layanan {$lockedService->name}",
                'old_values' => null,
                'new_values' => [
                    'service_id' => $workflowStep->service_id,
                    'name' => $workflowStep->name,
                    'role_required' => $workflowStep->role_required,
                    'sla_hours' => $workflowStep->sla_hours,
                    'organization_id' => $workflowStep->organization_id,
                    'step_order' => $workflowStep->step_order,
                    'legal_basis' => $workflowStep->legal_basis,
                    'source_document' => $workflowStep->source_document,
                    'is_assumption' => $workflowStep->is_assumption,
                ],
            ]);

            return $workflowStep;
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
