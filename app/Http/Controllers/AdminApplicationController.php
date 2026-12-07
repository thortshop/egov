<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Actions\ProcessApplicationAction;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Queries\ListApplicationsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller tipis untuk pemrosesan permohonan izin oleh petugas OPD.
 */
class AdminApplicationController extends Controller
{
    public function index(Request $request, ListApplicationsQuery $query): Response
    {
        $organization = $request->user()?->position?->organization;
        $showAllTasks = $request->query('scope') === 'all';

        return Inertia::render('Admin/Applications/Index', [
            'applications' => $query->applications($organization?->id, $showAllTasks),
            'positions' => $query->positions($organization?->id),
            'opd' => $organization === null
                ? null
                : ['id' => $organization->id, 'name' => $organization->name],
            'scope' => $showAllTasks ? 'all' : 'my',
        ]);
    }

    public function action(
        Request $request,
        Application $application,
        ProcessApplicationAction $processor,
    ): RedirectResponse {
        $organizationId = $request->user()?->position?->organization_id;
        $activeLog = ApplicationLog::query()
            ->where('application_id', $application->id)
            ->with('workflowStep')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        abort_unless(
            $organizationId !== null
                && $application->completed_at === null
                && in_array($application->status, [ApplicationStatus::SUBMITTED, ApplicationStatus::PROCESSING], true)
                && $activeLog?->workflowStep?->organization_id === $organizationId,
            403,
        );

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject'],
            'actor_id' => ['nullable', 'uuid', 'exists:positions,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actionEnum = ApplicationAction::from($validated['action']);

        $processor->execute(
            application: $application,
            action: $actionEnum,
            actorId: $validated['actor_id'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        $label = $actionEnum === ApplicationAction::APPROVE ? 'disetujui' : 'ditolak';

        return redirect()
            ->route('admin.applications.index')
            ->with('success', "Permohonan berhasil {$label} dan dicatat dalam ApplicationLog.");
    }
}
