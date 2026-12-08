<?php

namespace App\Modules\DataHub\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\DataHub\Actions\AddDatasetRecordAction;
use App\Modules\DataHub\Actions\SubmitDatasetAction;
use App\Modules\DataHub\Models\Dataset;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\Organization\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OpdDatasetController extends Controller
{
    public function index(Request $request): Response
    {
        $organization = $this->organizationFor($request);

        return Inertia::render('Opd/Datasets/Index', [
            'datasets' => Dataset::query()
                ->with(['records' => fn ($query) => $query->orderByDesc('year')])
                ->where('organization_id', $organization->id)
                ->latest()
                ->get(),
            'statuses' => array_values(config('data_hub.statuses')),
            'sla' => config('data_hub.sla'),
        ]);
    }

    public function store(Request $request, SubmitDatasetAction $submitDataset): RedirectResponse
    {
        $this->organizationFor($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
        ]);

        $submitDataset->execute($request->user(), $validated);

        return redirect()
            ->route('opd.datasets.index')
            ->with('success', 'Dataset berhasil diajukan kepada Walidata.');
    }

    public function storeRecord(
        Request $request,
        string $dataset,
        AddDatasetRecordAction $addDatasetRecord,
        SimulatorClock $clock,
    ): RedirectResponse {
        $organization = $this->organizationFor($request);
        $datasetModel = Dataset::query()
            ->where('organization_id', $organization->id)
            ->findOrFail($dataset);
        abort_unless(in_array($datasetModel->status, [
            config('data_hub.statuses.draft'),
            config('data_hub.statuses.submitted'),
        ], true), 403);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:1900,2100'],
            'value' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $addDatasetRecord->execute($datasetModel, $request->user(), $validated, $clock);

        return redirect()
            ->route('opd.datasets.index')
            ->with('success', 'Data dataset berhasil disimpan.');
    }

    private function organizationFor(Request $request): Organization
    {
        $organization = $request->user()?->position?->organization;
        abort_unless($organization, 403);

        return $organization;
    }
}
