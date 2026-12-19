
@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4>Departure Bookings</h4>
            <p class="mb-0">
                <strong>Package:</strong> {{ $package->title }}
                |
                <strong>Travel Date:</strong>
                {{ \Carbon\Carbon::parse($travelDate)->format('d M Y') }}
            </p>
        </div>

        <a href="{{ route('admin.departures.index') }}" class="btn btn-secondary">
            Back to Summary
        </a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">

            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking Reference</th>
                        <th>Customer</th>
                        <th>Booking Date</th>
                        <th>Travel Date</th>
                        <th>Status</th>
                        <th>Payment Status</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td>{{ $bookings->firstItem() + $loop->index }}</td>

                            <td>{{ $booking->reference ?? '-' }}</td>

                            <td>{{ $booking->user->name ?? '-' }}</td>

                            <td>
                                {{ $booking->booking_date
                                    ? \Carbon\Carbon::parse($booking->booking_date)->format('d M Y')
                                    : '-' }}
                            </td>

                            <td>
                                {{ $booking->travel_start_date
                                    ? \Carbon\Carbon::parse($booking->travel_start_date)->format('d M Y')
                                    : '-' }}
                            </td>

                            <td>
                                <span class="badge bg-info">
                                    {{ ucfirst(str_replace('_', ' ', $booking->status ?? 'pending')) }}
                                </span>
                            </td>

                            <td>{{ ucfirst($booking->payment_status ?? '-') }}</td>

                            <td>{{ $booking->total_amount ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">
                                No bookings found for this package and travel date.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $bookings->links() }}

        </div>
    </div>

</div>
@endsection
