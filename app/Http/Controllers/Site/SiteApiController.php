<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Currency\ExchangeRateService;
use App\Services\Site\SiteBookingService;
use App\Services\Site\SiteCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON for the website's LuxyBackendApi (js/luxy-api.js). Public and rate-limited; every answer is `no-store`.
 * A booking is looked up by its reference AND the lead traveller's email, and a wrong pair gets the same 404 as "no such booking".
 */
class SiteApiController extends Controller
{
    public function bookingRules(string $slug, SiteBookingService $site): JsonResponse
    {
        $package = $site->package($slug);

        return $package ? $this->json($site->rules($package)) : $this->notFound();
    }

    public function quote(Request $request, SiteBookingService $site): JsonResponse
    {
        $in = $request->validate([
            'packageId' => ['required', 'string', 'max:160'], 'tier' => ['nullable', 'string', 'max:40'],
            'startDate' => ['required', 'date_format:Y-m-d'], 'endDate' => ['nullable', 'date_format:Y-m-d'],
            'currency' => ['nullable', 'string', 'size:3'], 'promoCode' => ['nullable', 'string', 'max:40'],
            'travellers' => ['required', 'array'], 'travellers.adults' => ['required', 'integer', 'min:1', 'max:50'],
            'travellers.children' => ['nullable', 'integer', 'min:0', 'max:50'],
            'travellers.childAges' => ['nullable', 'array', 'max:50'], 'travellers.childAges.*' => ['nullable', 'integer', 'min:0', 'max:120'],
            'travellers.accommodationMode' => ['nullable', 'string', 'max:20'], 'travellers.travellerType' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->json($site->quote($in));
    }

    public function submit(Request $request, SiteBookingService $site): JsonResponse
    {
        $in = $request->validate([
            'quoteId' => ['required', 'string', 'max:2000'],
            'contact' => ['required', 'array'], 'contact.name' => ['required', 'string', 'max:140'], 'contact.email' => ['required', 'email:rfc', 'max:190'],
            'contact.phone' => ['nullable', 'string', 'max:30'],
            'travellers' => ['required', 'array'], 'travellers.details' => ['nullable', 'array', 'max:50'],
            'travellers.details.*.name' => ['nullable', 'string', 'max:140'], 'travellers.details.*.type' => ['nullable', 'in:adult,child'],
            'notes' => ['nullable', 'string', 'max:1500'], 'healthIntake' => ['nullable', 'string', 'max:1500'],
            'healthIssues' => ['nullable', 'array', 'max:50'], 'healthIssues.*' => ['integer'],
        ]);
        $user = $request->user();
        $signedIn = $user && \App\Services\Bookings\CustomerDirectory::isCustomer($user) ? $user : null;
        $result = $site->submit($in, $signedIn);

        return $this->json($result, $result['accepted'] ? 201 : 422);
    }

    /** Start the online payment (Razorpay hosted page) for a booking, found by reference + lead email. */
    public function pay(Request $request, SiteBookingService $site): JsonResponse
    {
        $b = $this->booking($request, $site);
        if (! $b) {
            return $this->notFound();
        }
        $r = $site->pay($b);

        return $this->json($r, $r['ok'] ? 200 : 422);
    }

    public function details(Request $request, SiteBookingService $site): JsonResponse
    {
        $b = $this->booking($request, $site);

        return $b ? $this->json($site->details($b)) : $this->notFound();
    }

    public function cancellationQuote(Request $request, SiteBookingService $site, SiteCancellationService $cancel): JsonResponse
    {
        $b = $this->booking($request, $site);

        return $b ? $this->json($cancel->quote($b)) : $this->notFound();
    }

    public function cancel(Request $request, SiteBookingService $site, SiteCancellationService $cancel): JsonResponse
    {
        $b = $this->booking($request, $site);
        if (! $b) {
            return $this->notFound();
        }
        $in = $request->validate(['quoteId' => ['required', 'string', 'max:2000'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $result = $cancel->request($b, $in['quoteId'], $in['reason'] ?? null);

        return $this->json($result, $result['accepted'] ? 201 : 422);
    }

    public function exchangeRates(ExchangeRateService $rates): JsonResponse
    {
        $out = ['INR' => 1.0];
        $date = null;
        foreach ($rates->currencies() as $code) {
            if ($code === 'INR') {
                continue;
            }
            try {
                $r = $rates->rateFor($code);
                $out[$code] = $r['rate'];
                $date = max((string) $date, (string) $r['rate_date']);
            } catch (\Throwable) {
                // a currency without any saved rate is left out, so the site never shows a made-up price
            }
        }

        return $this->json(['base' => 'INR', 'rates' => $out, 'date' => $date ?: null]);
    }

    /** The site keeps the visitor's choice itself; the server only checks it is a listed country and currency. */
    public function currencyPreference(Request $request): JsonResponse
    {
        $in = $request->validate(['country' => ['nullable', 'string', 'size:2'], 'currency' => ['required', 'string', 'size:3']]);
        $currency = strtoupper($in['currency']);
        if (! array_key_exists($currency, (array) config('pricing.currencies'))) {
            return $this->json(['saved' => false, 'message' => 'This currency is not available.'], 422);
        }

        return $this->json(['saved' => true, 'country' => strtoupper((string) ($in['country'] ?? '')), 'currency' => $currency]);
    }

    private function booking(Request $request, SiteBookingService $site)
    {
        $in = $request->validate(['bookingReference' => ['required', 'string', 'max:40'], 'email' => ['required', 'email:rfc', 'max:190']]);

        return $site->find($in['bookingReference'], $in['email']);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store');
    }

    private function notFound(): JsonResponse
    {
        return $this->json(['message' => 'We could not find that.'], 404);
    }
}
