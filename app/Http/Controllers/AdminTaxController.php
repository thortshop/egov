<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Tax\Actions\IssueTaxBillAction;
use App\Modules\Tax\Actions\MarkOverdueTaxBillsAction;
use App\Modules\Tax\Models\TaxBill;
use App\Modules\Tax\Models\TaxObject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminTaxController extends Controller
{
    public function index(Request $request): Response
    {
        $this->ensureBapendaOfficer($request);

        return Inertia::render('Admin/Taxes/Index', [
            'taxObjects' => TaxObject::query()
                ->with([
                    'citizen:id,name',
                    'bills' => fn ($query) => $query->latest('due_date'),
                ])
                ->orderBy('address')
                ->get(),
            'totalRevenue' => (float) TaxBill::query()
                ->where('status', config('tax.statuses.paid'))
                ->sum('amount'),
            'overdueBills' => TaxBill::query()
                ->with(['taxObject:id,citizen_id,address', 'taxObject.citizen:id,name'])
                ->where('status', config('tax.statuses.overdue'))
                ->orderBy('due_date')
                ->get(),
        ]);
    }

    public function store(
        Request $request,
        IssueTaxBillAction $issueBill,
        MarkOverdueTaxBillsAction $markOverdueBills,
        SimulatorClock $clock,
    ): RedirectResponse {
        $this->ensureBapendaOfficer($request);

        $validated = $request->validate([
            'tax_object_id' => ['required', 'integer', 'exists:tax_objects,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date'],
        ]);

        $issueBill->execute([
            ...$validated,
            'tax_object_id' => (int) $validated['tax_object_id'],
            'amount' => (int) $validated['amount'],
        ]);
        $markOverdueBills->execute($clock);

        return redirect()
            ->route('admin.taxes.index')
            ->with('success', 'Tagihan pajak berhasil diterbitkan.');
    }

    private function ensureBapendaOfficer(Request $request): void
    {
        abort_unless(
            $request->user()?->position?->organization?->name === config('tax.collecting_organization'),
            403,
        );
    }
}
