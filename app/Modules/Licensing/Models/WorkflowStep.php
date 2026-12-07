<?php

namespace App\Modules\Licensing\Models;

use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Definisi tahapan alur kerja (SOP) beserta target SLA untuk suatu layanan.
 */
class WorkflowStep extends Model
{
    use HasUuids;

    protected $table = 'workflow_steps';

    protected $fillable = [
        'service_id',
        'organization_id',
        'step_order',
        'name',
        'role_required',
        'sla_hours',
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
            'step_order' => 'integer',
            'sla_hours' => 'integer',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Layanan pemilik langkah alur ini.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * OPD penanggung jawab pada langkah alur kerja ini.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Riwayat log eksekusi yang terjadi pada langkah alur ini.
     *
     * @return HasMany<ApplicationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ApplicationLog::class, 'workflow_step_id');
    }
}
