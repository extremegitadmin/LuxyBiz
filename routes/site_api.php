<?php

use App\Http\Controllers\Site\SiteApiController;
use Illuminate\Support\Facades\Route;

// The website's LuxyBackendApi (see docs in FOR_HTML_DEVELOPER.md). Public, JSON, rate-limited. No login: bookings are
// found by reference + lead email, and a wrong pair looks like "not found".
Route::prefix('api/site')->name('site.')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->group(function () {
    Route::get('packages/{slug}/booking-rules', [SiteApiController::class, 'bookingRules'])->middleware('throttle:60,1,site_rules')->name('rules');
    Route::post('quote', [SiteApiController::class, 'quote'])->middleware('throttle:60,1,site_quote')->name('quote');
    Route::post('bookings', [SiteApiController::class, 'submit'])->middleware('throttle:10,1,site_submit')->name('submit');
    Route::post('bookings/details', [SiteApiController::class, 'details'])->middleware('throttle:20,1,site_details')->name('details');
    Route::post('bookings/cancellation-quote', [SiteApiController::class, 'cancellationQuote'])->middleware('throttle:20,1,site_cqt')->name('cancel.quote');
    Route::post('bookings/cancel', [SiteApiController::class, 'cancel'])->middleware('throttle:5,1,site_cancel')->name('cancel');
    Route::get('exchange-rates', [SiteApiController::class, 'exchangeRates'])->middleware('throttle:60,1,site_rates')->name('rates');
    Route::post('currency-preference', [SiteApiController::class, 'currencyPreference'])->middleware('throttle:30,1,site_cur')->name('currency');
});
