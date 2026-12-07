<?php

namespace App\Http\Controllers;

use Database\Seeders\HistoricalDataSeeder;
use Illuminate\Http\RedirectResponse;

/**
 * Menambahkan data historis sintetis ke simulator untuk Mode Petugas.
 */
class SimulatorDataGeneratorController extends Controller
{
    public function store(): RedirectResponse
    {
        app(HistoricalDataSeeder::class)->run();

        return back()->with('success', '50 data pengajuan simulasi berhasil dibuat.');
    }
}
