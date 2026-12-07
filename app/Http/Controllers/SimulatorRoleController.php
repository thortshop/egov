<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mengelola perpindahan peran simulator (Mode Warga vs Mode Petugas) di session.
 */
class SimulatorRoleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:warga,petugas'],
        ]);

        $request->session()->put('simulator_role', $validated['role']);

        if (
            $validated['role'] === 'warga'
            && (
                str_contains((string) url()->previous(), '/admin/applications')
                || str_contains((string) url()->previous(), '/admin/workflows')
            )
        ) {
            return redirect()->route('applications.create');
        }

        if ($validated['role'] === 'petugas' && str_contains((string) url()->previous(), '/applications/create')) {
            return redirect()->route('admin.applications.index');
        }

        return back();
    }
}
