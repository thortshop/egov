<?php

namespace App\Modules\DataHub\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\DataHub\Actions\PublishDatasetAction;
use App\Modules\DataHub\Actions\VerifyDatasetAction;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\Licensing\Services\SimulatorClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminDatasetController extends Controller
{
    public function index(Request $request): Response
    {
        $this->ensureWalidata($request);
        $statuses = array_values(config('data_hub.statuses'));
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in($statuses)],
        ]);

        return Inertia::render('Admin/Datasets/Index', [
            'datasets' => Dataset::query()
                ->with(['organization:id,name', 'records' => fn ($query) => $query->orderByDesc('year')])
                ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest()
                ->get(),
            'statuses' => $statuses,
            'activeStatus' => $validated['status'] ?? '',
        ]);
    }

    public function verify(Request $request, string $dataset, VerifyDatasetAction $verifyDataset): RedirectResponse
    {
        $this->ensureWalidata($request);
        $verifyDataset->execute(Dataset::query()->findOrFail($dataset), $request->user());

        return redirect()
            ->route('admin.datasets.index')
            ->with('success', 'Dataset berhasil diverifikasi.');
    }

    public function publish(
        Request $request,
        string $dataset,
        PublishDatasetAction $publishDataset,
        SimulatorClock $clock,
    ): RedirectResponse {
        $this->ensureWalidata($request);
        $publishDataset->execute(Dataset::query()->findOrFail($dataset), $request->user(), $clock);

        return redirect()
            ->route('admin.datasets.index')
            ->with('success', 'Dataset berhasil dipublikasikan.');
    }

    private function ensureWalidata(Request $request): void
    {
        abort_unless(
            $request->user()?->position?->organization?->name === config('data_hub.walidata_organization'),
            403,
        );
    }
}
