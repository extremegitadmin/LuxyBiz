<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\BookingTraveler;
use Carbon\CarbonImmutable;

class GstReport extends Report
{
    public function key(): string { return 'gst'; }
    public function title(): string { return 'GST report'; }
    public function description(): string { return 'Taxable value and GST for each booking, for your accountant.'; }
    public function area(): string { return 'finance'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange(),
            'include' => $this->select('Include', ['confirmed' => 'Confirmed and completed only', 'active' => 'All active bookings'], 'confirmed'),
        ];
    }

    public function build(array $f): array
    {
        $query = $this->bookings(['basis' => 'booked'] + $f);
        ($f['include'] ?? 'confirmed') === 'active'
            ? $query->whereNotIn('status', Booking::RELEASED_STATUSES)
            : $query->whereIn('status', ['confirmed', 'completed']);

        $bookings = $query->oldest('id')->get();
        $changed = BookingTraveler::query()->whereIn('booking_id', $bookings->pluck('id'))->where('status', 'cancelled')->pluck('booking_id')->flip();
        $missing = 0;

        $rows = $bookings->map(function (Booking $b) use ($changed, &$missing) {
            $taxable = $this->inr((float) $b->subtotal, $b->currency, $b->exchange_rate);
            $gst = $this->inr((float) $b->gst_amount, $b->currency, $b->exchange_rate);
            $missing += $taxable === null ? 1 : 0;
            $date = $this->day($b->created_at, true);

            return [
                'month' => CarbonImmutable::parse($date)->format('M Y'),
                'date' => $date,
                'reference' => $b->reference,
                'customer' => $b->user?->name ?? 'Guest',
                'package' => $this->packageName($b),
                'rate' => (float) $b->gst_rate,
                'taxable' => $taxable,
                'gst' => $gst,
                'insurance' => $this->inr((float) $b->insurance_amount, $b->currency, $b->exchange_rate),
                'total' => $this->inr((float) $b->total_amount, $b->currency, $b->exchange_rate),
                'note' => $changed->has($b->id) ? 'Travellers cancelled: check GST' : '',
                '_url' => route('admin.bookings.show', $b->id),
            ];
        });

        return [
            'columns' => [
                'month' => ['Month', 'text'], 'date' => ['Booked on', 'date'], 'reference' => ['Booking', 'text'], 'customer' => ['Customer', 'text'],
                'package' => ['Package', 'text'], 'rate' => ['GST rate', 'percent'], 'taxable' => ['Taxable value (INR)', 'money'],
                'gst' => ['GST (INR)', 'money'], 'insurance' => ['Insurance (INR)', 'money'], 'total' => ['Total (INR)', 'money'], 'note' => ['Note', 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Bookings' => number_format($rows->count()),
                'Taxable value' => $this->money((float) $rows->sum('taxable')),
                'GST' => $this->money((float) $rows->sum('gst')),
                'Total' => $this->money((float) $rows->sum('total')),
            ],
            'notes' => [
                'This is a working report by booking date, not a GST return. There are no invoice numbers or CGST/SGST/IGST split in the database.',
                ...$this->missingRateNote($missing),
            ],
        ];
    }
}
