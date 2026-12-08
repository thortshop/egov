<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Tax\Actions\PayTaxBillAction;
use App\Modules\Tax\Models\TaxBill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CitizenTaxController extends Controller
{
    public function index(Request $request): Response
    {
        $bills = TaxBill::query()
            ->with('taxObject:id,citizen_id,address,land_area,building_area,njop_value')
            ->whereHas('taxObject.citizen', fn ($query) => $query->where('nik', $request->user()->nik))
            ->orderByDesc('due_date')
            ->get();

        return Inertia::render('Citizen/Taxes/Index', [
            'bills' => $bills,
        ]);
    }

    public function pay(
        Request $request,
        int $id,
        PayTaxBillAction $payBill,
        SimulatorClock $clock,
    ): RedirectResponse {
        $bill = TaxBill::query()
            ->whereHas('taxObject.citizen', fn ($query) => $query->where('nik', $request->user()->nik))
            ->findOrFail($id);

        $payBill->execute($bill, $clock);

        return redirect()
            ->route('citizen.taxes.index')
            ->with('success', 'Pembayaran pajak berhasil dicatat.');
    }
}
