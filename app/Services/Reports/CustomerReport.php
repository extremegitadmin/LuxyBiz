<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\User;

class CustomerReport extends Report
{
    public function key(): string { return 'customers'; }
    public function title(): string { return 'Customer report'; }
    public function description(): string { return 'New and repeat customers, their bookings and total value.'; }
    public function area(): string { return 'customers'; }

    public function filters(): array
    {
        return [
            ...$this->dateRange('Registered from', 'Registered to'),
            'show' => $this->select('Show', ['' => 'All customers', 'booked' => 'With bookings', 'repeat' => 'Repeat customers', 'none' => 'Never booked']),
        ];
    }

    public function build(array $f): array
    {
        $users = $this->between(User::query()->whereNull('role_id')->where('is_super', false), 'created_at', $f)->latest('id')->get();
        $bookings = Booking::query()->whereIn('user_id', $users->pluck('id'))->whereNotIn('status', Booking::RELEASED_STATUSES)->get()->groupBy('user_id');

        $rows = $users->map(function (User $u) use ($bookings) {
            $own = $bookings->get($u->id, collect());

            return [
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'registered' => $this->day($u->created_at, true),
                'bookings' => $own->count(),
                'value' => (float) $own->sum(fn (Booking $b) => $this->inr((float) $b->total_amount, $b->currency, $b->exchange_rate) ?? 0),
                'last' => $own->isEmpty() ? null : $this->day($own->max('created_at'), true),
                '_url' => route('admin.customers.show', $u->id),
            ];
        });

        $rows = match ($f['show'] ?? '') {
            'booked' => $rows->where('bookings', '>', 0),
            'repeat' => $rows->where('bookings', '>', 1),
            'none' => $rows->where('bookings', 0),
            default => $rows,
        };
        $rows = $rows->sortByDesc('value')->values();

        return [
            'columns' => [
                'name' => ['Customer', 'text'], 'email' => ['Email', 'text'], 'phone' => ['Phone', 'text'], 'registered' => ['Registered', 'date'],
                'bookings' => ['Active bookings', 'int'], 'value' => ['Value (INR)', 'money'], 'last' => ['Last booking', 'date'],
            ],
            'rows' => $rows,
            'summary' => [
                'Customers' => number_format($rows->count()),
                'With bookings' => number_format($rows->where('bookings', '>', 0)->count()),
                'Repeat' => number_format($rows->where('bookings', '>', 1)->count()),
                'Value' => $this->money((float) $rows->sum('value')),
            ],
        ];
    }
}
