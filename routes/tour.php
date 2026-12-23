<?php

use App\Http\Controllers\Admin\TourCategoryController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Http\Controllers\Admin\TourSubcategoryController;
use App\Http\Controllers\Admin\TourController;
use Illuminate\Support\Facades\Route;

// (A stray 'dashboard' route was here. It hid the customer dashboard in routes/site.php and called a method that does not exist. The admin dashboard is admin/dashboard in routes/web.php.)

// Public pages
Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/tours/{package:slug}', [TourController::class, 'show'])->name('tours.show');

// Public: tier prices (tier price + season price) for a travel date, currency and traveller count
Route::get('/tour-package-prices/{package}', [TourPackageController::class, 'prices'])
    ->name('tour-packages.prices');
Route::get('/tour-categories/{category}/subcategories',
    [TourCategoryController::class, 'subcategories']
)->name('admin.tour-categories.subcategories');
// Admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('tour-categories/{category}/subcategories', [TourSubcategoryController::class, 'byCategory'])
        ->name('tour-categories.subcategories');

    Route::resource('tour-categories', TourCategoryController::class)
        ->except('show')
        ->parameters(['tour-categories' => 'category']);

    Route::resource('tour-subcategories', TourSubcategoryController::class)
        ->except('show')
        ->parameters(['tour-subcategories' => 'subcategory']);

    Route::resource('tour-packages', TourPackageController::class)
        ->except('show')
        ->parameters(['tour-packages' => 'package']);

    Route::post('tour-packages/{package}/publish',
        [TourPackageController::class, 'publish']
    )->name('tour-packages.publish');

    Route::post('tour-packages/{package}/move-to-draft',
        [TourPackageController::class, 'moveToDraft']
    )->name('tour-packages.move-to-draft');
});
