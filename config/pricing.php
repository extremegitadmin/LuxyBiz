<?php

/**
 * Pricing and currency rules from the client's Requirements Specification.
 * Prices are entered in INR only. The customer sees (and pays) in their own currency, converted with a saved daily rate.
 * Values marked PLACEHOLDER are waiting for the client's answer.
 */
return [
    // Currencies a customer can choose (all with 2 decimals, which Razorpay and our payment checks assume).
    // PLACEHOLDER: ask the client which countries/currencies they sell to, and confirm each is on Razorpay's supported list.
    'currencies' => [
        'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'country' => 'India'],
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'country' => 'United States'],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'country' => 'Europe'],
        'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'country' => 'United Kingdom'],
        'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'country' => 'Australia'],
        'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$', 'country' => 'Canada'],
        'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'country' => 'Singapore'],
        'AED' => ['name' => 'UAE Dirham', 'symbol' => 'AED', 'country' => 'United Arab Emirates'],
    ],

    // Shown first in the country dropdown (client review: INR is the default).
    'default_currency' => env('PRICING_DEFAULT_CURRENCY', 'INR'),

    // Shown in the checkout summary and on package pages (client: airfare is not included).
    'airfare_note' => 'Airfare is excluded.',

    // Live rates: free Frankfurter API (no key). Rates are saved in the database; a saved rate older than this is refreshed
    // on use, and if the API is down the last saved rate is used (client: "fall back to the last saved rate").
    'rates_url' => env('PRICING_RATES_URL', 'https://api.frankfurter.dev/v1/latest'),
    'rates_refresh_hours' => (int) env('PRICING_RATES_REFRESH_HOURS', 12),
    'rates_timeout_seconds' => (int) env('PRICING_RATES_TIMEOUT', 8),
    // A rate older than this many days is flagged "old" to staff (it is still used).
    'rates_old_after_days' => (int) env('PRICING_RATES_OLD_AFTER_DAYS', 3),

    // Traveller prices by age on the travel start date (client, Dec 2026):
    // under 6 free (hotel charges may apply), 6 to 12 get a discount on the adult price, 13 and older pay the adult price.
    'child_free_under_age' => (int) env('PRICING_CHILD_FREE_UNDER_AGE', 6),
    'child_discount_up_to_age' => (int) env('PRICING_CHILD_DISCOUNT_UP_TO_AGE', 12),
    'child_discount_percent' => (float) env('PRICING_CHILD_DISCOUNT_PERCENT', 30),
    // Anyone older than this is entered as an adult.
    'max_child_age' => 17,

    // Traveller types (same limits as the website's traveller-type.js; more than the group maximum: contact support).
    // Family 2 to 4 travellers, Group 3 to 6. PLACEHOLDER for the group discount: ask the client.
    'family_min_travelers' => 2,
    'family_max_travelers' => 4,
    'group_min_travelers' => (int) env('PRICING_GROUP_MIN', 3),
    'group_max_travelers' => (int) env('PRICING_GROUP_MAX', 6),
    'group_discount_percent' => (float) env('PRICING_GROUP_DISCOUNT', 0),

    // Rooms no longer change the price (couple = adult price x 2), so the website needs no shared/private toggle.
    // The shared/private room toggle only appears from this many adults. Kept for the day the client brings it back.
    'room_toggle_min_adults' => 2,
    'room_toggle_enabled' => false,
];
