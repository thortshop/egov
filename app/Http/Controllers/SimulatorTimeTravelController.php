<?php

namespace App\Http\Controllers;

use App\Modules\DataHub\Actions\MarkOverdueDatasetRecordsAction;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Tax\Actions\MarkOverdueTaxBillsAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mengelola simulasi loncatan waktu (Time Travel) untuk menguji batas SLA.
 */
class SimulatorTimeTravelController extends Controller
{
    public function update(
        Request $request,
        SimulatorClock $clock,
        MarkOverdueTaxBillsAction $markOverdueBills,
        MarkOverdueDatasetRecordsAction $markOverdueDatasetRecords,
    ): RedirectResponse {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'reset' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('reset')) {
            $clock->reset();

            return back()->with('success', 'Waktu simulasi dikembalikan ke waktu aktual.');
        }

        $days = (int) ($validated['days'] ?? 0);
        $hours = (int) ($validated['hours'] ?? 0);
        $next = $clock->advance($days, $hours);
        $markOverdueBills->execute($clock);
        $markOverdueDatasetRecords->execute($clock);

        return back()->with('success', "Waktu simulasi dimajukan ke {$next->format('Y-m-d H:i')}.");
    }
}
