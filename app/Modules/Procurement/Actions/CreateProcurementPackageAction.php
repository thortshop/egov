<?php

namespace App\Modules\Procurement\Actions;

use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateProcurementPackageAction
{
    /**
     * @param  array{organization_id: string, name: string, pagu_anggaran: int, hps: int, kak: string}  $attributes
     */
    public function execute(array $attributes): ProcurementPackage
    {
        if ($attributes['hps'] > $attributes['pagu_anggaran']) {
            throw ValidationException::withMessages([
                'hps' => 'HPS tidak boleh melebihi Pagu Anggaran.',
            ]);
        }

        return DB::transaction(function () use ($attributes): ProcurementPackage {
            $package = ProcurementPackage::query()->create([
                ...$attributes,
                'status' => ProcurementStatus::DRAFT,
                'legal_basis' => config('procurement.legal_basis'),
                'source_document' => config('procurement.source_document'),
                'is_assumption' => true,
                'assumption_note' => config('procurement.package_assumption_note'),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'procurement.package_created',
                'description' => "Membuat paket pengadaan {$package->name}",
                'new_values' => [
                    'package_id' => $package->id,
                    'organization_id' => $package->organization_id,
                    'name' => $package->name,
                    'pagu_anggaran' => $package->pagu_anggaran,
                    'hps' => $package->hps,
                    'status' => ProcurementStatus::DRAFT->value,
                    'kak' => $package->kak,
                    'legal_basis' => $package->legal_basis,
                    'source_document' => $package->source_document,
                    'is_assumption' => true,
                    'assumption_note' => $package->assumption_note,
                ],
            ]);

            return $package;
        });
    }
}
