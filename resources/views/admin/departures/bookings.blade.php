
@extends('admin.layouts.master')

@section('title', 'Departure Bookings')

@push('css')
<style>
.departure-bookings {
    color: #293e32;
}

.departure-bookings .db-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.departure-bookings .db-header h4 {
    color: #174b3d;
    font-size: 22px;
    font-weight: 750;
    margin-bottom: 6px;
}

.departure-bookings .db-header p {
    color: #829087;
    font-size: 12px;
    margin: 0;
}

.departure-bookings .db-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 14px;
    border-radius: 9px;
    background: #174b3d;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
}

.departure-bookings .db-back:hover {
    background: #28664c;
    color: #fff;
}

.departure-bookings .db-stat {
    height: 100%;
    padding: 17px;
    background: #fff;
    border: 1px solid #e7ece6;
    border-radius: 13px;
}

.departure-bookings .db-stat small {
    display: block;
    color: #829087;
    font-size: 11px;
    font-weight: 650;
    margin-bottom: 8px;
}

.departure-bookings .db-stat strong {
    color: #174b3d;
    font-size: 24px;
    font-weight: 800;
}

.departure-bookings .db-card {
    background: #fff;
    border: 1px solid #e7ece6;
    border-radius: 14px;
    overflow: hidden;
}

.departure-bookings .form-control {
    min-height: 41px;
    border-color: #e2e9e1;
    border-radius: 9px;
    font-size: 12px;
    box-shadow: none;
}

.departure-bookings .db-search {
    min-height: 41px;
    border: 0;
    border-radius: 9px;
    padding: 0 16px;
    background: #174b3d;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
}

.departure-bookings .db-table {
    margin: 0;
    white-space: nowrap;
}

.departure-bookings .db-table thead th {
    padding: 14px 15px;
    background: #f6f8f4;
    color: #829087;
    font-size: 10px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .4px;
    border-bottom: 1px solid #e7ece6;
}

.departure-bookings .db-table tbody td {
    padding: 14px 15px;
    color: #586b5e;
    font-size: 11px;
    vertical-align: middle;
    border-color: #edf0eb;
}

.departure-bookings .db-ref {
    color: #287653;
    font-weight: 750;
    text-decoration: none;
}

.departure-bookings .db-ref:hover {
    text-decoration: underline;
}

.departure-bookings .db-customer {
    color: #304b39;
    font-weight: 700;
}

.departure-bookings .db-contact {
    color: #8a968d;
    font-size: 10px;
    margin-top: 4px;
}

.departure-bookings .db-pill {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 30px;
    background: #edf3ed;
    color: #426a4e;
    font-size: 10px;
    font-weight: 700;
}

.departure-bookings .db-pill.payment-paid {
    background: #e6f3e9;
    color: #267348;
}

.departure-bookings .db-pill.payment-unpaid {
    background: #f9f0df;
    color: #9b712e;
}

.departure-bookings .db-empty {
    padding: 38px 15px;
    text-align: center;
    color: #89968c;
    font-size: 12px;
}

.departure-bookings .db-empty .material-icons-outlined {
    display: block;
    font-size: 35px;
    color: #b3c2b5;
    margin-bottom: 8px;
}

.departure-bookings .pagination {
    margin-bottom: 0;
}

.departure-bookings .page-link {
    color: #174b3d;
    font-size: 11px;
}

.departure-bookings .page-item.active .page-link {
    background: #174b3d;
    border-color: #174b3d;
}
</style>
@endpush

@section('content')

