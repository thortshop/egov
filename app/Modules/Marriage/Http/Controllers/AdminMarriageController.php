<?php

namespace App\Modules\Marriage\Http\Controllers;

use App\Modules\Marriage\Actions\RegisterMarriageAtKuaAction;
use App\Modules\Marriage\Actions\VerifyMarriageDocumentsAction;
use App\Modules\Marriage\Models\MarriageApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminMarriageController
{
    public function index(): Response
    {
        return Inertia::render('Admin/Marriages/Index', [
            'marriages' => MarriageApplication::query()
                ->with('citizen:id,name')
                ->latest()
                ->get(),
            'statuses' => config('marriages.status_labels'),
        ]);
    }

    public function verifyDocs(
        Request $request,
        string $id,
        VerifyMarriageDocumentsAction $verifyDocuments,
    ): RedirectResponse {
        $application = MarriageApplication::query()->findOrFail($id);
        $verifyDocuments->execute($application, $request->user());

        return redirect()
            ->route('admin.marriages.index')
            ->with('success', 'Berkas N1-N4 berhasil diverifikasi.');
    }

    public function registerKua(
        Request $request,
        string $id,
        RegisterMarriageAtKuaAction $registerMarriage,
    ): RedirectResponse {
        $validated = $request->validate([
            'wedding_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $application = MarriageApplication::query()->findOrFail($id);
        $registerMarriage->execute($application, $request->user(), $validated['wedding_date']);

        return redirect()
            ->route('admin.marriages.index')
            ->with('success', 'Pendaftaran KUA dan jadwal akad berhasil dicatat.');
    }
}
