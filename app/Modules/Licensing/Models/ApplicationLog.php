<?php

namespace App\Modules\Licensing\Models;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Organization\Models\Position;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan audit trail yang tidak dapat diubah (immutable) atas aksi pemrosesan permohonan.
 */
class ApplicationLog extends Model
{
    use HasUuids;

    /**
     * Audit log bersifat append-only sehingga tidak memakai kolom updated_at.
     */
    public const UPDATED_AT = null;

    protected $table = 'application_logs';

    protected $fillable = [
        'application_id',
        'workflow_step_id',
        'actor_id',
        'action',
        'notes',
    ];

    /**
     * Definisi konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ApplicationAction::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Permohonan yang diproses.
     *
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    /**
     * Langkah workflow tempat aksi dilakukan.
     *
     * @return BelongsTo<WorkflowStep, $this>
     */
    public function workflowStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_step_id');
    }

    /**
     * Jabatan aktor pelaksana aksi.
     *
     * @return BelongsTo<Position, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'actor_id');
    }
}
