{{-- Staff cancel: whole booking, or only some travelers. Included from bookings/show.blade.php for admin.cancellations.create. --}}
@php
    $openRequest = \App\Models\CancellationRequest::query()->where('booking_id', $booking->id)->open()->first();
    $cancellable = ! in_array($booking->status, ['cancelled', 'completed', 'cancellation_requested'], true) && ! $openRequest;
    $active = $booking->travelers->where('status', 'active');
@endphp
<div class="card rounded-4 border-danger-subtle" id="cancel">
    <div class="card-body p-4">
        <h5 class="fw-semibold mb-1">Cancel and refund</h5>

        @if ($errors->has('cancel'))
            <div class="alert alert-danger border-0 mt-2">{{ $errors->first('cancel') }}</div>
        @endif

        @if ($openRequest)
            <div class="text-secondary">This booking has an open cancellation request:
                @can('admin.cancellations.view')<a href="{{ route('admin.cancellations.show', $openRequest) }}" class="fw-semibold">{{ $openRequest->reference }}</a>@else<span class="fw-semibold">{{ $openRequest->reference }}</span>@endcan
                ({{ $openRequest->status }}). Finish or reject it before starting another.</div>
        @elseif (! $cancellable)
            <div class="text-secondary">A {{ str_replace('_', ' ', $booking->status) }} booking cannot be cancelled.</div>
        @else
            <div class="text-secondary small mb-3">This opens a cancellation request with the refund worked out by the cancellation rules. Nothing is cancelled or refunded until the request is approved.</div>
            <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" id="cancel-form">
                @csrf
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="scope" id="scope-booking" value="booking" @checked(old('scope', 'booking') === 'booking')>
                        <label class="form-check-label fw-semibold" for="scope-booking">Cancel the whole booking</label>
                    </div>
                    @if ($active->count() > 1)
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="radio" name="scope" id="scope-travelers" value="travelers" @checked(old('scope') === 'travelers')>
                            <label class="form-check-label fw-semibold" for="scope-travelers">Cancel only some travelers (the others continue)</label>
                        </div>
                    @endif
                </div>

                @if ($active->count() > 1)
                    <div id="travelers-box" class="mb-3" @if (old('scope') !== 'travelers') hidden @endif>
                        <div class="small text-secondary mb-1">Tick the travelers who are cancelling. Their own package price is used for the refund.</div>
                        @foreach ($active as $t)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="traveler_ids[]" value="{{ $t->id }}" id="trav-{{ $t->id }}" @checked(in_array($t->id, (array) old('traveler_ids', [])))>
                                <label class="form-check-label" for="trav-{{ $t->id }}">{{ $t->full_name }}
                                    @if ($t->is_lead)<span class="badge bg-primary ms-1">Lead</span>@endif
                                    <span class="text-secondary">- {{ $booking->currency }} {{ number_format($booking->priceOf($t), 2) }}</span></label>
                            </div>
                        @endforeach
                        <div class="mt-3 col-md-4">
                            <label class="form-label" for="single_supplement">Single-room charge for the guest left alone (optional)</label>
                            <input id="single_supplement" name="single_supplement" type="number" step="0.01" min="0" class="form-control" value="{{ old('single_supplement', 0) }}">
                            <div class="form-text">If someone sharing a twin room cancels, the client says a single-occupancy charge may apply to the remaining guest. It is taken from the refund.</div>
                        </div>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="single_room_flag" value="1" id="single_room_flag" @checked(old('single_room_flag', $active->count() === 2))>
                            <label class="form-check-label" for="single_room_flag">A guest will be left alone in a shared room: flag this booking for a single-room price adjustment</label>
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label" for="cancel-reason">Reason (required)</label>
                    <textarea id="cancel-reason" name="reason" rows="3" maxlength="2000" class="form-control @error('reason') is-invalid @enderror" required>{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('traveler_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-outline-danger px-4">Open cancellation request</button>
            </form>
            <script>
                (function () {
                    var box = document.getElementById('travelers-box');
                    document.querySelectorAll('input[name=scope]').forEach(function (r) {
                        r.addEventListener('change', function () { if (box) box.hidden = document.getElementById('scope-travelers') === null || !document.getElementById('scope-travelers').checked; });
                    });
                })();
            </script>
        @endif
    </div>
</div>
