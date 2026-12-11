<?php

namespace App\Modules\Marriage\Models;

use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarriageApplication extends Model
{
    use HasUuids;

    protected $fillable = [
        'citizen_id',
        'groom_name',
        'bride_name',
        'wedding_date',
        'dowry_amount',
        'status',
        'documents_verified_at',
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
            'wedding_date' => 'date',
            'dowry_amount' => 'decimal:2',
            'documents_verified_at' => 'datetime',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Warga sintetis yang mengajukan pendaftaran.
     *
     * @return BelongsTo<Citizen, $this>
     */
    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }
}
