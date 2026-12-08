<?php

namespace App\Modules\Procurement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementBid extends Model
{
    protected $fillable = [
        'package_id',
        'vendor_id',
        'offered_price',
        'is_valid',
        'fraud_flag',
        'legal_basis',
        'source_document',
        'is_assumption',
        'assumption_note',
    ];

    protected function casts(): array
    {
        return [
            'offered_price' => 'decimal:2',
            'is_valid' => 'boolean',
            'is_assumption' => 'boolean',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ProcurementPackage::class, 'package_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
