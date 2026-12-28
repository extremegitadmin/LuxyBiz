<?php

namespace App\Services\Site;

use App\Models\Promocode;

/**
 * Promo codes typed on the website's booking page, read from the Promocode master (Admin > Promocode):
 *
 *   Promocode        the code the customer types (not case sensitive)
 *   Price to reduce  a FIXED amount in INR taken off the package price
 *   Active           only active codes work
 *
 * The amount is in INR (the admin is INR only). It is converted to the booking currency with the same exchange rate as the
 * package price, and it never takes the package price below zero. It comes off BEFORE GST, so GST is charged on what the
 * customer really pays for the package.
 */
class PromoCodeCheck
{
    public const NOT_VALID = 'This promo code is not valid.';

    /** @return array{valid: bool, amount: float, message: string}  amount = INR off the package price */
    public function check(string $code): array
    {
        $code = trim($code);
        if ($code === '') {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'Enter a promo code.'];
        }

        // Unknown, switched off and zero-amount codes all get the same answer, so nobody can find out which codes exist.
        $row = Promocode::query()->where('is_active', true)->whereRaw('LOWER(name) = ?', [mb_strtolower($code)])->orderBy('id')->first();
        if (! $row || (float) $row->price <= 0) {
            return ['valid' => false, 'amount' => 0.0, 'message' => self::NOT_VALID];
        }

        return ['valid' => true, 'amount' => (float) $row->price, 'message' => 'Promo code applied.'];
    }

    /**
     * The price after a fixed promo amount. One place for the maths, used by the quote AND when the booking is saved,
     * so the customer is charged exactly what the quote showed.
     *
     * @param  float  $subtotal   package price in the booking currency, before GST
     * @param  float  $gstRate    GST percent
     * @param  float  $amountInr  the promo amount in INR
     * @param  float  $rate       booking currency per 1 INR (1 for INR)
     * @param  float  $extra      amounts added after GST (insurance)
     *
     * @return array{discount: float, net: float, gst: float, total: float}
     */
    public static function apply(float $subtotal, float $gstRate, float $amountInr, float $rate, float $extra = 0.0): array
    {
        $discount = min(round($amountInr * ($rate > 0 ? $rate : 1.0), 2), $subtotal);
        $net = round($subtotal - $discount, 2);
        $gst = round($net * $gstRate / 100, 2);

        return ['discount' => $discount, 'net' => $net, 'gst' => $gst, 'total' => round($net + $gst + $extra, 2)];
    }
}
