<?php

use App\Http\Controllers\ExportController;
use App\Livewire\Audit\ImportAuditPage;
use App\Livewire\Dashboard;
use App\Livewire\Delivery\DeliveryForm;
use App\Livewire\Delivery\DeliveryList;
use App\Livewire\Production\ProductionForm;
use App\Livewire\Production\ProductionList;
use App\Livewire\Projects\ProjectMappingPage;
use App\Livewire\Reports\ReportsPage;
use App\Livewire\Stock\StockPage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // Production Routes
    Route::get('/production', ProductionList::class)->name('production.index');
    Route::get('/production/create', ProductionForm::class)->name('production.create');
    Route::get('/production/{id}/edit', ProductionForm::class)->name('production.edit');

    // Delivery Routes
    Route::get('/deliveries', DeliveryList::class)->name('deliveries.index');
    Route::get('/deliveries/create', DeliveryForm::class)->name('deliveries.create');
    Route::get('/deliveries/{id}/edit', DeliveryForm::class)->name('deliveries.edit');

    // Stock & Inventory
    Route::get('/stock', StockPage::class)->name('stock.index');

    // Reports & Analytics
    Route::get('/reports', ReportsPage::class)->name('reports.index');

    // Project Name Normalization / Mapping
    Route::get('/projects/mapping', ProjectMappingPage::class)->name('projects.mapping');

    // Excel Import Audit & Verification
    Route::get('/audit/import', ImportAuditPage::class)->name('audit.import');

    // Excel Export Endpoints
    Route::prefix('export')->group(function () {
        Route::get('/monthly-summary', [ExportController::class, 'monthlySummary'])->name('export.monthly');
        Route::get('/project-deliveries', [ExportController::class, 'projectDeliveries'])->name('export.project-deliveries');
        Route::get('/demand-vs-delivered', [ExportController::class, 'demandVsDelivered'])->name('export.demand');
        Route::get('/stock-summary', [ExportController::class, 'stockSummary'])->name('export.stock');
    });

    Route::view('profile', 'profile')->name('profile');
});

require __DIR__.'/auth.php';
