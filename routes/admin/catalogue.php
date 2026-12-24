<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\TourController;
use App\Http\Controllers\Admin\ObjectiveController;
use App\Http\Controllers\Admin\DepartureController;
use App\Http\Controllers\Admin\TourCategoryController;
use App\Http\Controllers\Admin\DepartureOperationsController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Livewire\Admin\Tours\Packages\Index as PackageIndex;
use App\Livewire\Admin\Tours\Packages\Form as PackageForm;
use App\Http\Controllers\Admin\WellnessDurationController;
use App\Http\Controllers\Admin\DepartureSummaryController;
Route::prefix('admin')->name('admin.')->group(function () {


    // Tour Categories
    Route::get('tour-categories', [TourCategoryController::class, 'index'])
        ->name('tour-categories.index');

    Route::middleware('can:admin.tour-categories.create')->group(function () {
        Route::get('tour-categories/create', [TourCategoryController::class, 'create'])
            ->name('tour-categories.create');
        Route::post('tour-categories', [TourCategoryController::class, 'store'])
            ->name('tour-categories.store');
    });

    Route::middleware('can:admin.tour-categories.edit')->group(function () {
        Route::get('tour-categories/{category}/edit', [TourCategoryController::class, 'edit'])
            ->name('tour-categories.edit');
        Route::put('tour-categories/{category}', [TourCategoryController::class, 'update'])
            ->name('tour-categories.update');
    });

    Route::middleware('can:admin.tour-categories.destroy')->group(function () {
        Route::delete('tour-categories/{category}', [TourCategoryController::class, 'destroy'])
            ->name('tour-categories.destroy');
    });

    // Tour management.
    // Route::resource('tours', TourController::class)->except(['show']); 
    // Route::get('tours/{tour}/preview', [TourController::class, 'preview'])->name('tours.preview');
    // Route::post('tours/{tour}/duplicate', [TourController::class, 'duplicate'])->name('tours.duplicate');
    // Route::patch('tours/{tour}/publish', [TourController::class, 'togglePublish'])->name('tours.publish');
    // Route::delete('tours/{tour}/permanent-delete',[TourController::class, 'permanentDelete'])->name('tours.permanent-delete');
    
    // Itinerary CRUD.
    Route::get('tours/{tour}/itinerary', [TourController::class, 'itinerary'])->name('tours.itinerary');
    Route::post('tours/{tour}/itinerary', [TourController::class, 'storeDay'])->name('tours.itinerary.store');
    Route::put('tours/{tour}/itinerary/{day}', [TourController::class, 'updateDay'])->name('tours.itinerary.update');
    Route::delete('tours/{tour}/itinerary/{day}', [TourController::class, 'destroyDay'])->name('tours.itinerary.destroy');

    // Gallery image deletion.
    Route::delete('tours/{tour}/gallery/{image}', [TourController::class, 'destroyGalleryImage'])
        ->name('tours.gallery.destroy');

    // Objectives
    // Objectives - View
    Route::get('objectives', [ObjectiveController::class, 'index'])
        ->name('objectives.index');

    // Objectives - Create
    Route::post('objectives', [ObjectiveController::class, 'store'])
        ->middleware('can:admin.objectives.create')
        ->name('objectives.store');

    // Objectives - Edit / Rename
    Route::put('objectives/{objective}', [ObjectiveController::class, 'update'])
        ->middleware('can:admin.objectives.edit')
        ->name('objectives.update');

    // Objectives - Delete
    Route::delete('objectives/{objective}', [ObjectiveController::class, 'destroy'])
        ->middleware('can:admin.objectives.destroy')
        ->name('objectives.destroy');

    // Tour Packages - Livewire listing page.
    Route::get('tours/{tour}/packages', PackageIndex::class)
        ->name('tours.packages.index');

    // Existing package CRUD operations.
    Route::prefix('tours/{tour}/packages')
        ->name('tours.packages.')
        ->controller(TourPackageController::class)
        ->group(function () {

        // Add/Edit package pages - Livewire
        Route::get('/create', PackageForm::class)->name('create');
        Route::get('/{package}/edit', PackageForm::class)->name('edit');

            // Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');

            // Route::get('/{package}/edit', 'edit')->name('edit');
            Route::put('/{package}', 'update')->name('update');
            Route::delete('/{package}', 'destroy')->name('destroy');
        });

    // Departures
    Route::prefix('departures')->name('departures.')->controller(DepartureSummaryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{package}/bookings', 'bookings')->name('bookings');
    });

    
    Route::resource('wellness-durations', WellnessDurationController::class)
    ->except(['show']);
});