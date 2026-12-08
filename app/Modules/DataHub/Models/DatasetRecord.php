<?php

namespace App\Modules\DataHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatasetRecord extends Model
{
    protected $fillable = [
        'dataset_id',
        'year',
        'value',
        'unit',
        'notes',
        'due_date',
        'recorded_at',
        'overdue',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'value' => 'decimal:4',
            'due_date' => 'date',
            'recorded_at' => 'datetime',
            'overdue' => 'boolean',
        ];
    }

    /**
     * Dataset yang memuat nilai statistik ini.
     *
     * @return BelongsTo<Dataset, $this>
     */
    public function dataset(): BelongsTo
    {
        return $this->belongsTo(Dataset::class);
    }
}
