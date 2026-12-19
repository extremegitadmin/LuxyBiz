<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\TourPackage;
use App\Models\TourPackageTier;
use App\Services\Bookings\BookingEngine;
use App\Services\Currency\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public JSON for the website's booking page. The website must show exactly what this returns and never do its own sums
 * (client: one price rule, kept on the server).
 */
class PricingQuoteController extends Controller
{
    /** Countries/currencies for the dropdown. INR is the default (client). */
    public function currencies(ExchangeRateService $rates): JsonResponse
    {
        $list = [];
        foreach ((array) config('pricing.currencies') as $code => $c) {
            $list[] = ['code' => $code, 'name' => $c['name'], 'symbol' => $c['symbol'], 'country' => $c['country']];
        }

        return response()->json(['default' => config('pricing.default_currency'), 'airfare_note' => (string) config('pricing.airfare_note'), 'currencies' => $list])->header('Cache-Control', 'public, max-age=300');
    }

    public function quote(Request $request, BookingEngine $engine): JsonResponse
    {
        $data = $request->validate([
            'tour_id' => ['required', 'integer'],
            'departure_id' => ['required', 'integer'],
            'package_id' => ['required', 'integer'],
            'adults' => ['required', 'integer', 'min:1', 'max:50'],
            'children_ages' => ['nullable', 'array', 'max:50'],
            'children_ages.*' => ['required', 'integer', 'min:0', 'max:120'],
            'room_mode' => ['nullable', 'in:shared,private'],
            'booking_type' => ['nullable', 'in:single,couple,family,group'],
            'tier_id' => ['nullable', 'integer'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $tour = Tour::find($data['tour_id']);
        $departure = TourDeparture::find($data['departure_id']);
        $package = TourPackage::find($data['package_id']);
        if (! $tour || ! $departure || ! $package) {
            return response()->json(['ok' => false, 'error' => 'Choose a tour, a date and a package.'], 422);
        }

        try {
            $quote = $engine->quotePackage(
                $tour, $departure, $package, (int) $data['adults'], array_map('intval', $data['children_ages'] ?? []),
                $data['room_mode'] ?? 'shared', $data['currency'] ?? (string) config('pricing.default_currency', 'INR'), false, false,
                $data['booking_type'] ?? null, ! empty($data['tier_id']) ? TourPackageTier::query()->where('tour_package_id', $package->id)->find($data['tier_id']) : null,
            );
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $days = $engine->cutoffDays($tour);

        return response()->json([
            'ok' => true,
            'quote' => $quote->toArray(),
            // Shown at checkout (client): bookings are unlimited, but close a few days before the tour.
            'availability_note' => 'Booking for this departure is open until ' . $departure->departs_on->copy()->subDays($days)->format('d M Y') . ' (' . $days . ' ' . ($days === 1 ? 'day' : 'days') . ' before it starts).',
            // Checkout summary notes (client): airfare is excluded.
            'notes' => array_values(array_filter([
                (string) config('pricing.airfare_note'),
                ($quote->breakdown['hotel_charges_note'] ?? false) ? 'Children under 6 travel free; hotel charges may apply.' : null,
            ])),
            'show_room_toggle' => (bool) config('pricing.room_toggle_enabled', false) && (int) $data['adults'] >= (int) config('pricing.room_toggle_min_adults', 2),
        ])->header('Cache-Control', 'no-store');
    }
}
