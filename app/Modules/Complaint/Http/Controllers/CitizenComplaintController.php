<?php

namespace App\Modules\Complaint\Http\Controllers;

use App\Models\User;
use App\Modules\Complaint\Actions\SubmitComplaintAction;
use App\Modules\Complaint\Models\Complaint;
use App\Modules\Organization\Models\Organization;
use App\Modules\Population\Models\Citizen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CitizenComplaintController
{
    public function index(Request $request): Response
    {
        $citizen = $this->citizenFor($request->user());

        return Inertia::render('Citizen/Complaints/Index', [
            'complaints' => Complaint::query()
                ->with('organization:id,name')
                ->where('citizen_id', $citizen->id)
                ->latest()
                ->get(),
            'organizations' => Organization::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, SubmitComplaintAction $submitComplaint): RedirectResponse
    {
        $user = $request->user();
        $citizen = $this->citizenFor($user);

        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100'],
        ]);

        $submitComplaint->execute($citizen, $user, $validated);

        return redirect()
            ->route('citizen.complaints.index')
            ->with('success', 'Pengaduan berhasil dikirim.');
    }

    private function citizenFor(User $user): Citizen
    {
        abort_unless($user->position_id === null && $user->vendor === null, 403);

        return Citizen::query()
            ->where('nik', $user->nik)
            ->firstOrFail();
    }
}
