<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\WorkflowStep;
use Illuminate\Support\Facades\Log;

class UpdateWorkflowStepSlaAction
{
    public function execute(WorkflowStep $workflowStep, int $slaHours): WorkflowStep
    {
        $previousSlaHours = $workflowStep->sla_hours;
        $workflowStep->update(['sla_hours' => $slaHours]);

        Log::info('Workflow step SLA updated.', [
            'workflow_step_id' => $workflowStep->id,
            'service_id' => $workflowStep->service_id,
            'previous_sla_hours' => $previousSlaHours,
            'sla_hours' => $slaHours,
        ]);

        return $workflowStep->refresh();
    }
}
