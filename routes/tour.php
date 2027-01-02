<?php

use App\Http\Controllers\Admin\TourCategoryController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Http\Controllers\Admin\TourPackageTransferController;
use App\Http\Controllers\Admin\TourSubcategoryController;
use App\Http\Controllers\Admin\TourController;
use Illuminate\Support\Facades\Route;

// Public: tier prices (tier price + season price) for a travel date, currency and traveller count
// Route::get('/tour-package-prices/{package}', [TourPackageController::class, 'prices'])
//     ->name('tour-packages.prices');
// Route::get('/tour-categories/{category}/subcategories',[TourCategoryController::class, 'subcategories'])->name('admin.tour-categories.subcategories');


// Admin
Route::prefix('admin')->name('admin.')->group(function () {
    // ================= TOUR SUBCATEGORIES =================

    Route::get('tour-subcategories', [TourSubcategoryController::class, 'index'])
        ->name('tour-subcategories.index');

    Route::middleware('can:admin.tour-subcategories.create')->group(function () {
        Route::get('tour-subcategories/create', [TourSubcategoryController::class, 'create'])
            ->name('tour-subcategories.create');

        Route::post('tour-subcategories', [TourSubcategoryController::class, 'store'])
            ->name('tour-subcategories.store');
    });

    Route::middleware('can:admin.tour-subcategories.edit')->group(function () {
        Route::get('tour-subcategories/{subcategory}/edit', [TourSubcategoryController::class, 'edit'])
            ->name('tour-subcategories.edit');

        Route::put('tour-subcategories/{subcategory}', [TourSubcategoryController::class, 'update'])
            ->name('tour-subcategories.update');
    });

    Route::delete('tour-subcategories/{subcategory}', [TourSubcategoryController::class, 'destroy'])
        ->middleware('can:admin.tour-subcategories.destroy')
        ->name('tour-subcategories.destroy');

    Route::get('tour-categories/{category}/subcategories', [TourSubcategoryController::class, 'byCategory'])
        ->name('tour-categories.subcategories');


    // ================= TOUR PACKAGES =================

    Route::get('tour-packages', [TourPackageController::class, 'index'])
        ->name('tour-packages.index');

    // Export / import (import can create and overwrite, so it needs both permissions)
    Route::get('tour-packages/export', [TourPackageTransferController::class, 'export'])
        ->middleware('can:admin.tour-packages.edit')
        ->name('tour-packages.export');

    Route::get('tour-packages/template', [TourPackageTransferController::class, 'template'])
        ->middleware('can:admin.tour-packages.create')
        ->name('tour-packages.template');

    Route::post('tour-packages/import', [TourPackageTransferController::class, 'import'])
        ->middleware(['can:admin.tour-packages.create', 'can:admin.tour-packages.edit'])
        ->name('tour-packages.import');

    Route::middleware('can:admin.tour-packages.create')->group(function () {
        Route::get('tour-packages/create', [TourPackageController::class, 'create'])
            ->name('tour-packages.create');

        Route::post('tour-packages', [TourPackageController::class, 'store'])
            ->name('tour-packages.store');
    });

    Route::middleware('can:admin.tour-packages.edit')->group(function () {
        Route::get('tour-packages/{package}/edit', [TourPackageController::class, 'edit'])
            ->name('tour-packages.edit');

        Route::put('tour-packages/{package}', [TourPackageController::class, 'update'])
            ->name('tour-packages.update');
    });

    Route::delete('tour-packages/{package}', [TourPackageController::class, 'destroy'])
        ->middleware('can:admin.tour-packages.destroy')
        ->name('tour-packages.destroy');

    Route::post('tour-packages/{package}/publish', [TourPackageController::class, 'publish'])
        ->middleware('can:admin.tour-packages.publish')
        ->name('tour-packages.publish');

    Route::post('tour-packages/{package}/move-to-draft', [TourPackageController::class, 'moveToDraft'])
        ->middleware('can:admin.tour-packages.move-to-draft')
        ->name('tour-packages.move-to-draft');
});

