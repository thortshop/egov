<?php

use App\Http\Controllers\LicensingController;
use App\Http\Controllers\OrganizationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home');
})->name('home');

Route::get('/organizations', [OrganizationController::class, 'index'])
    ->name('organizations.index');

Route::get('/licensing', [LicensingController::class, 'index'])
    ->name('licensing.index');
