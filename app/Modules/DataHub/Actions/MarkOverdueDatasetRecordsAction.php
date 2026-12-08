<?php

namespace App\Modules\DataHub\Actions;

use App\Modules\DataHub\Models\DatasetRecord;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MarkOverdueDatasetRecordsAction
{
    public function execute(SimulatorClock $clock): int
    {
        return DB::transaction(function () use ($clock): int {
            $records = DatasetRecord::query()
                ->with('dataset:id,name')
                ->where('overdue', false)
                ->whereDate('due_date', '<', $clock->now()->toDateString())
                ->lockForUpdate()
                ->get();

            foreach ($records as $record) {
                $record->update(['overdue' => true]);

                SystemAuditLog::query()->create([
                    'user_id' => Auth::id(),
                    'action' => 'data_hub.record_overdue',
                    'description' => "Data tahun {$record->year} pada dataset {$record->dataset->name} melewati SLA",
                    'old_values' => ['overdue' => false],
                    'new_values' => [
                        'dataset_id' => $record->dataset_id,
                        'record_id' => $record->id,
                        'due_date' => $record->due_date->toDateString(),
                        'overdue' => true,
                        'simulation_date' => $clock->now()->toDateString(),
                    ],
                ]);
            }

            return $records->count();
        });
    }
}
