<?php

namespace App\Modules\Procurement\Actions;

use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementBid;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProcurementStatusAction
{
    public function execute(
        ProcurementPackage $package,
        ProcurementStatus $status,
        ?int $winnerVendorId = null,
    ): ProcurementPackage {
        return DB::transaction(function () use ($package, $status, $winnerVendorId): ProcurementPackage {
            $lockedPackage = ProcurementPackage::query()
                ->lockForUpdate()
                ->findOrFail($package->id);
            $currentStatus = $lockedPackage->status;
            $allowedTransitions = config('procurement.status_transitions');

            if (! in_array($status->value, $allowedTransitions[$currentStatus->value] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi status dari {$currentStatus->value} ke {$status->value} tidak diizinkan.",
                ]);
            }

            if ($status === ProcurementStatus::COMPLETED) {
                $hasValidBid = ProcurementBid::query()
                    ->where('package_id', $lockedPackage->id)
                    ->where('vendor_id', $winnerVendorId)
                    ->where('is_valid', true)
                    ->exists();

                if (! $hasValidBid) {
                    throw ValidationException::withMessages([
                        'winner_vendor_id' => 'Pemenang harus berasal dari vendor dengan penawaran valid.',
                    ]);
                }
            }

            $oldValues = [
                'status' => $currentStatus->value,
                'winner_vendor_id' => $lockedPackage->winner_vendor_id,
            ];
            $lockedPackage->update([
                'status' => $status,
                'winner_vendor_id' => $status === ProcurementStatus::COMPLETED
                    ? $winnerVendorId
                    : null,
            ]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'procurement.status_changed',
                'description' => "Mengubah status paket {$lockedPackage->name} menjadi {$status->value}",
                'old_values' => $oldValues,
                'new_values' => [
                    'package_id' => $lockedPackage->id,
                    'status' => $status->value,
                    'winner_vendor_id' => $lockedPackage->winner_vendor_id,
                    'legal_basis' => $lockedPackage->legal_basis,
                    'source_document' => $lockedPackage->source_document,
                    'is_assumption' => true,
                    'assumption_note' => config('procurement.status_assumption_note'),
                ],
            ]);

            return $lockedPackage;
        });
    }
}
