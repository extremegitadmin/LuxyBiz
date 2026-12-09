<?php

return [
    // All package, tier and season prices are stored in this currency.
    'base_currency' => env('TOUR_BASE_CURRENCY', 'INR'),

    // Currencies offered on the website (the base currency is always available).
    'currencies' => ['INR', 'USD', 'EUR', 'GBP', 'AED', 'AUD'],

    // Daily rates source ({base} is replaced). Any API that returns {"result":"success","rates":{...}} works.
    'rates_url' => env('TOUR_RATES_URL', 'https://open.er-api.com/v6/latest/{base}'),
];
