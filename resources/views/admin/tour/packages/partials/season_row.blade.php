{{-- $i = index, $season = array --}}
<div class="row g-2 mb-2 align-items-end season-row">
    <input type="hidden" name="seasons[{{ $i }}][id]" value="{{ $season['id'] ?? '' }}">
    <div class="col-md-3">
        <label class="form-label">Season name</label>
        <input type="text" name="seasons[{{ $i }}][name]" class="form-control" value="{{ $season['name'] ?? '' }}" placeholder="e.g. Peak season">
    </div>
    <div class="col-md-3">
        <label class="form-label">Start date</label>
        <input type="date" name="seasons[{{ $i }}][start_date]" class="form-control" value="{{ $season['start_date'] ?? '' }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">End date</label>
        <input type="date" name="seasons[{{ $i }}][end_date]" class="form-control" value="{{ $season['end_date'] ?? '' }}">
    </div>
    <div class="col-md-2">
        <label class="form-label"><span class="season-price-label">Season price (added)</span></label>
        <input type="number" step="0.01" min="0" name="seasons[{{ $i }}][price]" class="form-control" value="{{ $season['price'] ?? '' }}">
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-outline-danger w-100 remove-row" title="Remove season">&times;</button>
    </div>
</div>
