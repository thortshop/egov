<?php

namespace App\Http\Controllers;

use App\Modules\Organization\Queries\ListOrganizationsQuery;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller tipis untuk menyajikan daftar OPD Kabupaten Kuningan melalui Inertia.
 */
class OrganizationController extends Controller
{
    public function index(ListOrganizationsQuery $query): Response
    {
        return Inertia::render('Organizations/Index', [
            'organizations' => $query->execute(),
        ]);
    }
}
