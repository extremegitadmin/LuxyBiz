<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\FulfillmentController;

use App\Http\Controllers\Admin\TourController;
use App\Http\Controllers\Admin\ObjectiveController;
use App\Http\Controllers\Admin\DepartureController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TourCategoryController;
use App\Http\Controllers\Admin\DepartureOperationsController;
use App\Http\Controllers\Admin\CustomizePackageController;
use App\Http\Controllers\Admin\PromocodeController;

// Redirect home to admin dashboard
//Route::redirect('/', '/admin/dashboard');

Route::prefix('admin')->name('admin.')->group(function () {

    // Guest routes
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.submit');
        Route::get('forgot-password', [PasswordController::class, 'showForgot'])->name('password.request');
        Route::post('forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    });

    // Authenticated routes
    Route::middleware(['auth', 'permission'])->group(function () {

        Route::get('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // User management
        Route::get('users', [UserController::class, 'index'])->middleware('permission:admin.users.view')->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->middleware('permission:admin.users.create')->name('users.create');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:admin.users.create')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:admin.users.edit')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:admin.users.edit')->name('users.update');
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->middleware('permission:admin.users.edit')->name('users.toggle');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:admin.users.delete')->name('users.destroy');

        // Role management
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:admin.roles.view')->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->middleware('permission:admin.roles.create')->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:admin.roles.create')->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:admin.roles.edit')->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:admin.roles.edit')->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:admin.roles.delete')->name('roles.destroy');

        // Insurance options (checkout step 3)
        Route::get('insurance', [InsuranceController::class, 'index'])->middleware('permission:admin.insurance.view')->name('insurance.index');
        Route::post('insurance', [InsuranceController::class, 'store'])->middleware('permission:admin.insurance.create')->name('insurance.store');
        Route::put('insurance/{option}', [InsuranceController::class, 'update'])->middleware('permission:admin.insurance.edit')->name('insurance.update')->whereNumber('option');
        Route::delete('insurance/{option}', [InsuranceController::class, 'destroy'])->middleware('permission:admin.insurance.delete')->name('insurance.destroy')->whereNumber('option');

        // Fulfillment
        Route::get('fulfillment', [FulfillmentController::class, 'index'])->name('fulfillment.index');
        Route::patch('fulfillment/traveler/{traveler}', [FulfillmentController::class, 'updateTraveler'])
            ->middleware('can:admin.fulfillment.edit')
            ->name('fulfillment.traveler');
        Route::get('fulfillment/manifest', [FulfillmentController::class, 'manifest'])->name('fulfillment.manifest');

        // Contact enquiries
        Route::get('contact-enquiries', [\App\Http\Controllers\Admin\ContactEnquiryController::class, 'index'])->middleware('permission:admin.contact.enquiries')->name('contact.enquiries.index');
        Route::get('contact-enquiries/{enquiry}', [\App\Http\Controllers\Admin\ContactEnquiryController::class, 'show'])->middleware('permission:admin.contact.enquiries')->name('contact.enquiries.show')->whereNumber('enquiry');

        //Customize
        Route::get('customize-enquiries', [\App\Http\Controllers\Admin\CustomizeEnquiryController::class, 'index'])->middleware('permission:admin.customize.enquiries')->name('customize.enquiries.index');
        Route::get('customize-enquiries/{enquiry}', [\App\Http\Controllers\Admin\CustomizeEnquiryController::class, 'show'])->middleware('permission:admin.customize.enquiries')->name('customize.enquiries.show')->whereNumber('enquiry');
        Route::get('customize', [CustomizePackageController::class, 'index'])->middleware('permission:admin.customize.view')->name('customize.index');
        Route::get('customize/create', [CustomizePackageController::class, 'create'])->middleware('permission:admin.customize.create')->name('customize.create');
        Route::post('customize', [CustomizePackageController::class, 'store'])->middleware('permission:admin.customize.create')->name('customize.store');
        Route::get('customize/{package}/edit', [CustomizePackageController::class, 'edit'])->middleware('permission:admin.customize.edit')->name('customize.edit')->whereNumber('package');
        Route::put('customize/{package}', [CustomizePackageController::class, 'update'])->middleware('permission:admin.customize.edit')->name('customize.update')->whereNumber('package');
        Route::patch('customize/{package}/toggle', [CustomizePackageController::class, 'toggle'])->middleware('permission:admin.customize.edit')->name('customize.toggle')->whereNumber('package');
        Route::delete('customize/{package}', [CustomizePackageController::class, 'destroy'])->middleware('permission:admin.customize.delete')->name('customize.destroy')->whereNumber('package');

        // Promocode 
        Route::get('promocode', [PromocodeController::class, 'index'])->middleware('permission:admin.promocode.view')->name('promocode.index');
        Route::post('promocode', [PromocodeController::class, 'store'])->middleware('permission:admin.promocode.create')->name('promocode.store');
        Route::put('promocode/{option}', [PromocodeController::class, 'update'])->middleware('permission:admin.promocode.edit')->name('promocode.update')->whereNumber('option');
        Route::delete('promocode/{option}', [PromocodeController::class, 'destroy'])->middleware('permission:admin.promocode.delete')->name('promocode.destroy')->whereNumber('option');
    });
});

// Additional route files
require __DIR__ . '/admin/bookings.php';
require __DIR__ . '/admin/payments.php';
require __DIR__ . '/admin/cancellations.php';
require __DIR__.'/admin/catalogue.php';
require __DIR__.'/admin/cms.php';
require __DIR__ . '/admin/documents.php';
require __DIR__ . '/admin/health.php';
require __DIR__ . '/admin/assisted.php';
require __DIR__ . '/site.php';
require __DIR__ . '/admin/customers.php';
require __DIR__ . '/admin/masters.php';
require __DIR__ . '/pricing.php';
require __DIR__ . '/tour.php';
require __DIR__ . '/admin/booking_status.php';
require __DIR__ . '/site_api.php';
require __DIR__ . '/admin/travel_masters.php';
require __DIR__ . '/admin/reports.php';