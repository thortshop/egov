<?php

namespace App\Modules\Marriage\Http\Controllers;

use App\Models\User;
use App\Modules\Marriage\Actions\SubmitMarriageApplicationAction;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Population\Models\Citizen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CitizenMarriageController
{
    public function index(Request $request): Response
    {
        $citizen = $this->citizenFor($request->user());

        return Inertia::render('Citizen/Marriages/Index', [
            'marriages' => MarriageApplication::query()
                ->where('citizen_id', $citizen->id)
                ->latest()
                ->get(),
            'statuses' => config('marriages.status_labels'),
        ]);
    }

    public function store(Request $request, SubmitMarriageApplicationAction $submitMarriage): RedirectResponse
    {
        $user = $request->user();
        $citizen = $this->citizenFor($user);

        $validated = $request->validate([
            'groom_name' => ['required', 'string', 'max:255'],
            'bride_name' => ['required', 'string', 'max:255'],
            'dowry_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ]);

        $submitMarriage->execute($citizen, $user, $validated);

        return redirect()
            ->route('citizen.marriages.index')
            ->with('success', 'Pengajuan pendaftaran pernikahan berhasil dikirim.');
    }

    private function citizenFor(User $user): Citizen
    {
        abort_unless($user->position_id === null && $user->vendor === null, 403);

        return Citizen::query()
            ->where('nik', $user->nik)
            ->firstOrFail();
    }
}
