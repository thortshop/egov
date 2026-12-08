<?php

namespace App\Modules\Tax\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxBill extends Model
{
    protected $fillable = [
        'tax_object_id',
        'amount',
        'due_date',
        'status',
        'paid_at',
        'legal_basis',
        'source_document',
        'is_assumption',
        'assumption_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Objek pajak yang diterbitkan tagihannya.
     *
     * @return BelongsTo<TaxObject, $this>
     */
    public function taxObject(): BelongsTo
    {
        return $this->belongsTo(TaxObject::class);
    }
}
