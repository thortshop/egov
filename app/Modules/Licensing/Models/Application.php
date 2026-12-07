<?php

namespace App\Modules\Licensing\Models;

use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Population\Models\Citizen;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Permohonan layanan perizinan warga (menggunakan identitas fiktif dalam simulator).
 */
class Application extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'applications';

    protected $fillable = [
        'service_id',
        'nik',
        'applicant_name',
        'status',
        'submitted_at',
        'completed_at',
    ];

    protected static function newFactory(): ApplicationFactory
    {
        return ApplicationFactory::new();
    }

    /**
     * Definisi konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Layanan perizinan yang diajukan.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Warga sintetis yang mengajukan permohonan.
     *
     * @return BelongsTo<Citizen, $this>
     */
    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class, 'nik', 'nik');
    }

    /**
     * Jejak audit (audit trail) pemrosesan permohonan ini.
     *
     * @return HasMany<ApplicationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ApplicationLog::class, 'application_id');
    }

    /**
     * Berkas persyaratan yang diunggah untuk permohonan ini.
     *
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'application_id');
    }
}
