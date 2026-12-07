<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LicensingController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\SimulatorRoleController;
use App\Http\Controllers\SimulatorTimeTravelController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [DashboardController::class, 'index'])
    ->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/about', function () {
    return Inertia::render('About');
})->name('about');

Route::post('/simulator/role', [SimulatorRoleController::class, 'update'])
    ->name('simulator.role.update');

Route::post('/simulator/time-travel', [SimulatorTimeTravelController::class, 'update'])
    ->name('simulator.time-travel.update');

Route::get('/organizations', [OrganizationController::class, 'index'])
    ->name('organizations.index');

Route::get('/licensing', [LicensingController::class, 'index'])
    ->name('licensing.index');

Route::get('/applications/create', [ApplicationController::class, 'create'])
    ->name('applications.create');

Route::post('/applications', [ApplicationController::class, 'store'])
    ->name('applications.store');

Route::get('/admin/applications', [AdminApplicationController::class, 'index'])
    ->name('admin.applications.index');

Route::post('/admin/applications/{application}/action', [AdminApplicationController::class, 'action'])
    ->name('admin.applications.action');
