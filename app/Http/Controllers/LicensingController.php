<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Queries\ListLicensingServicesQuery;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller tipis untuk menyajikan katalog layanan perizinan dan SOP melalui Inertia.
 */
class LicensingController extends Controller
{
    public function index(ListLicensingServicesQuery $query): Response
    {
        return Inertia::render('Licensing/Index', [
            'services' => $query->execute(),
        ]);
    }
}
