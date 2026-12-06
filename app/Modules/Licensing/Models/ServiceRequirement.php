<?php

namespace App\Modules\Licensing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Syarat dokumen yang diperlukan pada suatu layanan perizinan.
 */
class ServiceRequirement extends Model
{
    use HasUuids;

    protected $table = 'service_requirements';

    protected $fillable = [
        'service_id',
        'name',
        'is_mandatory',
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
            'is_mandatory' => 'boolean',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Layanan perizinan pemilik syarat dokumen ini.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
