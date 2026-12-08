<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Services\SimulatorClock;
use App\Modules\System\Actions\ResetSimulationAction;
use Database\Seeders\LicensingSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SimulatorControlController extends Controller
{
    public function index(SimulatorClock $clock): Response
    {
        return Inertia::render('Admin/Simulator/Index', [
            'simulationDate' => $clock->payload(),
            'applicationCount' => Application::query()->count(),
        ]);
    }

    public function reset(
        Request $request,
        ResetSimulationAction $resetSimulation,
        SimulatorClock $clock,
        LicensingSeeder $licensingSeeder,
    ): RedirectResponse {
        $request->validate([
            'confirmation' => ['required', 'string', 'in:RESET'],
        ]);

        $resetSimulation->execute($clock, $licensingSeeder);

        return redirect()
            ->route('admin.simulator.index')
            ->with('success', 'Seluruh data simulasi berhasil direset ke kondisi awal.');
    }
}
