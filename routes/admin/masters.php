<?php

use App\Http\Controllers\Admin\GstRateController;
use App\Http\Controllers\Admin\RoomTypeController;
use Illuminate\Support\Facades\Route;

/* Room type master and GST master. Loaded from routes/web.php with: require __DIR__ . '/admin/masters.php'; */
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('room-types', [RoomTypeController::class, 'index'])->middleware('permission:admin.room_types.view')->name('room-types.index');
    Route::post('room-types', [RoomTypeController::class, 'store'])->middleware('permission:admin.room_types.create')->name('room-types.store');
    Route::put('room-types/{roomType}', [RoomTypeController::class, 'update'])->middleware('permission:admin.room_types.edit')->name('room-types.update')->whereNumber('roomType');
    Route::delete('room-types/{roomType}', [RoomTypeController::class, 'destroy'])->middleware('permission:admin.room_types.delete')->name('room-types.destroy')->whereNumber('roomType');

    Route::get('gst-rates', [GstRateController::class, 'index'])->middleware('permission:admin.gst_rates.view')->name('gst-rates.index');
    Route::post('gst-rates', [GstRateController::class, 'store'])->middleware('permission:admin.gst_rates.create')->name('gst-rates.store');
    Route::put('gst-rates/{gstRate}', [GstRateController::class, 'update'])->middleware('permission:admin.gst_rates.edit')->name('gst-rates.update')->whereNumber('gstRate');
    Route::delete('gst-rates/{gstRate}', [GstRateController::class, 'destroy'])->middleware('permission:admin.gst_rates.delete')->name('gst-rates.destroy')->whereNumber('gstRate');
});
