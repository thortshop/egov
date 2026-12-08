<?php

namespace App\Http\Controllers;

use App\Modules\Procurement\Actions\SubmitProcurementBidAction;
use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\Procurement\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorProcurementController extends Controller
{
    public function index(Request $request): Response
    {
        $vendor = $request->user()->vendor;

        return Inertia::render('Vendor/Procurements/Index', [
            'vendor' => $vendor->only(['id', 'name', 'npwp']),
            'packages' => ProcurementPackage::query()
                ->where('status', ProcurementStatus::OPEN)
                ->with([
                    'organization:id,name',
                    'bids' => static fn ($query) => $query
                        ->where('vendor_id', $vendor->id)
                        ->select(['id', 'package_id', 'vendor_id', 'offered_price', 'is_valid']),
                ])
                ->latest()
                ->get(),
        ]);
    }

    public function submitBid(
        Request $request,
        ProcurementPackage $package,
        SubmitProcurementBidAction $submitBid,
    ): RedirectResponse {
        $validated = $request->validate([
            'offered_price' => ['required', 'integer', 'min:1'],
        ]);

        $vendor = Vendor::query()->findOrFail($request->user()->vendor->id);
        $submitBid->execute($package, $vendor, (int) $validated['offered_price']);

        return redirect()
            ->route('vendor.procurements.index')
            ->with('success', 'Penawaran berhasil dicatat.');
    }
}
