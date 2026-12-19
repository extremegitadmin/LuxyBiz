<?php

use App\Http\Controllers\Admin\HealthIntakeMasterController;
use App\Http\Controllers\Admin\TravelCategoryController;
use Illuminate\Support\Facades\Route;

/* Travel categories master and Health & intake master. Loaded from routes/web.php with: require __DIR__ . '/admin/travel_masters.php'; */
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('travel-categories', [TravelCategoryController::class, 'index'])->middleware('permission:admin.travel_categories.view')->name('travel-categories.index');
    Route::post('travel-categories', [TravelCategoryController::class, 'store'])->middleware('permission:admin.travel_categories.create')->name('travel-categories.store');
    Route::put('travel-categories/{travelCategory}', [TravelCategoryController::class, 'update'])->middleware('permission:admin.travel_categories.edit')->name('travel-categories.update')->whereNumber('travelCategory');
    Route::delete('travel-categories/{travelCategory}', [TravelCategoryController::class, 'destroy'])->middleware('permission:admin.travel_categories.delete')->name('travel-categories.destroy')->whereNumber('travelCategory');

    Route::get('health-intake-master', [HealthIntakeMasterController::class, 'edit'])->middleware('permission:admin.health_intake_master.view')->name('health-intake-master.edit');
    Route::put('health-intake-master', [HealthIntakeMasterController::class, 'update'])->middleware('permission:admin.health_intake_master.edit')->name('health-intake-master.update');
});
