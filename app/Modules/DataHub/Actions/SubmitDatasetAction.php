<?php

namespace App\Modules\DataHub\Actions;

use App\Models\User;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;

class SubmitDatasetAction
{
    /**
     * @param  array{name: string, description: string}  $attributes
     */
    public function execute(User $user, array $attributes): Dataset
    {
        $organization = $user->position?->organization;
        abort_unless($organization, 403);

        return DB::transaction(function () use ($organization, $attributes, $user): Dataset {
            $dataset = Dataset::query()->create([
                ...$attributes,
                'organization_id' => $organization->id,
                'producer_name' => $organization->name,
                'status' => config('data_hub.statuses.submitted'),
                'legal_basis' => config('data_hub.legal_basis'),
                'source_document' => config('data_hub.source_document'),
                'is_assumption' => true,
                'assumption_note' => config('data_hub.technical_assumption_note').' '.config('data_hub.sla.assumption_note'),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'data_hub.dataset_submitted',
                'description' => "OPD mengajukan dataset {$dataset->name}",
                'new_values' => [
                    'dataset_id' => $dataset->id,
                    'organization_id' => $dataset->organization_id,
                    'status' => $dataset->status,
                    'legal_basis' => $dataset->legal_basis,
                    'source_document' => $dataset->source_document,
                    'is_assumption' => $dataset->is_assumption,
                    'assumption_note' => $dataset->assumption_note,
                ],
            ]);

            return $dataset;
        });
    }
}
