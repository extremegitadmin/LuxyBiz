<?php

use App\Http\Controllers\PricingQuoteController;
use Illuminate\Support\Facades\Route;

// Public price answers for the website's booking page (no login: it only reads prices).
Route::get('pricing/currencies', [PricingQuoteController::class, 'currencies'])->middleware('throttle:60,1')->name('pricing.currencies');
Route::get('pricing/quote', [PricingQuoteController::class, 'quote'])->middleware('throttle:60,1')->name('pricing.quote');
