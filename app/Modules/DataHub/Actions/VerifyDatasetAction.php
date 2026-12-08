<?php

namespace App\Modules\DataHub\Actions;

use App\Models\User;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyDatasetAction
{
    public function execute(Dataset $dataset, User $user): Dataset
    {
        return DB::transaction(function () use ($dataset, $user): Dataset {
            $lockedDataset = Dataset::query()->lockForUpdate()->findOrFail($dataset->id);
            $submitted = config('data_hub.statuses.submitted');

            if ($lockedDataset->status !== $submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dataset berstatus submitted yang dapat diverifikasi.',
                ]);
            }

            $lockedDataset->update(['status' => config('data_hub.statuses.verified')]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'data_hub.dataset_verified',
                'description' => "Walidata memverifikasi dataset {$lockedDataset->name}",
                'old_values' => ['status' => $submitted],
                'new_values' => ['dataset_id' => $lockedDataset->id, 'status' => $lockedDataset->status],
            ]);

            return $lockedDataset;
        });
    }
}
