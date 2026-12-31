<?php

namespace App\Services\Reports;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class CollectionsReport extends Report
{
    public function key(): string { return 'collections'; }
    public function title(): string { return 'Collections and refunds'; }
    public function description(): string { return 'Money received and refunded, by date, method and gateway.'; }
    public function area(): string { return 'finance'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange(),
            'type' => $this->select('Type', ['' => 'All', 'charge' => 'Payment received', 'refund' => 'Refund']),
            'status' => $this->select('Status', ['' => 'All', 'succeeded' => 'Succeeded', 'pending' => 'Pending', 'failed' => 'Failed'], 'succeeded'),
            'gateway' => $this->select('Gateway', ['' => 'All'] + Payment::query()->whereNotNull('gateway')->distinct()->pluck('gateway', 'gateway')->map(fn ($g) => ucfirst($g))->all()),
        ];
    }

    public function build(array $f): array
    {
        // Paid date where there is one, otherwise the day the row was made (pending and failed rows).
        $query = $this->between(Payment::query()->with(['booking.user', 'recorder']), DB::raw('COALESCE(paid_at, created_at)'), $f);
        foreach (['type', 'status', 'gateway'] as $key) {
            if (($f[$key] ?? '') !== '') {
                $query->where($key, $f[$key]);
            }
        }

        $missing = 0;
        $rows = $query->latest('id')->get()->map(function (Payment $p) use (&$missing) {
            $sign = $p->type === 'refund' ? -1 : 1;
            $inr = $this->inr((float) $p->amount, $p->currency, $p->booking?->exchange_rate);
            $missing += $inr === null ? 1 : 0;

            return [
                'date' => $this->day($p->paid_at ?? $p->created_at, true),
                'reference' => $p->booking?->reference,
                'customer' => $p->booking?->user?->name,
                'type' => $p->type === 'refund' ? 'Refund' : 'Payment',
                'gateway' => ucfirst((string) $p->gateway),
                'method' => $this->label($p->method),
                'transaction' => $p->gateway_reference,
                'currency' => $p->currency,
                'amount' => $sign * (float) $p->amount,
                'amount_inr' => $inr === null ? null : $sign * $inr,
                'status' => $this->label($p->status),
                'recorded_by' => $p->recorder?->name ?? 'Online',
                '_ok' => $p->status === 'succeeded',
                '_url' => $p->booking_id ? route('admin.bookings.show', $p->booking_id) : null,
            ];
        });

        $ok = $rows->where('_ok', true);
        $in = (float) $ok->where('type', 'Payment')->sum('amount_inr');
        $out = (float) abs($ok->where('type', 'Refund')->sum('amount_inr'));

        return [
            'columns' => [
                'date' => ['Date', 'date'], 'reference' => ['Booking', 'text'], 'customer' => ['Customer', 'text'], 'type' => ['Type', 'text'],
                'gateway' => ['Gateway', 'text'], 'method' => ['Method', 'text'], 'transaction' => ['Transaction ID', 'text'],
                'currency' => ['Currency', 'text'], 'amount' => ['Amount', 'money'], 'amount_inr' => ['Amount (INR)', 'money'],
                'status' => ['Status', 'text'], 'recorded_by' => ['Recorded by', 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Received' => $this->money($in),
                'Refunded' => $this->money($out),
                'Net collection' => $this->money($in - $out),
                'Transactions' => number_format($rows->count()),
            ],
            'notes' => ['INR values use the rate saved on the booking. Match them with your bank statement for foreign currencies.', ...$this->missingRateNote($missing)],
        ];
    }
}