<div class="container-fluid departure-bookings">

    {{-- HEADER --}}
    <div class="db-header">
        <div>
            <h4>Departure Bookings</h4>
            <p>
                <strong>{{ $package->title }}</strong>
                <span class="mx-2">|</span>
                Travel date:
                {{ \Carbon\Carbon::parse($travelDate)->format('d M Y') }}
            </p>
        </div>

        <a href="{{ route('admin.departures.index') }}" class="db-back">
            <span class="material-icons-outlined" style="font-size:16px">arrow_back</span>
            Back to Departures
        </a>
    </div>

    {{-- SUMMARY --}}
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="db-stat">
                <small>Total Bookings</small>
                <strong>{{ number_format($totalBookings) }}</strong>
            </div>
        </div>

        <div class="col-md-6">
            <div class="db-stat">
                <small>Total Travellers</small>
                <strong>{{ number_format($totalTravelers) }}</strong>
            </div>
        </div>

    </div>

    {{-- SEARCH --}}
    <div class="db-card mb-4">
        <div class="p-3">
            <form method="GET"
                  action="{{ route('admin.departures.bookings', ['package' => $package->id]) }}"
                  class="row align-items-end g-3">

                <input type="hidden" name="travel_date" value="{{ $travelDate }}">

                <div class="col-md-9">
                    <label class="form-label" style="font-size:11px;font-weight:700">
                        Search Booking / Traveller
                    </label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Booking reference, customer name, email or phone"
                        value="{{ request('search') }}"
                    >
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn db-search flex-grow-1">
                        Search
                    </button>

                    @if(request('search'))
                        <a
                            href="{{ route('admin.departures.bookings', [
                                'package' => $package->id,
                                'travel_date' => $travelDate
                            ]) }}"
                            class="btn btn-light"
                        >
                            Reset
                        </a>
                    @endif
                </div>

            </form>
        </div>
    </div>

    {{-- BOOKINGS TABLE --}}
    <div class="db-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-bottom">
            <div>
                <h6 class="mb-1 fw-bold" style="color:#284a37">Customer Booking List</h6>
                <small class="text-muted">Bookings for this package and travel date.</small>
            </div>

            <small class="text-muted">{{ $bookings->total() }} records</small>
        </div>

        <div class="table-responsive">
            <table class="table db-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking Reference</th>
                        <th>Lead Traveller</th>
                        <th>Travellers</th>
                        <th>Booking Date</th>
                        <th>Travel Date</th>
                        <th>Booking Status</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Details</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $lead = $booking->leadTraveler;
                            $customerName = $lead?->full_name
                                ?: $booking->user?->name
                                ?: 'Guest customer';

                            $customerEmail = $lead?->email ?: $booking->user?->email;
                            $customerPhone = $lead?->phone ?: $booking->user?->phone;

                            $paymentClass = match($booking->payment_status) {
                                'paid' => 'payment-paid',
                                'unpaid' => 'payment-unpaid',
                                default => '',
                            };
                        @endphp

                        <tr>
                            <td>{{ $bookings->firstItem() + $loop->index }}</td>

                            <td>
                                <a
                                    href="{{ route('admin.bookings.show', $booking->id) }}"
                                    class="db-ref"
                                >
                                    {{ $booking->reference }}
                                </a>
                            </td>

                            <td>
                                <div class="db-customer">{{ $customerName }}</div>

                                @if($customerEmail)
                                    <div class="db-contact">{{ $customerEmail }}</div>
                                @endif

                                @if($customerPhone)
                                    <div class="db-contact">{{ $customerPhone }}</div>
                                @endif
                            </td>

                            <td>
                                <span class="db-pill">
                                    {{ $booking->travelers_count }}
                                    {{ $booking->travelers_count == 1 ? 'Person' : 'People' }}
                                </span>
                            </td>

                            <td>
                                {{ $booking->booking_date
                                    ? \Carbon\Carbon::parse($booking->booking_date)->format('d M Y')
                                    : ($booking->created_at?->format('d M Y') ?? '-') }}
                            </td>

                            <td>
                                {{ $booking->travel_start_date
                                    ? \Carbon\Carbon::parse($booking->travel_start_date)->format('d M Y')
                                    : '-' }}
                            </td>

                            <td>
                                <span class="db-pill">
                                    {{ $booking->statusLabel() }}
                                </span>
                            </td>

                            <td>
                                <span class="db-pill {{ $paymentClass }}">
                                    {{ ucfirst($booking->payment_status ?? 'unpaid') }}
                                </span>
                            </td>

                            <td>
                                <strong>
                                    {{ $booking->currency ?? 'INR' }}
                                    {{ number_format((float) $booking->total_amount, 2) }}
                                </strong>
                            </td>

                            <td>
                                <a href="{{ route('admin.bookings.show', $booking->id) }}"
                                    class="btn btn-sm btn-light"
                                    title="View booking">
                                    <span class="material-icons-outlined" style="font-size:17px">visibility</span>
                                </a>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="db-empty">
                                    <span class="material-icons-outlined">person_search</span>
                                    <strong class="d-block mb-1">No bookings found</strong>
                                    No active bookings were found for this package and travel date.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
                <small class="text-muted">
                    Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }}
                    of {{ $bookings->total() }}
                </small>
                {{ $bookings->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
