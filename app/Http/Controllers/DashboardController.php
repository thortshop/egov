<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Queries\DashboardMetricsQuery;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller tipis untuk menyajikan Dashboard Observability simulator perizinan.
 */
class DashboardController extends Controller
{
    public function index(DashboardMetricsQuery $query): Response
    {
        return Inertia::render('Dashboard/Index', [
            'metrics' => $query->execute(),
        ]);
    }
}
