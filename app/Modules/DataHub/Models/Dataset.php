<?php

namespace App\Modules\DataHub\Models;

use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dataset extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'description',
        'producer_name',
        'status',
        'published_at',
        'legal_basis',
        'source_document',
        'is_assumption',
        'assumption_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * OPD produsen dataset ini.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Nilai statistik tahunan pada dataset ini.
     *
     * @return HasMany<DatasetRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(DatasetRecord::class);
    }
}
