<?php

namespace App\Modules\Tax\Actions;

use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Models\SystemAuditLog;
use App\Modules\Tax\Models\TaxBill;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayTaxBillAction
{
    public function execute(TaxBill $bill, SimulatorClock $clock): TaxBill
    {
        return DB::transaction(function () use ($bill, $clock): TaxBill {
            $bill = TaxBill::query()->lockForUpdate()->findOrFail($bill->id);

            if ($bill->status === config('tax.statuses.paid')) {
                throw ValidationException::withMessages([
                    'bill' => 'Tagihan ini sudah lunas.',
                ]);
            }

            $previousStatus = $bill->status;
            $bill->update([
                'status' => config('tax.statuses.paid'),
                'paid_at' => $clock->now(),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => 'tax.bill_paid',
                'description' => "Warga membayar tagihan pajak {$bill->id}",
                'old_values' => ['status' => $previousStatus],
                'new_values' => [
                    'status' => config('tax.statuses.paid'),
                    'paid_at' => $bill->paid_at?->toIso8601String(),
                ],
            ]);

            return $bill;
        });
    }
}
