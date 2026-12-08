<?php

namespace App\Modules\Complaint\Http\Controllers;

use App\Modules\Complaint\Actions\RespondToComplaintAction;
use App\Modules\Complaint\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminComplaintController
{
    public function index(): Response
    {
        return Inertia::render('Admin/Complaints/Index', [
            'complaints' => Complaint::query()
                ->with(['citizen:id,name', 'organization:id,name'])
                ->latest()
                ->get(),
        ]);
    }

    public function respond(
        Request $request,
        string $id,
        RespondToComplaintAction $respondToComplaint,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(config('complaints.response_statuses'))],
            'response_notes' => ['required', 'string', 'max:1000'],
        ]);

        $complaint = Complaint::query()->findOrFail($id);
        $respondToComplaint->execute(
            $complaint,
            $request->user(),
            $validated['status'],
            $validated['response_notes'],
        );

        return redirect()
            ->route('admin.complaints.index')
            ->with('success', 'Tindak lanjut pengaduan berhasil dicatat.');
    }
}
