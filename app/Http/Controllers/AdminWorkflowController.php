<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Actions\CreateWorkflowStepAction;
use App\Modules\Licensing\Actions\DeleteWorkflowStepAction;
use App\Modules\Licensing\Actions\UpdateWorkflowStepSlaAction;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Licensing\Queries\ListLicensingServicesQuery;
use App\Modules\Organization\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminWorkflowController extends Controller
{
    public function index(Request $request, ListLicensingServicesQuery $services): Response
    {
        $this->ensureOfficerMode($request);

        return Inertia::render('Admin/Workflows/Index', [
            'services' => $services->execute(),
            'organizations' => Organization::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Organization $organization): array => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                ])
                ->all(),
        ]);
    }

    public function updateSla(
        Request $request,
        WorkflowStep $workflowStep,
        UpdateWorkflowStepSlaAction $updateSla,
    ): RedirectResponse {
        $this->ensureOfficerMode($request);

        $validated = $request->validate([
            'sla_hours' => ['required', 'integer', 'min:1'],
        ]);

        $updateSla->execute($workflowStep, (int) $validated['sla_hours']);

        return redirect()
            ->route('admin.workflows.index')
            ->with('success', 'Target SLA langkah berhasil diperbarui.');
    }

    public function storeStep(
        Request $request,
        Service $service,
        CreateWorkflowStepAction $createStep,
    ): RedirectResponse {
        $this->ensureOfficerMode($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_required' => ['required', 'string', 'max:255'],
            'sla_hours' => ['required', 'integer', 'min:1'],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'legal_basis' => ['required', 'string', 'max:255'],
            'source_document' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(! $request->boolean('is_assumption')),
            ],
            'is_assumption' => ['required', 'boolean'],
        ]);

        $createStep->execute($service, [
            ...$validated,
            'sla_hours' => (int) $validated['sla_hours'],
            'is_assumption' => (bool) $validated['is_assumption'],
        ]);

        return redirect()
            ->route('admin.workflows.index')
            ->with('success', 'Langkah workflow berhasil ditambahkan.');
    }

    public function destroy(
        Request $request,
        WorkflowStep $workflowStep,
        DeleteWorkflowStepAction $deleteStep,
    ): RedirectResponse {
        $this->ensureOfficerMode($request);

        if (! $deleteStep->execute($workflowStep)) {
            return redirect()
                ->route('admin.workflows.index')
                ->with('error', 'Langkah tidak dapat dihapus jika memiliki riwayat atau merupakan satu-satunya langkah layanan.');
        }

        return redirect()
            ->route('admin.workflows.index')
            ->with('success', 'Langkah workflow berhasil dihapus.');
    }

    private function ensureOfficerMode(Request $request): void
    {
        abort_unless($request->session()->get('simulator_role', 'warga') === 'petugas', 403);
    }
}
