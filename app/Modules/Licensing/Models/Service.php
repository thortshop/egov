<?php

namespace App\Modules\Licensing\Models;

use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis layanan perizinan yang diselenggarakan oleh OPD.
 */
class Service extends Model
{
    use HasUuids;

    protected $table = 'services';

    protected $fillable = [
        'organization_id',
        'name',
        'description',
        'is_active',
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
            'is_active' => 'boolean',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * OPD penyelenggara layanan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Daftar syarat dokumen untuk layanan ini.
     *
     * @return HasMany<ServiceRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class, 'service_id');
    }

    /**
     * Daftar langkah alur kerja (SOP) untuk layanan ini.
     *
     * @return HasMany<WorkflowStep, $this>
     */
    public function workflowSteps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class, 'service_id');
    }

    /**
     * Daftar permohonan warga yang masuk pada layanan ini.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'service_id');
    }
}
