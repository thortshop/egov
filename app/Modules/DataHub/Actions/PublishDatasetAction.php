<?php

namespace App\Modules\DataHub\Actions;

use App\Models\User;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishDatasetAction
{
    public function execute(Dataset $dataset, User $user, SimulatorClock $clock): Dataset
    {
        return DB::transaction(function () use ($clock, $dataset, $user): Dataset {
            $lockedDataset = Dataset::query()->lockForUpdate()->findOrFail($dataset->id);
            $verified = config('data_hub.statuses.verified');

            if ($lockedDataset->status !== $verified) {
                throw ValidationException::withMessages([
                    'status' => 'Dataset harus berstatus verified sebelum dipublikasikan.',
                ]);
            }

            $lockedDataset->update([
                'status' => config('data_hub.statuses.published'),
                'published_at' => $clock->now(),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'data_hub.dataset_published',
                'description' => "Walidata mempublikasikan dataset {$lockedDataset->name}",
                'old_values' => ['status' => $verified],
                'new_values' => [
                    'dataset_id' => $lockedDataset->id,
                    'status' => $lockedDataset->status,
                    'published_at' => $lockedDataset->published_at?->toIso8601String(),
                ],
            ]);

            return $lockedDataset;
        });
    }
}
