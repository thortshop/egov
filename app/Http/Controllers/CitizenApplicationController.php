<?php

namespace App\Http\Controllers;

use App\Modules\Licensing\Queries\ListCitizenApplicationsQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CitizenApplicationController extends Controller
{
    public function index(Request $request, ListCitizenApplicationsQuery $query): Response
    {
        return Inertia::render('Citizen/Applications/Index', [
            'applications' => $query->applications($request->user()->nik),
        ]);
    }
}
