<?php

namespace App\Services\Reports;

use App\Models\Booking;
use Carbon\CarbonImmutable;

class SalesSummaryReport extends Report
{
    private const GROUPS = [
        'month' => 'Month', 'day' => 'Day', 'package' => 'Package', 'category' => 'Category', 'tier' => 'Tier',
        'season' => 'Season', 'source' => 'Source', 'staff' => 'Booked by (staff)', 'currency' => 'Currency', 'type' => 'Booking type',
    ];

    public function key(): string { return 'sales-summary'; }
    public function title(): string { return 'Sales summary'; }
    public function description(): string { return 'Sales totalled by month, package, category, source, staff and more.'; }
    public function area(): string { return 'sales'; }

    public function filters(): array
    {
        return ['group' => $this->select('Group by', self::GROUPS, 'month'), 'basis' => $this->basisFilter(), ...$this->dateRange()];
    }

    public function build(array $f): array
    {
        $group = isset(self::GROUPS[$f['group'] ?? '']) ? $f['group'] : 'month';
        $bookings = $this->bookings($f)->with('creator')->whereNotIn('status', Booking::RELEASED_STATUSES)->get();

        $missing = 0;
        $rows = $bookings->groupBy(function (Booking $b) use ($group, $f) {
            $date = ($f['basis'] ?? '') === 'travel' ? $this->travelDate($b) : $this->day($b->created_at, true);

            return match ($group) {
                'day' => $date ?? 'No date',
                'month' => $date ? substr($date, 0, 7) : 'No date',
                'package' => $this->packageName($b),
                'category' => $b->tourPackage?->category?->name ?? 'Not linked',
                'tier' => $b->package_tier ?: 'No tier',
                'season' => $b->season_name ?: 'No season',
                'source' => $b->source === 'csr' ? 'Staff' : 'Website',
                'staff' => $b->creator?->name ?? 'Website (self-booked)',
                'currency' => $b->currency,
                'type' => $b->booking_type ? $this->label($b->booking_type) : 'Not set',
            };
        })->map(function ($set, $name) use ($group, &$missing) {
            $sum = function (string $column) use ($set, &$missing) {
                return (float) $set->sum(function (Booking $b) use ($column, &$missing) {
                    $v = $this->inr((float) $b->{$column}, $b->currency, $b->exchange_rate);
                    $missing += ($v === null && $column === 'total_amount') ? 1 : 0;

                    return $v ?? 0;
                });
            };
            $total = $sum('total_amount');

            return [
                'name' => $group === 'month' && $name !== 'No date' ? CarbonImmutable::parse($name . '-01')->format('M Y') : (string) $name,
                '_sort' => (string) $name,
                'bookings' => $set->count(),
                'travellers' => (int) $set->sum('travelers_count'),
                'discount' => $sum('promo_discount'),
                'gst' => $sum('gst_amount'),
                'total' => $total,
                'average' => round($total / max(1, $set->count()), 2),
            ];
        })->values();

        $rows = in_array($group, ['month', 'day'], true) ? $rows->sortBy('_sort')->values() : $rows->sortByDesc('total')->values();
        $count = (int) $rows->sum('bookings');
        $total = (float) $rows->sum('total');

        return [
            'columns' => [
                'name' => [self::GROUPS[$group], 'text'], 'bookings' => ['Bookings', 'int'], 'travellers' => ['Travellers', 'int'],
                'discount' => ['Promo discount (INR)', 'money'], 'gst' => ['GST (INR)', 'money'],
                'total' => ['Sales (INR)', 'money'], 'average' => ['Average booking (INR)', 'money'],
            ],
            'rows' => $rows,
            'summary' => [
                'Bookings' => number_format($count),
                'Travellers' => number_format($rows->sum('travellers')),
                'Sales' => $this->money($total),
                'Average booking' => $this->money($count ? $total / $count : 0),
            ],
            'notes' => ['Sales is the booked value of active bookings, not money received. See Collections for money received.', ...$this->missingRateNote($missing)],
            'chart' => ['label' => 'name', 'value' => 'total'],
        ];
    }
}
