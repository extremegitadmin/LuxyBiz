<?php

use App\Http\Controllers\Admin\ReportController;
use Illuminate\Support\Facades\Route;

/*
| Reports menu. Loaded from routes/web.php with: require __DIR__ . '/admin/reports.php';
| The permission for each report (sales, finance, operations, customers) is checked in the controller.
*/
Route::prefix('admin/reports')->name('admin.reports.')->middleware(['auth', 'permission'])->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('{report}', [ReportController::class, 'show'])->name('show');
    Route::get('{report}/export', [ReportController::class, 'export'])->middleware('permission:admin.reports.export')->name('export');
});
