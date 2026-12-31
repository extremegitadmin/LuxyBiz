<?php

namespace App\Services\Reports;

use App\Models\Booking;

class PromoCodeReport extends Report
{
    public function key(): string { return 'promo-codes'; }
    public function title(): string { return 'Promo code usage'; }
    public function description(): string { return 'How often each code is used, the discount given and the sales it brought.'; }
    public function area(): string { return 'sales'; }

    public function filters(): array
    {
        return $this->dateRange('Booked from', 'Booked to');
    }

    public function build(array $f): array
    {
        $rows = $this->bookings($f)->whereNotIn('status', Booking::RELEASED_STATUSES)->whereNotNull('promo_code')->get()
            ->groupBy('promo_code')->map(fn ($set, $code) => [
                'code' => (string) $code,
                'uses' => $set->count(),
                'customers' => $set->pluck('user_id')->unique()->count(),
                'discount' => (float) $set->sum(fn (Booking $b) => $this->inr((float) $b->promo_discount, $b->currency, $b->exchange_rate) ?? 0),
                'sales' => (float) $set->sum(fn (Booking $b) => $this->inr((float) $b->total_amount, $b->currency, $b->exchange_rate) ?? 0),
            ])->sortByDesc('uses')->values();

        return [
            'columns' => [
                'code' => ['Code', 'text'], 'uses' => ['Times used', 'int'], 'customers' => ['Customers', 'int'],
                'discount' => ['Discount given (INR)', 'money'], 'sales' => ['Sales (INR)', 'money'],
            ],
            'rows' => $rows,
            'summary' => [
                'Codes used' => number_format($rows->count()),
                'Bookings with a code' => number_format($rows->sum('uses')),
                'Discount given' => $this->money((float) $rows->sum('discount')),
                'Sales' => $this->money((float) $rows->sum('sales')),
            ],
        ];
    }
}
