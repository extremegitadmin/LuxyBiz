<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\TourPackage;

class PackagePerformanceReport extends Report
{
    public function key(): string { return 'packages'; }
    public function title(): string { return 'Package performance'; }
    public function description(): string { return 'Which packages sell, which get cancelled and which have no bookings.'; }
    public function area(): string { return 'sales'; }

    public function filters(): array
    {
        return ['basis' => $this->basisFilter(), ...$this->dateRange()];
    }

    public function build(array $f): array
    {
        $byPackage = $this->bookings($f)->whereNotNull('tour_package_id')->get()->groupBy('tour_package_id');

        $rows = TourPackage::with('category')->get()->map(function (TourPackage $p) use ($byPackage) {
            $all = $byPackage->get($p->id, collect());
            $live = $all->filter(fn (Booking $b) => $this->isLive($b));

            return [
                'package' => $p->title,
                'category' => $p->category?->name,
                'state' => $this->label($p->status),
                'bookings' => $live->count(),
                'travellers' => (int) $live->sum('travelers_count'),
                'sales' => (float) $live->sum(fn (Booking $b) => $this->inr((float) $b->total_amount, $b->currency, $b->exchange_rate) ?? 0),
                'cancelled' => $all->count() - $live->count(),
                'rate' => $all->count() ? round(($all->count() - $live->count()) * 100 / $all->count(), 1) : 0,
            ];
        })->sortByDesc('sales')->values();

        return [
            'columns' => [
                'package' => ['Package', 'text'], 'category' => ['Category', 'text'], 'state' => ['Listing', 'text'],
                'bookings' => ['Active bookings', 'int'], 'travellers' => ['Travellers', 'int'], 'sales' => ['Sales (INR)', 'money'],
                'cancelled' => ['Cancelled / rejected', 'int'], 'rate' => ['Cancel rate', 'percent'],
            ],
            'rows' => $rows,
            'summary' => [
                'Packages' => number_format($rows->count()),
                'With bookings' => number_format($rows->where('bookings', '>', 0)->count()),
                'Without bookings' => number_format($rows->where('bookings', 0)->count()),
                'Sales' => $this->money((float) $rows->sum('sales')),
            ],
            'chart' => ['label' => 'package', 'value' => 'sales'],
        ];
    }
}
