<?php

namespace App\Modules\Tax\Actions;

use App\Modules\System\Models\SystemAuditLog;
use App\Modules\Tax\Models\TaxBill;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class IssueTaxBillAction
{
    /**
     * @param  array{tax_object_id: int, amount: int, due_date: string}  $attributes
     */
    public function execute(array $attributes): TaxBill
    {
        return DB::transaction(function () use ($attributes): TaxBill {
            $bill = TaxBill::query()->create([
                ...$attributes,
                'status' => config('tax.statuses.unpaid'),
                'legal_basis' => config('tax.legal_basis'),
                'source_document' => config('tax.source_document'),
                'is_assumption' => true,
                'assumption_note' => config('tax.bill_assumption_note').' '.config('tax.status_assumption_note'),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'tax.bill_issued',
                'description' => "Menerbitkan tagihan pajak untuk objek {$bill->tax_object_id}",
                'new_values' => [
                    'tax_bill_id' => $bill->id,
                    'tax_object_id' => $bill->tax_object_id,
                    'amount' => $bill->amount,
                    'due_date' => $bill->due_date->toDateString(),
                    'status' => $bill->status,
                    'legal_basis' => $bill->legal_basis,
                    'source_document' => $bill->source_document,
                    'is_assumption' => $bill->is_assumption,
                    'assumption_note' => $bill->assumption_note,
                ],
            ]);

            return $bill;
        });
    }
}
