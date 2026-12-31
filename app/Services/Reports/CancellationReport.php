<?php

namespace App\Services\Reports;

use App\Models\CancellationRequest;

class CancellationReport extends Report
{
    public function key(): string { return 'cancellations'; }
    public function title(): string { return 'Cancellations and refunds'; }
    public function description(): string { return 'Requests, reasons, approved refunds and refunds still to pay.'; }
    public function area(): string { return 'finance'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange('Requested from', 'Requested to'),
            'status' => $this->select('Status', ['' => 'All'] + array_combine(CancellationRequest::STATUSES, array_map('ucfirst', CancellationRequest::STATUSES))),
        ];
    }

    public function build(array $f): array
    {
        $query = $this->between(CancellationRequest::query()->with(['booking.user', 'booking.tourPackage', 'booking.tour', 'decider']), 'created_at', $f);
        if (($f['status'] ?? '') !== '') {
            $query->where('status', $f['status']);
        }

        $missing = 0;
        $rows = $query->latest('id')->get()->map(function (CancellationRequest $c) use (&$missing) {
            $inr = $this->inr($c->refundAmount(), $c->currency, $c->booking?->exchange_rate);
            $missing += $inr === null ? 1 : 0;

            return [
                'reference' => $c->reference,
                'requested' => $this->day($c->created_at, true),
                'booking' => $c->booking?->reference,
                'customer' => $c->booking?->user?->name,
                'package' => $this->packageName($c->booking),
                'scope' => $c->isPartial() ? 'Some travellers' : 'Whole booking',
                'reason' => $c->reason,
                'status' => $this->label($c->status),
                'currency' => $c->currency,
                'refund' => $c->refundAmount(),
                'refund_inr' => $inr,
                'decided_by' => $c->decider?->name,
                'completed' => $this->day($c->completed_at, true),
                '_status' => $c->status,
                '_url' => route('admin.cancellations.show', $c->id),
            ];
        });

        return [
            'columns' => [
                'reference' => ['Request', 'text'], 'requested' => ['Requested on', 'date'], 'booking' => ['Booking', 'text'], 'customer' => ['Customer', 'text'],
                'package' => ['Package', 'text'], 'scope' => ['Scope', 'text'], 'reason' => ['Reason', 'text'], 'status' => ['Status', 'text'],
                'currency' => ['Currency', 'text'], 'refund' => ['Refund', 'money'], 'refund_inr' => ['Refund (INR)', 'money'],
                'decided_by' => ['Decided by', 'text'], 'completed' => ['Completed on', 'date'],
            ],
            'rows' => $rows,
            'summary' => [
                'Requests' => number_format($rows->count()),
                'Waiting for decision' => number_format($rows->where('_status', 'pending')->count()),
                'Approved, not yet paid' => $this->money((float) $rows->where('_status', 'approved')->sum('refund_inr')),
                'Refunded' => $this->money((float) $rows->where('_status', 'refunded')->sum('refund_inr')),
            ],
            'notes' => $this->missingRateNote($missing),
        ];
    }
}
