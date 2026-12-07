<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Actions\SubmitApplicationAction;
use App\Modules\Licensing\Queries\GetLicensingFormDataQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller tipis untuk pengajuan permohonan izin dari sisi warga.
 */
class ApplicationController extends Controller
{
    public function create(GetLicensingFormDataQuery $query): Response
    {
        return Inertia::render('Applications/Create', [
            'services' => $query->execute(),
        ]);
    }

    public function store(Request $request, SubmitApplicationAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'uuid', 'exists:services,id'],
            'nik' => ['required', 'digits:16', 'exists:citizens,nik'],
            'applicant_name' => ['required', 'string', 'max:150'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'nik.exists' => 'NIK tidak terdaftar di Disdukcapil',
        ]);

        $action->execute(
            serviceId: $validated['service_id'],
            nik: $validated['nik'],
            applicantName: $validated['applicant_name'],
        );

        return redirect()
            ->route('applications.create')
            ->with('success', 'Permohonan berhasil diajukan dan dicatat pada audit trail.');
    }
}
