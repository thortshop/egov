<?php

namespace App\Modules\DataHub\Actions;

use App\Models\User;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\DataHub\Models\DatasetRecord;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AddDatasetRecordAction
{
    /**
     * @param  array{year: int, value: int|float, unit: string, notes?: string|null}  $attributes
     */
    public function execute(Dataset $dataset, User $user, array $attributes, SimulatorClock $clock): DatasetRecord
    {
        $year = (int) $attributes['year'];
        $deadlineMonth = (int) config('data_hub.sla.deadline_month');
        $dueDate = Carbon::createFromDate($year, $deadlineMonth, 1)->endOfMonth()->startOfDay();
        $recordedAt = $clock->now();

        return DB::transaction(function () use ($attributes, $dataset, $dueDate, $recordedAt, $user): DatasetRecord {
            $record = $dataset->records()->create([
                ...$attributes,
                'due_date' => $dueDate->toDateString(),
                'recorded_at' => $recordedAt,
                'overdue' => $recordedAt->toDateString() > $dueDate->toDateString(),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'data_hub.record_added',
                'description' => "OPD menambahkan data tahun {$record->year} pada dataset {$dataset->name}",
                'new_values' => [
                    'dataset_id' => $dataset->id,
                    'record_id' => $record->id,
                    'year' => $record->year,
                    'value' => $record->value,
                    'unit' => $record->unit,
                    'due_date' => $record->due_date->toDateString(),
                    'recorded_at' => $record->recorded_at->toIso8601String(),
                    'overdue' => $record->overdue,
                ],
            ]);

            return $record;
        });
    }
}
