<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Actions\VerifyApplicationDocumentAction;
use App\Modules\Licensing\Models\ApplicationDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminDocumentController extends Controller
{
    public function verify(
        Request $request,
        ApplicationDocument $document,
        VerifyApplicationDocumentAction $action,
    ): RedirectResponse {
        $action->execute($document, $request->user());

        return redirect()
            ->route('admin.applications.index')
            ->with('success', 'Berkas persyaratan berhasil diverifikasi.');
    }
}
