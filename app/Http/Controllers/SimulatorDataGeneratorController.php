<?php

namespace App\Http\Controllers;

use Database\Seeders\HistoricalDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Menambahkan data historis sintetis ke simulator untuk Mode Petugas.
 */
class SimulatorDataGeneratorController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->session()->get('simulator_role') === 'petugas', 403);

        app(HistoricalDataSeeder::class)->run();

        return back()->with('success', '50 data pengajuan simulasi berhasil dibuat.');
    }
}
