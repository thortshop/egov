<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Actions\ProcessApplicationAction;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Models\Application;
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
        $this->ensureOfficerMode($request);

        return Inertia::render('Admin/Applications/Index', [
            'applications' => $query->applications(),
            'positions' => $query->positions(),
        ]);
    }

    public function action(
        Request $request,
        Application $application,
        ProcessApplicationAction $processor,
    ): RedirectResponse {
        $this->ensureOfficerMode($request);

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

    private function ensureOfficerMode(Request $request): void
    {
        abort_unless($request->session()->get('simulator_role', 'warga') === 'petugas', 403);
    }
}
