<?php

namespace App\Modules\Procurement\Models;

use App\Modules\Organization\Models\Organization;
use App\Modules\Procurement\Enums\ProcurementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementPackage extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'pagu_anggaran',
        'hps',
        'status',
        'winner_vendor_id',
        'kak',
        'fraud_flag',
        'legal_basis',
        'source_document',
        'is_assumption',
        'assumption_note',
    ];

    protected function casts(): array
    {
        return [
            'pagu_anggaran' => 'decimal:2',
            'hps' => 'decimal:2',
            'status' => ProcurementStatus::class,
            'is_assumption' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'winner_vendor_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(ProcurementBid::class, 'package_id');
    }
}
