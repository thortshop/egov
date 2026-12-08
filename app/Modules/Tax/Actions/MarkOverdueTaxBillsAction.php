<?php

namespace App\Modules\Tax\Actions;

use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Models\SystemAuditLog;
use App\Modules\Tax\Models\TaxBill;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MarkOverdueTaxBillsAction
{
    public function execute(SimulatorClock $clock): int
    {
        return DB::transaction(function () use ($clock): int {
            $bills = TaxBill::query()
                ->where('status', config('tax.statuses.unpaid'))
                ->whereDate('due_date', '<', $clock->now()->toDateString())
                ->lockForUpdate()
                ->get();

            foreach ($bills as $bill) {
                $bill->update(['status' => config('tax.statuses.overdue')]);

                SystemAuditLog::query()->create([
                    'user_id' => Auth::id(),
                    'action' => 'tax.bill_overdue',
                    'description' => "Tagihan pajak {$bill->id} menjadi tunggakan",
                    'old_values' => ['status' => config('tax.statuses.unpaid')],
                    'new_values' => [
                        'status' => config('tax.statuses.overdue'),
                        'simulation_date' => $clock->now()->toDateString(),
                    ],
                ]);
            }

            return $bills->count();
        });
    }
}
