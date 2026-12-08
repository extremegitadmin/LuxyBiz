<?php

namespace App\Services\Currency;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Converts INR prices into the customer's currency.
 *  - Rates come from the free Frankfurter API and are saved in the database (that is the cache).
 *  - A saved rate is used until it is older than pricing.rates_refresh_hours, then refreshed.
 *  - If the API cannot be reached, the last saved rate is used (and marked stale).
 *  - Every booking saves the rate it was priced with, so old bookings never change.
 */
class ExchangeRateService
{
    /** @return list<string> */
    public function currencies(): array
    {
        return array_keys((array) config('pricing.currencies'));
    }

    public function isSupported(string $currency): bool
    {
        return in_array(strtoupper($currency), $this->currencies(), true);
    }

    /**
     * The rate to use now: 1 INR in $currency.
     *
     * @return array{rate: float, rate_date: ?string, fetched_at: ?Carbon, stale: bool, old: bool}
     *
     * @throws \DomainException  no saved rate and the API is down
     */
    public function rateFor(string $currency): array
    {
        $currency = strtoupper($currency);
        if (! $this->isSupported($currency)) {
            throw new \DomainException('We cannot take payments in ' . $currency . ' yet.');
        }
        if ($currency === 'INR') {
            return ['rate' => 1.0, 'rate_date' => null, 'fetched_at' => null, 'stale' => false, 'old' => false];
        }

        $row = ExchangeRate::query()->where('currency', $currency)->first();
        $fresh = $row && $row->fetched_at && $row->fetched_at->gt(now()->subHours(max(1, (int) config('pricing.rates_refresh_hours'))));

        if (! $fresh) {
            $this->refresh();   // best effort: on failure the saved row (if any) stays
            $row = ExchangeRate::query()->where('currency', $currency)->first();
            $fresh = $row && $row->fetched_at && $row->fetched_at->gt(now()->subHours(max(1, (int) config('pricing.rates_refresh_hours'))));
        }

        if (! $row) {
            throw new \DomainException('The exchange rate for ' . $currency . ' is not available right now. Please try again shortly.');
        }

        return [
            'rate' => (float) $row->rate,
            'rate_date' => $row->rate_date?->toDateString(),
            'fetched_at' => $row->fetched_at,
            'stale' => ! $fresh,
            'old' => $row->fetched_at === null || $row->fetched_at->lt(now()->subDays(max(1, (int) config('pricing.rates_old_after_days')))),
        ];
    }

    /**
     * Fetch all supported currencies in one call and save them. Never throws: returns how many rates were saved.
     * On any failure nothing is overwritten, so the last saved rates keep working.
     */
    public function refresh(): int
    {
        $symbols = array_values(array_diff($this->currencies(), ['INR']));
        if ($symbols === []) {
            return 0;
        }

        try {
            $response = Http::timeout(max(1, (int) config('pricing.rates_timeout_seconds')))
                ->acceptJson()
                ->get((string) config('pricing.rates_url'), ['base' => 'INR', 'symbols' => implode(',', $symbols)]);

            if (! $response->successful()) {
                Log::warning('Exchange rates: provider answered ' . $response->status());

                return 0;
            }
            $rates = $this->parse($response->json());
        } catch (\Throwable $e) {
            Log::warning('Exchange rates: could not reach the provider (' . $e::class . ')');

            return 0;
        }

        $date = $this->dateOf($response->json());
        $saved = 0;
        foreach ($rates as $currency => $rate) {
            if (! in_array($currency, $symbols, true) || ! is_numeric($rate) || (float) $rate <= 0) {
                continue;   // ignore anything unexpected: a bad number must never become a price
            }
            ExchangeRate::updateOrCreate(['currency' => $currency], [
                'rate' => round((float) $rate, 8), 'rate_date' => $date, 'source' => 'frankfurter', 'fetched_at' => now(),
            ]);
            $saved++;
        }

        return $saved;
    }

    /**
     * Convert an INR amount. Rounded to 2 decimals.
     *
     * @return array{amount: float, rate: float, rate_date: ?string, stale: bool, old: bool}
     */
    public function convertFromInr(float $inr, string $currency): array
    {
        $r = $this->rateFor($currency);

        return ['amount' => round($inr * $r['rate'], 2), 'rate' => $r['rate'], 'rate_date' => $r['rate_date'], 'stale' => $r['stale'], 'old' => $r['old']];
    }

    /** Frankfurter v1 answers {"base":"INR","rates":{"USD":0.012}}; v2 answers a list of {quote, rate}. Both are accepted. */
    private function parse(mixed $json): array
    {
        if (! is_array($json)) {
            return [];
        }
        if (isset($json['rates']) && is_array($json['rates'])) {
            return array_change_key_case($json['rates'], CASE_UPPER);
        }
        $out = [];
        foreach ($json as $row) {
            if (is_array($row) && isset($row['quote'], $row['rate'])) {
                $out[strtoupper((string) $row['quote'])] = $row['rate'];
            }
        }

        return $out;
    }

    private function dateOf(mixed $json): ?string
    {
        $d = is_array($json) ? ($json['date'] ?? ($json[0]['date'] ?? null)) : null;

        return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
    }
}
