<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\ContactEnquiry;
use App\Models\CustomizeEnquiry;
use App\Models\User;

class EnquiryReport extends Report
{
    public function key(): string { return 'enquiries'; }
    public function title(): string { return 'Enquiries and follow-up'; }
    public function description(): string { return 'Contact and customise enquiries, and which of those people went on to book.'; }
    public function area(): string { return 'customers'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange(),
            'type' => $this->select('Type', ['' => 'All', 'contact' => 'Contact', 'customize' => 'Customise']),
        ];
    }

    public function build(array $f): array
    {
        $type = $f['type'] ?? '';
        $rows = collect();

        if ($type !== 'customize') {
            $rows = $rows->concat($this->between(ContactEnquiry::query(), 'created_at', $f)->get()->map(fn ($e) => [
                '_at' => $e->created_at, 'type' => 'Contact', 'name' => $e->name, 'email' => $e->email, 'phone' => $e->phone,
                'interest' => $e->interest, 'when' => $e->travel_when, '_url' => route('admin.contact.enquiries.show', $e->id),
            ]));
        }
        if ($type !== 'contact') {
            $rows = $rows->concat($this->between(CustomizeEnquiry::query(), 'created_at', $f)->get()->map(fn ($e) => [
                '_at' => $e->created_at, 'type' => 'Customise', 'name' => $e->name, 'email' => $e->email, 'phone' => $e->phone,
                'interest' => $e->package_name, 'when' => $e->travel_month, '_url' => route('admin.customize.enquiries.show', $e->id),
            ]));
        }

        // Matched by email: the first booking made after the enquiry.
        $emails = $rows->pluck('email')->filter()->map(fn ($e) => strtolower($e))->unique()->values();
        $users = User::query()->whereIn('email', $emails)->get()->keyBy(fn ($u) => strtolower($u->email));
        $bookings = Booking::query()->whereIn('user_id', $users->pluck('id'))->orderBy('created_at')->get()->groupBy('user_id');

        $rows = $rows->sortByDesc('_at')->values()->map(function (array $r) use ($users, $bookings) {
            $user = $users->get(strtolower((string) $r['email']));
            $booking = $user ? $bookings->get($user->id, collect())->first(fn ($b) => $b->created_at >= $r['_at']) : null;

            return ['date' => $this->day($r['_at'], true), ...$r, 'booked' => $booking?->reference ?? 'Not yet'];
        });

        $converted = $rows->where('booked', '!=', 'Not yet')->count();

        return [
            'columns' => [
                'date' => ['Date', 'date'], 'type' => ['Type', 'text'], 'name' => ['Name', 'text'], 'email' => ['Email', 'text'], 'phone' => ['Phone', 'text'],
                'interest' => ['Interest / package', 'text'], 'when' => ['Travel time', 'text'], 'booked' => ['Booked later', 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Enquiries' => number_format($rows->count()),
                'Contact' => number_format($rows->where('type', 'Contact')->count()),
                'Customise' => number_format($rows->where('type', 'Customise')->count()),
                'Booked later' => $converted . ($rows->count() ? ' (' . round($converted * 100 / $rows->count(), 1) . '%)' : ''),
            ],
            'notes' => ['"Booked later" matches the enquiry email with a customer account, so a booking under another email is not counted.'],
        ];
    }
}
