<?php

use App\Http\Controllers\Admin\BookingStatusController;
use Illuminate\Support\Facades\Route;

/*
| Booking status steps and confirmation of each arrangement (hotel, taxi, houseboat, Ayurveda).
| Loaded from routes/web.php with: require __DIR__ . '/admin/booking_status.php';
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission'])->group(function () {
    Route::post('bookings/{booking}/status', [BookingStatusController::class, 'setStatus'])
        ->middleware('permission:admin.bookings.confirm')->name('bookings.status')->whereNumber('booking');
    Route::post('bookings/{booking}/services', [BookingStatusController::class, 'storeService'])
        ->middleware('permission:admin.bookings.confirm')->name('bookings.services.store')->whereNumber('booking');
    Route::put('bookings/{booking}/services/{service}', [BookingStatusController::class, 'updateService'])
        ->middleware('permission:admin.bookings.confirm')->name('bookings.services.update')->whereNumber('booking')->whereNumber('service');
    Route::delete('bookings/{booking}/services/{service}', [BookingStatusController::class, 'destroyService'])
        ->middleware('permission:admin.bookings.confirm')->name('bookings.services.destroy')->whereNumber('booking')->whereNumber('service');
});
