<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\TourPackage;

class SalesRegisterReport extends Report
{
    public function key(): string { return 'bookings'; }
    public function title(): string { return 'Booking register'; }
    public function description(): string { return 'Every booking with package, travel date, value and status.'; }
    public function area(): string { return 'sales'; }

    public function filters(): array
    {
        return [
            'basis' => $this->basisFilter(),
            ...$this->dateRange(),
            'status' => $this->select('Booking status', ['' => 'All'] + Booking::STATUS_LABELS),
            'payment_status' => $this->select('Payment', ['' => 'All', 'unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid', 'refunded' => 'Refunded']),
            'source' => $this->select('Source', ['' => 'All', 'web' => 'Website', 'csr' => 'Staff']),
            'package' => $this->select('Package', ['' => 'All'] + TourPackage::orderBy('title')->pluck('title', 'id')->all()),
        ];
    }

    public function build(array $f): array
    {
        $query = $this->bookings($f);
        foreach (['status' => 'status', 'payment_status' => 'payment_status', 'source' => 'source', 'package' => 'tour_package_id'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $query->where($column, $f[$key]);
            }
        }

        $missing = 0;
        $rows = $query->latest('id')->get()->map(function (Booking $b) use (&$missing) {
            $inr = $this->inr((float) $b->total_amount, $b->currency, $b->exchange_rate);
            $missing += $inr === null ? 1 : 0;

            return [
                'reference' => $b->reference,
                'booked' => $this->day($b->created_at, true),
                'travel' => $this->travelDate($b),
                'customer' => $b->user?->name ?? 'Guest',
                'package' => $this->packageName($b),
                'tier' => $b->package_tier,
                'travellers' => (int) $b->travelers_count,
                'currency' => $b->currency,
                'total' => (float) $b->total_amount,
                'total_inr' => $inr,
                'status' => $b->statusLabel(),
                'payment' => $this->label($b->payment_status),
                'source' => $b->source === 'csr' ? 'Staff' : 'Website',
                '_live' => $this->isLive($b),
                '_url' => route('admin.bookings.show', $b->id),
            ];
        });

        $live = $rows->where('_live', true);

        return [
            'columns' => [
                'reference' => ['Reference', 'text'], 'booked' => ['Booked on', 'date'], 'travel' => ['Travel date', 'date'],
                'customer' => ['Customer', 'text'], 'package' => ['Package', 'text'], 'tier' => ['Tier', 'text'],
                'travellers' => ['Travellers', 'int'], 'currency' => ['Currency', 'text'], 'total' => ['Total', 'money'],
                'total_inr' => ['Total (INR)', 'money'], 'status' => ['Status', 'text'], 'payment' => ['Payment', 'text'], 'source' => ['Source', 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Bookings' => number_format($rows->count()),
                'Active bookings' => number_format($live->count()),
                'Travellers (active)' => number_format($live->sum('travellers')),
                'Value (active)' => $this->money((float) $live->sum('total_inr')),
            ],
            'notes' => ['"Active" leaves out cancelled, rejected and refund-processing bookings.', ...$this->missingRateNote($missing)],
        ];
    }
}
