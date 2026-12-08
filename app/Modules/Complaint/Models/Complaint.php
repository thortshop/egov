<?php

namespace App\Modules\Complaint\Models;

use App\Modules\Organization\Models\Organization;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use HasUuids;

    protected $fillable = [
        'citizen_id',
        'organization_id',
        'title',
        'description',
        'category',
        'status',
        'response_notes',
        'resolved_at',
        'legal_basis',
        'source_document',
        'is_assumption',
        'assumption_note',
    ];

    /**
     * Definisi konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Warga sintetis yang mengirimkan pengaduan.
     *
     * @return BelongsTo<Citizen, $this>
     */
    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    /**
     * OPD tujuan pengaduan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
