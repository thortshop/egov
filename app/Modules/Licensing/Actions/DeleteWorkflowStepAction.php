<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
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

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'workflow_step.deleted',
                'description' => "Menghapus langkah {$workflowStep->name} dari layanan {$service->name}",
                'old_values' => [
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
                'new_values' => null,
            ]);

            return true;
        });

        if ($deleted) {
            Log::info('Workflow step deleted.', $event);
        }

        return $deleted;
    }
}
