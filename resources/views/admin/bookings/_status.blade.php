{{-- Booking status steps, arrangement confirmations and the status history. Needs $booking. --}}
@php
    use App\Models\BookingService;
    use App\Services\Bookings\BookingStatusService;
    $services = $booking->services;
    $logs = $booking->statusLogs()->with('user')->limit(15)->get();
    $locked = in_array($booking->status, ['cancelled', 'refund_processing', 'cancellation_requested'], true);
@endphp
<div class="card rounded-4 mt-3" id="booking-status-card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h5 class="mb-0 fw-semibold">Booking progress</h5>
            <span class="badge bg-light text-dark border">{{ $booking->statusLabel() }}</span>
        </div>

        @if ($errors->has('status') || $errors->has('service'))
            <div class="alert alert-danger py-2">{{ $errors->first('status') ?: $errors->first('service') }}</div>
        @endif

        <h6 class="fw-semibold">Arrangements</h6>
        <p class="text-secondary small">Each hotel, taxi, houseboat and Ayurveda arrangement is confirmed on its own. The booking status follows them: all confirmed and paid means Confirmed, some confirmed means Partially confirmed.</p>
        <div class="table-responsive">
            <table class="table align-middle mb-3">
                <thead><tr><th>Type</th><th>Arrangement</th><th>Status</th><th>Supplier confirmation no.</th><th></th></tr></thead>
                <tbody>
                @forelse ($services as $s)
                    <tr>
                        <td>{{ $s->typeLabel() }}</td>
                        <td>{{ $s->name }}@if ($s->note)<div class="small text-secondary">{{ $s->note }}</div>@endif</td>
                        <td><span class="badge bg-{{ ['pending' => 'warning', 'confirmed' => 'success', 'unavailable' => 'danger'][$s->status] ?? 'secondary' }}">{{ BookingService::STATUSES[$s->status] ?? $s->status }}</span>
                            @if ($s->confirmed_at)<div class="small text-secondary">{{ $s->confirmed_at->format('d M Y') }}</div>@endif</td>
                        <td>{{ $s->confirmation_ref ?: '—' }}</td>
                        <td class="text-end">
                            @can('admin.bookings.confirm')
                                @unless ($locked)
                                    <form method="POST" action="{{ route('admin.bookings.services.update', [$booking, $s]) }}" class="d-flex flex-wrap gap-1 justify-content-end">
                                        @csrf @method('PUT')
                                        <input name="confirmation_ref" class="form-control form-control-sm" style="width:9rem" maxlength="120" placeholder="Confirmation no." value="{{ $s->confirmation_ref }}">
                                        <select name="status" class="form-select form-select-sm" style="width:9.5rem">
                                            @foreach (BookingService::STATUSES as $k => $label)<option value="{{ $k }}" @selected($s->status === $k)>{{ $label }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-dark">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.bookings.services.destroy', [$booking, $s]) }}" class="d-inline">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0 mt-1">Remove</button></form>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary">No arrangements added yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @can('admin.bookings.confirm')
            @unless ($locked)
                <form method="POST" action="{{ route('admin.bookings.services.store', $booking) }}" class="row g-2 mb-4">
                    @csrf
                    <div class="col-md-3"><select name="type" class="form-select form-select-sm">@foreach (BookingService::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                    <div class="col-md-6"><input name="name" class="form-control form-control-sm" maxlength="160" required placeholder="e.g. Munnar resort, 3 nights"></div>
                    <div class="col-md-3"><button class="btn btn-sm btn-dark w-100">Add arrangement</button></div>
                </form>

                <h6 class="fw-semibold">Set the step by hand</h6>
                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="row g-2 mb-4">
                    @csrf
                    <div class="col-md-4"><select name="status" class="form-select form-select-sm">
                        @foreach (BookingStatusService::MANUAL as $st)<option value="{{ $st }}" @selected($booking->status === $st)>{{ \App\Models\Booking::STATUS_LABELS[$st] }}</option>@endforeach
                    </select></div>
                    <div class="col-md-6"><input name="note" class="form-control form-control-sm" maxlength="500" placeholder="Note for the customer email (optional)"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-dark w-100">Change</button></div>
                    <div class="form-text">The customer is emailed when the step changes.</div>
                </form>
            @endunless
        @endcan

        <h6 class="fw-semibold">History</h6>
        @forelse ($logs as $l)
            <div class="small border-bottom py-1">
                <strong>{{ \App\Models\Booking::STATUS_LABELS[$l->to_status] ?? $l->to_status }}</strong>
                <span class="text-secondary">from {{ \App\Models\Booking::STATUS_LABELS[$l->from_status] ?? $l->from_status }} · {{ $l->user->name ?? ucfirst($l->source) }} · {{ $l->created_at?->format('d M Y, H:i') }}</span>
                @if ($l->customer_notified_at)<span class="badge bg-success-subtle text-success-emphasis">emailed</span>@elseif ($l->notify_error)<span class="badge bg-warning-subtle text-warning-emphasis" title="{{ $l->notify_error }}">not emailed</span>@endif
                @if ($l->note)<div class="text-secondary">{{ $l->note }}</div>@endif
            </div>
        @empty
            <p class="text-secondary mb-0">No status changes recorded yet.</p>
        @endforelse
    </div>
</div>
