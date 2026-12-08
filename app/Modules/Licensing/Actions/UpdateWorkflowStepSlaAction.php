<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateWorkflowStepSlaAction
{
    public function execute(WorkflowStep $workflowStep, int $slaHours): WorkflowStep
    {
        $previousSlaHours = DB::transaction(function () use ($workflowStep, $slaHours): int {
            $lockedStep = WorkflowStep::query()
                ->lockForUpdate()
                ->findOrFail($workflowStep->id);
            $previousSlaHours = $lockedStep->sla_hours;
            $lockedStep->update(['sla_hours' => $slaHours]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'workflow_step.sla_updated',
                'description' => "Mengubah SLA {$lockedStep->name} dari {$previousSlaHours} jam menjadi {$slaHours} jam",
                'old_values' => ['sla_hours' => $previousSlaHours],
                'new_values' => ['sla_hours' => $slaHours],
            ]);

            return $previousSlaHours;
        });

        Log::info('Workflow step SLA updated.', [
            'workflow_step_id' => $workflowStep->id,
            'service_id' => $workflowStep->service_id,
            'previous_sla_hours' => $previousSlaHours,
            'sla_hours' => $slaHours,
        ]);

        return $workflowStep->refresh();
    }
}
