<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AdminDocumentController;
use App\Http\Controllers\AdminProcurementController;
use App\Http\Controllers\AdminTaxController;
use App\Http\Controllers\AdminWorkflowController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitizenApplicationController;
use App\Http\Controllers\CitizenTaxController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LicensingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\SimulationReportController;
use App\Http\Controllers\SimulatorControlController;
use App\Http\Controllers\SimulatorDataGeneratorController;
use App\Http\Controllers\SimulatorTimeTravelController;
use App\Http\Controllers\VendorProcurementController;
use App\Modules\Complaint\Http\Controllers\AdminComplaintController;
use App\Modules\Complaint\Http\Controllers\CitizenComplaintController;
use App\Modules\DataHub\Http\Controllers\AdminDatasetController;
use App\Modules\DataHub\Http\Controllers\OpdDatasetController;
use App\Modules\Marriage\Http\Controllers\AdminMarriageController;
use App\Modules\Marriage\Http\Controllers\CitizenMarriageController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [DashboardController::class, 'index'])
    ->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/about', function () {
    return Inertia::render('About');
})->name('about');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'store'])
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/organizations', [OrganizationController::class, 'index'])
    ->name('organizations.index');

Route::get('/licensing', [LicensingController::class, 'index'])
    ->name('licensing.index');

Route::middleware('auth')->group(function () {
    Route::post('/notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])
        ->whereUuid('id')
        ->name('notifications.mark-as-read');

    Route::get('/my-applications', [CitizenApplicationController::class, 'index'])
        ->name('my-applications.index');

    Route::get('/citizen/taxes', [CitizenTaxController::class, 'index'])
        ->name('citizen.taxes.index');

    Route::get('/citizen/complaints', [CitizenComplaintController::class, 'index'])
        ->name('citizen.complaints.index');

    Route::post('/citizen/complaints', [CitizenComplaintController::class, 'store'])
        ->name('citizen.complaints.store');

    Route::get('/citizen/marriages', [CitizenMarriageController::class, 'index'])
        ->name('citizen.marriages.index');

    Route::post('/citizen/marriages', [CitizenMarriageController::class, 'store'])
        ->name('citizen.marriages.store');

    Route::post('/citizen/taxes/{id}/pay', [CitizenTaxController::class, 'pay'])
        ->whereNumber('id')
        ->name('citizen.taxes.pay');

    Route::get('/applications/create', [ApplicationController::class, 'create'])
        ->name('applications.create');

    Route::post('/applications', [ApplicationController::class, 'store'])
        ->name('applications.store');

    Route::middleware('vendor')->group(function () {
        Route::get('/vendor/procurements', [VendorProcurementController::class, 'index'])
            ->name('vendor.procurements.index');

        Route::post('/vendor/procurements/{package}/bids', [VendorProcurementController::class, 'submitBid'])
            ->name('vendor.procurements.bids.store');
    });
});

Route::middleware(['auth', 'petugas'])->group(function () {
    Route::get('/opd/datasets', [OpdDatasetController::class, 'index'])
        ->name('opd.datasets.index');

    Route::post('/opd/datasets', [OpdDatasetController::class, 'store'])
        ->name('opd.datasets.store');

    Route::post('/opd/datasets/{dataset}/records', [OpdDatasetController::class, 'storeRecord'])
        ->whereNumber('dataset')
        ->name('opd.datasets.records.store');

    Route::get('/admin/datasets', [AdminDatasetController::class, 'index'])
        ->name('admin.datasets.index');

    Route::post('/admin/datasets/{dataset}/verify', [AdminDatasetController::class, 'verify'])
        ->whereNumber('dataset')
        ->name('admin.datasets.verify');

    Route::post('/admin/datasets/{dataset}/publish', [AdminDatasetController::class, 'publish'])
        ->whereNumber('dataset')
        ->name('admin.datasets.publish');

    Route::get('/admin/simulator', [SimulatorControlController::class, 'index'])
        ->name('admin.simulator.index');

    Route::post('/simulator/reset', [SimulatorControlController::class, 'reset'])
        ->name('simulator.reset');

    Route::get('/reports/simulation', [SimulationReportController::class, 'index'])
        ->name('reports.simulation');

    Route::post('/simulator/time-travel', [SimulatorTimeTravelController::class, 'update'])
        ->name('simulator.time-travel.update');

    Route::post('/simulator/generate-data', [SimulatorDataGeneratorController::class, 'store'])
        ->name('simulator.generate-data');

    Route::get('/admin/applications', [AdminApplicationController::class, 'index'])
        ->name('admin.applications.index');

    Route::post('/admin/applications/{application}/action', [AdminApplicationController::class, 'action'])
        ->name('admin.applications.action');

    Route::post('/admin/documents/{document}/verify', [AdminDocumentController::class, 'verify'])
        ->name('admin.documents.verify');

    Route::get('/admin/workflows', [AdminWorkflowController::class, 'index'])
        ->name('admin.workflows.index');

    Route::get('/admin/audit-logs', [AdminAuditLogController::class, 'index'])
        ->name('admin.audit-logs.index');

    Route::get('/admin/procurements', [AdminProcurementController::class, 'index'])
        ->name('admin.procurements.index');

    Route::get('/admin/taxes', [AdminTaxController::class, 'index'])
        ->name('admin.taxes.index');

    Route::get('/admin/complaints', [AdminComplaintController::class, 'index'])
        ->name('admin.complaints.index');

    Route::post('/admin/complaints/{id}/respond', [AdminComplaintController::class, 'respond'])
        ->whereUuid('id')
        ->name('admin.complaints.respond');

    Route::get('/admin/marriages', [AdminMarriageController::class, 'index'])
        ->name('admin.marriages.index');

    Route::post('/admin/marriages/{id}/verify-docs', [AdminMarriageController::class, 'verifyDocs'])
        ->whereUuid('id')
        ->name('admin.marriages.verify-docs');

    Route::post('/admin/marriages/{id}/register-kua', [AdminMarriageController::class, 'registerKua'])
        ->whereUuid('id')
        ->name('admin.marriages.register-kua');

    Route::post('/admin/taxes/bills', [AdminTaxController::class, 'store'])
        ->name('admin.taxes.bills.store');

    Route::post('/admin/procurements', [AdminProcurementController::class, 'store'])
        ->name('admin.procurements.store');

    Route::patch('/admin/procurements/{package}/status', [AdminProcurementController::class, 'updateStatus'])
        ->name('admin.procurements.status.update');

    Route::patch('/admin/procurements/{package}/specifications', [AdminProcurementController::class, 'updateSpecifications'])
        ->name('admin.procurements.specifications.update');

    Route::patch('/admin/workflows/{workflowStep}/sla', [AdminWorkflowController::class, 'updateSla'])
        ->name('admin.workflows.sla.update');

    Route::post('/admin/workflows/{service}/steps', [AdminWorkflowController::class, 'storeStep'])
        ->name('admin.workflows.steps.store');

    Route::delete('/admin/workflows/{workflowStep}', [AdminWorkflowController::class, 'destroy'])
        ->name('admin.workflows.steps.destroy');
});
