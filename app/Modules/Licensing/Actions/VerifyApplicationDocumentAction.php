<?php

namespace App\Modules\Licensing\Actions;

use App\Models\User;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Models\ApplicationDocument;
use App\Modules\Licensing\Models\ApplicationLog;
use Illuminate\Support\Facades\DB;

class VerifyApplicationDocumentAction
{
    public function execute(ApplicationDocument $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor): void {
            $document = ApplicationDocument::query()
                ->with('serviceRequirement')
                ->lockForUpdate()
                ->findOrFail($document->id);

            if ($document->is_verified) {
                return;
            }

            $document->update(['is_verified' => true]);
            $workflowStep = $document->application
                ->service
                ->workflowSteps()
                ->orderBy('step_order')
                ->firstOrFail();

            ApplicationLog::create([
                'application_id' => $document->application_id,
                'workflow_step_id' => $workflowStep->id,
                'actor_id' => $actor->position_id,
                'action' => ApplicationAction::DOCUMENT_VERIFIED,
                'notes' => "Berkas persyaratan terverifikasi: {$document->serviceRequirement->name}.",
            ]);
        });
    }
}
