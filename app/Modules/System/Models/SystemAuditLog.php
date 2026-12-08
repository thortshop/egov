<?php

namespace App\Modules\System\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan append-only atas perubahan konfigurasi sistem.
 */
class SystemAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'system_audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'old_values',
        'new_values',
    ];

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('System audit log entries cannot be updated.');
        });

        static::deleting(static function (): void {
            throw new LogicException('System audit log entries cannot be deleted.');
        });
    }

    /**
     * Definisi konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Petugas yang melakukan perubahan.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
