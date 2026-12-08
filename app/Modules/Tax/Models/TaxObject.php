<?php

namespace App\Modules\Tax\Models;

use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxObject extends Model
{
    protected $fillable = [
        'citizen_id',
        'address',
        'land_area',
        'building_area',
        'njop_value',
        'is_assumption',
        'assumption_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'land_area' => 'decimal:2',
            'building_area' => 'decimal:2',
            'njop_value' => 'decimal:2',
            'is_assumption' => 'boolean',
        ];
    }

    /**
     * Wajib pajak sintetis pemilik objek.
     *
     * @return BelongsTo<Citizen, $this>
     */
    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    /**
     * Tagihan yang diterbitkan untuk objek ini.
     *
     * @return HasMany<TaxBill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(TaxBill::class);
    }
}
