{{-- $t = tier index, $k = row index, $day = array --}}
<div class="row g-2 mb-2 itinerary-row">
    <div class="col-md-2">
        <input type="number" min="1" name="{{ $inputBase ?? "tiers[{$t}][itineraries]" }}[{{ $k }}][day_number]" class="form-control" placeholder="Day" value="{{ $day['day_number'] ?? '' }}">
    </div>
    <div class="col-md-4">
        <input type="text" name="{{ $inputBase ?? "tiers[{$t}][itineraries]" }}[{{ $k }}][title]" maxlength="400" class="form-control" placeholder="Title, e.g. Arrival and tea museum" value="{{ $day['title'] ?? '' }}">
    </div>
    <div class="col-md-5">
        <textarea name="{{ $inputBase ?? "tiers[{$t}][itineraries]" }}[{{ $k }}][description]" rows="3" maxlength="1500" class="form-control" placeholder="Details">{{ $day['description'] ?? '' }}</textarea>
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-outline-danger w-100 remove-row" title="Remove day">&times;</button>
    </div>
</div>
