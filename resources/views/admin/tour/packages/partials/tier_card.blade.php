{{-- $t = tier index, $tier = array --}}
<div class="card mb-3 tier-card" data-index="{{ $t }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Tier</strong>
        <div class="d-flex gap-2 align-items-center">
            <select class="form-select form-select-sm w-auto copy-source" aria-label="Copy details from another tier"><option value="">Copy details from…</option></select>
            <button type="button" class="btn btn-sm btn-outline-primary duplicate-tier">Duplicate</button>
            <button type="button" class="btn btn-sm btn-outline-danger remove-row">Remove tier</button>
        </div>
    </div>
    <div class="card-body">
        <input type="hidden" name="tiers[{{ $t }}][id]" value="{{ $tier['id'] ?? '' }}">

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Tier name</label>
                <input type="text" name="tiers[{{ $t }}][name]" class="form-control" value="{{ $tier['name'] ?? '' }}" placeholder="e.g. Silver Comfort">
            </div>
            <div class="col-md-6">
                <label class="form-label">Price per traveller</label>
                <input type="number" step="0.01" min="0" name="tiers[{{ $t }}][price]" class="form-control" value="{{ $tier['price'] ?? '' }}">
            </div>
            <div class="col-12">
                <label class="form-label">Tier description (shown on the tier card)</label>
                <textarea name="tiers[{{ $t }}][description]" rows="2" maxlength="1500" class="form-control" placeholder="Comfortable 3-star equivalent stays and essential services.">{{ $tier['description'] ?? '' }}</textarea>
            </div>
        </div>

        <h6>Tier card highlights</h6>
        <p class="text-muted small mb-2">Short bullet points on the tier card, for example three lines.</p>
        <div class="highlights-wrap">
            @foreach (($tier['highlights'] ?? []) as $k => $value)
                @include('admin.tour.packages.partials.item_row', ['t' => $t, 'field' => 'highlights', 'k' => $k, 'value' => $value])
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary mb-4" data-add="highlights">Add highlight</button>

        <h6>Itinerary</h6>
        <p class="text-muted small mb-2">One row for each day. The rows follow the Days field.</p>
        <div class="itinerary-wrap">
            @foreach (($tier['itineraries'] ?? []) as $k => $day)
                @include('admin.tour.packages.partials.itinerary_row', ['t' => $t, 'k' => $k, 'day' => $day])
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary mb-4" data-add="itinerary">Add day</button>

        <div class="row">
            <div class="col-md-6">
                <h6>Included</h6>
                <div class="included-wrap">
                    @foreach (($tier['included'] ?? []) as $k => $value)
                        @include('admin.tour.packages.partials.item_row', ['t' => $t, 'field' => 'included', 'k' => $k, 'value' => $value])
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-add="included">Add included item</button>
            </div>
            <div class="col-md-6">
                <h6>Excluded</h6>
                <div class="excluded-wrap">
                    @foreach (($tier['excluded'] ?? []) as $k => $value)
                        @include('admin.tour.packages.partials.item_row', ['t' => $t, 'field' => 'excluded', 'k' => $k, 'value' => $value])
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-add="excluded">Add excluded item</button>
            </div>
        </div>
    </div>
</div>
