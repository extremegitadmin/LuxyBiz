<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class TourExchangeRate extends Model
{
    protected $guarded = [];
    protected $casts = ['rates_date' => 'date'];

    /** Units of $code per 1 unit of the base currency, or null if unknown. */
    public static function rateFor(string $code): ?float
    {
        $base = config('tour.base_currency', 'INR');

        if ($code === $base) {
            return 1.0;
        }

        $row = static::where('currency_code', $code)->first();

        return $row ? (float) $row->rate : null;
    }

    public static function ratesDate(): ?string
    {
        $date = static::max('rates_date');

        return $date ? Carbon::parse($date)->toDateString() : null;
    }

    /** Base currency plus every currency that has a stored rate. */
    public static function availableCurrencies(): array
    {
        $base = config('tour.base_currency', 'INR');

        return collect([$base])
            ->merge(static::orderBy('currency_code')->pluck('currency_code'))
            ->unique()->values()->all();
    }
}
