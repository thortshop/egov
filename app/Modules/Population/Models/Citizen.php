<?php

namespace App\Modules\Population\Models;

use App\Modules\Licensing\Models\Application;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Warga sintetis untuk simulasi data kependudukan.
 */
class Citizen extends Model
{
    use HasUuids;

    protected $table = 'citizens';

    protected $fillable = [
        'nik',
        'name',
        'address',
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
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Permohonan perizinan yang diajukan warga ini.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'nik', 'nik');
    }
}
