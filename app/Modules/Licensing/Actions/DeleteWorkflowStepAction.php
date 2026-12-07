<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\WorkflowStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeleteWorkflowStepAction
{
    public function execute(WorkflowStep $workflowStep): bool
    {
        $event = [
            'workflow_step_id' => $workflowStep->id,
            'service_id' => $workflowStep->service_id,
            'step_order' => $workflowStep->step_order,
            'name' => $workflowStep->name,
        ];

        $deleted = DB::transaction(function () use ($workflowStep): bool {
            $service = $workflowStep->service()
                ->lockForUpdate()
                ->firstOrFail();

            if ($workflowStep->logs()->exists() || $service->workflowSteps()->count() <= 1) {
                return false;
            }

            $workflowStep->delete();

            return true;
        });

        if ($deleted) {
            Log::info('Workflow step deleted.', $event);
        }

        return $deleted;
    }
}
