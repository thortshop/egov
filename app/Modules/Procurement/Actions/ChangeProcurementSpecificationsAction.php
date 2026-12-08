<?php

namespace App\Modules\Procurement\Actions;

use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementBid;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeProcurementSpecificationsAction
{
    public function execute(ProcurementPackage $package, string $kak): ProcurementPackage
    {
        return DB::transaction(function () use ($package, $kak): ProcurementPackage {
            $lockedPackage = ProcurementPackage::query()
                ->lockForUpdate()
                ->findOrFail($package->id);

            if ($lockedPackage->status === ProcurementStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'kak' => 'Spesifikasi tidak dapat diubah setelah paket selesai.',
                ]);
            }

            $tenderStarted = in_array($lockedPackage->status, [
                ProcurementStatus::OPEN,
                ProcurementStatus::EVALUATING,
            ], true);
            $oldKak = $lockedPackage->kak;
            $oldFraudFlag = $lockedPackage->fraud_flag;
            $oldAssumptionNote = $lockedPackage->assumption_note;
            $flag = $tenderStarted
                ? 'Spesifikasi Diubah Saat Tender Berjalan'
                : null;
            $assumptionNote = $tenderStarted
                ? implode(' ', [
                    config('procurement.package_assumption_note'),
                    config('procurement.specification_change_assumption_note'),
                ])
                : $lockedPackage->assumption_note;
            $lockedPackage->update([
                'kak' => $kak,
                'fraud_flag' => $flag ?? $lockedPackage->fraud_flag,
                'assumption_note' => $assumptionNote,
            ]);

            if ($flag !== null) {
                ProcurementBid::query()
                    ->where('package_id', $lockedPackage->id)
                    ->update([
                        'fraud_flag' => $flag,
                        'updated_at' => now(),
                    ]);
            }

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => $tenderStarted
                    ? 'procurement.specifications_changed_after_open'
                    : 'procurement.specifications_updated',
                'description' => $flag ?? "Spesifikasi paket {$lockedPackage->name} diperbarui",
                'old_values' => [
                    'package_id' => $lockedPackage->id,
                    'kak' => $oldKak,
                    'status' => $lockedPackage->status->value,
                    'fraud_flag' => $oldFraudFlag,
                    'assumption_note' => $oldAssumptionNote,
                ],
                'new_values' => [
                    'package_id' => $lockedPackage->id,
                    'kak' => $lockedPackage->kak,
                    'status' => $lockedPackage->status->value,
                    'fraud_flag' => $flag,
                    'legal_basis' => $lockedPackage->legal_basis,
                    'source_document' => $lockedPackage->source_document,
                    'is_assumption' => $tenderStarted,
                    'assumption_note' => $assumptionNote,
                ],
            ]);

            return $lockedPackage;
        });
    }
}
