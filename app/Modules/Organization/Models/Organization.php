<?php

namespace App\Modules\Organization\Models;

use App\Modules\Organization\Enums\EselonType;
use App\Modules\Organization\Enums\OrganizationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Representasi entitas Organisasi Perangkat Daerah (OPD) Kabupaten Kuningan.
 */
class Organization extends Model
{
    use HasUuids;

    protected $table = 'organizations';

    protected $fillable = [
        'name',
        'type',
        'eselon_type',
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
            'type' => OrganizationType::class,
            'eselon_type' => EselonType::class,
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Relasi ke daftar jabatan struktural pada OPD ini.
     *
     * @return HasMany<Position, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'organization_id');
    }
}
