<?php

namespace App\Modules\Organization\Models;

use App\Modules\Organization\Enums\EchelonLevel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Representasi jabatan struktural eselon berdasarkan Perda Kabupaten Kuningan No. 6 Tahun 2024 Pasal 11.
 */
class Position extends Model
{
    use HasUuids;

    protected $table = 'positions';

    protected $fillable = [
        'organization_id',
        'title',
        'echelon',
        'legal_basis',
        'source_document',
        'is_assumption',
    ];

    /**
     * Definisi konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'echelon' => EchelonLevel::class,
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Relasi opsional ke OPD pemilik jabatan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
