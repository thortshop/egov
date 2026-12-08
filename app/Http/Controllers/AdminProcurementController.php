<?php

namespace App\Http\Controllers;

use App\Modules\Organization\Models\Organization;
use App\Modules\Procurement\Actions\ChangeProcurementSpecificationsAction;
use App\Modules\Procurement\Actions\CreateProcurementPackageAction;
use App\Modules\Procurement\Actions\UpdateProcurementStatusAction;
use App\Modules\Procurement\Enums\ProcurementStatus;
use App\Modules\Procurement\Models\ProcurementPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminProcurementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Procurements/Index', [
            'packages' => ProcurementPackage::query()
                ->with([
                    'organization:id,name',
                    'winner:id,name',
                    'bids.vendor:id,name,npwp',
                ])
                ->latest()
                ->get(),
            'organizations' => Organization::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statusTransitions' => config('procurement.status_transitions'),
            'statusActionLabels' => config('procurement.status_action_labels'),
        ]);
    }

    public function store(Request $request, CreateProcurementPackageAction $createPackage): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:255'],
            'pagu_anggaran' => ['required', 'integer', 'min:1'],
            'hps' => ['required', 'integer', 'min:1', 'lte:pagu_anggaran'],
            'kak' => ['required', 'string', 'max:10000'],
        ]);

        $createPackage->execute([
            ...$validated,
            'pagu_anggaran' => (int) $validated['pagu_anggaran'],
            'hps' => (int) $validated['hps'],
        ]);

        return redirect()
            ->route('admin.procurements.index')
            ->with('success', 'Paket pengadaan berhasil dibuat dengan status draft.');
    }

    public function updateStatus(
        Request $request,
        ProcurementPackage $package,
        UpdateProcurementStatusAction $updateStatus,
    ): RedirectResponse {
        $status = $request->input('status');
        $isCompleted = $status === ProcurementStatus::COMPLETED->value;
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in(array_map(
                    static fn (ProcurementStatus $item): string => $item->value,
                    ProcurementStatus::cases(),
                )),
            ],
            'winner_vendor_id' => [
                Rule::requiredIf($isCompleted),
                'nullable',
                'integer',
                Rule::exists('procurement_bids', 'vendor_id')
                    ->where('package_id', $package->id)
                    ->where('is_valid', true),
            ],
        ]);

        $updateStatus->execute(
            $package,
            ProcurementStatus::from($validated['status']),
            isset($validated['winner_vendor_id']) ? (int) $validated['winner_vendor_id'] : null,
        );

        return redirect()
            ->route('admin.procurements.index')
            ->with('success', 'Status paket pengadaan berhasil diperbarui.');
    }

    public function updateSpecifications(
        Request $request,
        ProcurementPackage $package,
        ChangeProcurementSpecificationsAction $changeSpecifications,
    ): RedirectResponse {
        $validated = $request->validate([
            'kak' => ['required', 'string', 'max:10000'],
        ]);

        $changeSpecifications->execute($package, $validated['kak']);

        return redirect()
            ->route('admin.procurements.index')
            ->with('success', 'Spesifikasi paket pengadaan berhasil diperbarui.');
    }
}
