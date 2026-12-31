<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\BookingService;

class SupplierConfirmationReport extends Report
{
    public function key(): string { return 'arrangements'; }
    public function title(): string { return 'Supplier confirmations'; }
    public function description(): string { return 'Hotel, taxi, houseboat and Ayurveda arrangements and what is still unconfirmed.'; }
    public function area(): string { return 'operations'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange('Travel from', 'Travel to', false),
            'type' => $this->select('Arrangement', ['' => 'All'] + BookingService::query()->distinct()->orderBy('type')->pluck('type', 'type')->map(fn ($t) => ucfirst($t))->all()),
            'state' => $this->select('Show', ['open' => 'Not yet confirmed', '' => 'All'], 'open'),
        ];
    }

    public function build(array $f): array
    {
        $bookings = $this->betweenTravel(Booking::query()->whereNotIn('status', Booking::RELEASED_STATUSES), $f)
            ->with(['user', 'tourPackage', 'tour', 'services'])->get();

        $rows = $bookings->flatMap(fn (Booking $b) => $b->services->map(fn (BookingService $s) => [
            'travel' => $this->travelDate($b),
            'reference' => $b->reference,
            'customer' => $b->user?->name ?? 'Guest',
            'package' => $this->packageName($b),
            'travellers' => (int) $b->travelers_count,
            'type' => ucfirst((string) $s->type),
            'name' => $s->name,
            'status' => $this->label($s->status),
            'confirmation' => $s->confirmation_ref,
            'note' => $s->note,
            '_type' => $s->type,
            '_status' => $s->status,
            '_url' => route('admin.bookings.show', $b->id),
        ]));

        if (($f['type'] ?? '') !== '') {
            $rows = $rows->where('_type', $f['type']);
        }
        if (($f['state'] ?? '') === 'open') {
            $rows = $rows->where('_status', '!=', 'confirmed');
        }
        $rows = $rows->sortBy(fn ($r) => $r['travel'] ?? '9999-12-31')->values();

        return [
            'columns' => [
                'travel' => ['Travel date', 'date'], 'reference' => ['Booking', 'text'], 'customer' => ['Customer', 'text'], 'package' => ['Package', 'text'],
                'travellers' => ['Travellers', 'int'], 'type' => ['Arrangement', 'text'], 'name' => ['Supplier / item', 'text'],
                'status' => ['Status', 'text'], 'confirmation' => ['Confirmation no.', 'text'], 'note' => ['Note', 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Arrangements' => number_format($rows->count()),
                'Not confirmed' => number_format($rows->where('_status', '!=', 'confirmed')->count()),
                'Bookings affected' => number_format($rows->pluck('reference')->unique()->count()),
            ],
            'notes' => ['Bookings with no arrangements added yet do not appear here.'],
        ];
    }
}
