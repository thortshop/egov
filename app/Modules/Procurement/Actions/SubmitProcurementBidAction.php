<?php

namespace App\Modules\Procurement\Actions;

use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementBid;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\Procurement\Models\Vendor;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitProcurementBidAction
{
    public function execute(ProcurementPackage $package, Vendor $vendor, int $offeredPrice): ProcurementBid
    {
        return DB::transaction(function () use ($package, $vendor, $offeredPrice): ProcurementBid {
            $lockedPackage = ProcurementPackage::query()
                ->lockForUpdate()
                ->findOrFail($package->id);

            if ($lockedPackage->status !== ProcurementStatus::OPEN) {
                throw ValidationException::withMessages([
                    'package' => 'Penawaran hanya dapat diajukan saat tender berstatus open.',
                ]);
            }

            $bid = ProcurementBid::query()
                ->where('package_id', $lockedPackage->id)
                ->where('vendor_id', $vendor->id)
                ->first();

            $oldValues = $bid?->only(['offered_price', 'is_valid', 'fraud_flag']);
            $bid ??= new ProcurementBid([
                'package_id' => $lockedPackage->id,
                'vendor_id' => $vendor->id,
            ]);
            $bid->fill([
                'offered_price' => $offeredPrice,
                'is_valid' => $offeredPrice <= (int) $lockedPackage->hps,
                'fraud_flag' => $lockedPackage->fraud_flag,
                'legal_basis' => 'Asumsi simulasi: evaluasi harga berdasarkan perbandingan penawaran dengan HPS.',
                'source_document' => null,
                'is_assumption' => true,
                'assumption_note' => implode(' ', array_filter([
                    config('procurement.price_rule_assumption_note'),
                    $lockedPackage->fraud_flag === null
                        ? null
                        : config('procurement.specification_change_assumption_note'),
                ])),
            ]);
            $bid->save();

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => $oldValues === null ? 'procurement.bid_submitted' : 'procurement.bid_updated',
                'description' => "Vendor {$vendor->name} mengajukan penawaran untuk {$lockedPackage->name}",
                'old_values' => $oldValues,
                'new_values' => [
                    'package_id' => $lockedPackage->id,
                    'vendor_id' => $vendor->id,
                    'offered_price' => $bid->offered_price,
                    'is_valid' => $bid->is_valid,
                    'fraud_flag' => $bid->fraud_flag,
                    'legal_basis' => $bid->legal_basis,
                    'source_document' => $bid->source_document,
                    'is_assumption' => $bid->is_assumption,
                    'assumption_note' => $bid->assumption_note,
                ],
            ]);

            return $bid;
        });
    }
}
