<?php

namespace App\Services\Reports;

use App\Models\Booking;
use Carbon\CarbonImmutable;

class OutstandingReport extends Report
{
    public function key(): string { return 'outstanding'; }
    public function title(): string { return 'Outstanding balances'; }
    public function description(): string { return 'Who still owes money, sorted by how soon they travel.'; }
    public function area(): string { return 'finance'; }

    public function filters(): array
    {
        return $this->dateRange('Travel from', 'Travel to', false);
    }

    public function build(array $f): array
    {
        $query = Booking::query()->with(['user', 'tourPackage', 'tour', 'leadTraveler'])
            ->whereNotIn('status', Booking::RELEASED_STATUSES)
            ->withSum(['payments as charged' => fn ($q) => $q->where('type', 'charge')->where('status', 'succeeded')], 'amount')
            ->withSum(['payments as refunded' => fn ($q) => $q->where('type', 'refund')->where('status', 'succeeded')], 'amount');

        $today = CarbonImmutable::parse(CarbonImmutable::now($this->tz())->toDateString());
        $missing = 0;

        $rows = $this->betweenTravel($query, $f)->get()->map(function (Booking $b) use ($today, &$missing) {
            $paid = round((float) $b->charged - (float) $b->refunded, 2);
            $due = round((float) $b->total_amount - $paid, 2);
            if ($due <= 0) {
                return null;
            }
            $travel = $this->travelDate($b);
            $inr = $this->inr($due, $b->currency, $b->exchange_rate);
            $missing += $inr === null ? 1 : 0;

            return [
                'travel' => $travel,
                'days' => $travel ? (int) $today->diffInDays(CarbonImmutable::parse($travel), false) : null,
                'reference' => $b->reference,
                'customer' => $b->user?->name ?? 'Guest',
                'phone' => $b->leadTraveler?->phone ?: $b->user?->phone,
                'package' => $this->packageName($b),
                'status' => $b->statusLabel(),
                'currency' => $b->currency,
                'total' => (float) $b->total_amount,
                'paid' => $paid,
                'due' => $due,
                'due_inr' => $inr,
                '_url' => route('admin.bookings.show', $b->id),
            ];
        })->filter()->sortBy(fn ($r) => $r['travel'] ?? '9999-12-31')->values();

        $soon = $rows->filter(fn ($r) => $r['days'] !== null && $r['days'] >= 0 && $r['days'] <= 30);
        $overdue = $rows->filter(fn ($r) => $r['days'] !== null && $r['days'] < 0);

        return [
            'columns' => [
                'travel' => ['Travel date', 'date'], 'days' => ['Days left', 'int'], 'reference' => ['Booking', 'text'], 'customer' => ['Customer', 'text'],
                'phone' => ['Phone', 'text'], 'package' => ['Package', 'text'], 'status' => ['Status', 'text'], 'currency' => ['Currency', 'text'],
                'total' => ['Total', 'money'], 'paid' => ['Paid', 'money'], 'due' => ['Balance', 'money'], 'due_inr' => ['Balance (INR)', 'money'],
            ],
            'rows' => $rows,
            'summary' => [
                'Bookings with balance' => number_format($rows->count()),
                'Total balance' => $this->money((float) $rows->sum('due_inr')),
                'Travelling in 30 days' => $this->money((float) $soon->sum('due_inr')),
                'Travel date passed' => $this->money((float) $overdue->sum('due_inr')),
            ],
            'notes' => $this->missingRateNote($missing),
        ];
    }
}
