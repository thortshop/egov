<?php

namespace App\Modules\Licensing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    use HasUuids;

    protected $table = 'application_documents';

    protected $fillable = [
        'application_id',
        'service_requirement_id',
        'file_path',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Permohonan pemilik dokumen.
     *
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    /**
     * Syarat layanan yang dipenuhi oleh dokumen.
     *
     * @return BelongsTo<ServiceRequirement, $this>
     */
    public function serviceRequirement(): BelongsTo
    {
        return $this->belongsTo(ServiceRequirement::class, 'service_requirement_id');
    }
}
