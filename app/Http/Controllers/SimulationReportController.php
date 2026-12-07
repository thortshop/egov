<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Queries\DashboardMetricsQuery;
use Inertia\Inertia;
use Inertia\Response;

class SimulationReportController extends Controller
{
    public function index(DashboardMetricsQuery $query): Response
    {
        return Inertia::render('Reports/Simulation', [
            'metrics' => $query->execute(),
        ]);
    }
}
