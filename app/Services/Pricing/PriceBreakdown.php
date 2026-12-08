<?php

namespace App\Services\Pricing;

/** The full answer of the pricing engine. The website and the staff form show exactly this, never their own sums. */
final class PriceBreakdown
{
    /**
     * @param  list<array{type: string, label: string, age: ?int, price_inr: float, price: float}>  $lines  one per traveler
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly array $lines,
        public readonly string $currency,
        public readonly float $subtotalInr,
        public readonly float $gstInr,
        public readonly float $subtotal,      // in $currency, the sum of the lines
        public readonly float $gstAmount,     // in $currency
        public readonly float $total,         // in $currency
        public readonly float $gstRate,       // percent
        public readonly float $exchangeRate,  // 1 INR in $currency
        public readonly array $meta,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'currency' => $this->currency,
            'lines' => $this->lines,
            'inr' => ['subtotal' => $this->subtotalInr, 'gst' => $this->gstInr, 'total' => round($this->subtotalInr + $this->gstInr, 2)],
            'subtotal' => $this->subtotal,
            'gst_rate' => $this->gstRate,
            'gst_amount' => $this->gstAmount,
            'total' => $this->total,
            'exchange_rate' => $this->exchangeRate,
        ] + $this->meta;
    }
}
