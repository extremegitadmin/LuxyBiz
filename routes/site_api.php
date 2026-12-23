<?php

use App\Http\Controllers\Site\SiteApiController;
use App\Http\Controllers\Site\SiteAccountController;
use App\Http\Controllers\Site\SiteAuthController;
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

    Route::post('bookings/pay', [SiteApiController::class, 'pay'])->middleware('throttle:10,1,site_pay')->name('pay');

    // Customer accounts (session). Sign-in and sign-up are slowed down per address.
    Route::get('me', [SiteAuthController::class, 'me'])->middleware('throttle:60,1,site_me')->name('me');
    Route::post('auth/register', [SiteAuthController::class, 'register'])->middleware('throttle:10,1,site_register')->name('auth.register');
    Route::post('auth/login', [SiteAuthController::class, 'login'])->middleware('throttle:10,1,site_login')->name('auth.login');
    Route::post('auth/logout', [SiteAuthController::class, 'logout'])->name('auth.logout');
    Route::post('auth/forgot', [SiteAuthController::class, 'forgot'])->middleware('throttle:5,1,site_forgot')->name('auth.forgot');
    Route::post('auth/reset', [SiteAuthController::class, 'reset'])->middleware('throttle:5,1,site_reset')->name('auth.reset');

    // The signed-in customer's own account (401 when not signed in).
    Route::middleware('auth')->group(function () {
        Route::post('account/profile', [SiteAccountController::class, 'profile'])->middleware('throttle:20,1,site_profile')->name('account.profile');
        Route::post('account/password', [SiteAccountController::class, 'password'])->middleware('throttle:5,1,site_password')->name('account.password');
        Route::post('documents', [SiteAccountController::class, 'upload'])->middleware('throttle:20,1,site_doc_up')->name('documents.upload');
        Route::get('documents/{id}/file', [SiteAccountController::class, 'download'])->whereNumber('id')->middleware('throttle:60,1,site_doc_dl')->name('documents.file');
        Route::delete('documents/{id}', [SiteAccountController::class, 'destroy'])->whereNumber('id')->name('documents.delete');
    });
});
