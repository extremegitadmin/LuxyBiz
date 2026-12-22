{{-- One option row inside a day. $i = row key, $p = array of values --}}
<div class="border rounded bg-white p-3 mb-2" data-place>
    <input type="hidden" name="places[{{ $i }}][day]" value="{{ $p['day'] ?? 1 }}" class="place-day">
    <input type="hidden" name="places[{{ $i }}][id]" value="{{ $p['id'] ?? '' }}">
    <div class="row g-2 align-items-end">
        <div class="col-md-9">
            <label class="form-label small">Option</label>
            <input name="places[{{ $i }}][name]" value="{{ $p['name'] ?? '' }}" maxlength="160" placeholder="For example: Breakfast back at the bungalow"
                   class="form-control place-name @error('places.' . $i . '.name') is-invalid @enderror">
            @error('places.' . $i . '.name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-1">
            <input type="hidden" name="places[{{ $i }}][is_active]" value="0">
            <div class="form-check mb-2">
                <input class="form-check-input place-active" type="checkbox" name="places[{{ $i }}][is_active]" value="1" id="place-active-{{ $i }}" @checked((bool) ($p['is_active'] ?? true))>
                <label class="form-check-label small" for="place-active-{{ $i }}" title="Untick to hide this option on the website">Shown</label>
            </div>
        </div>
        <div class="col-md-2 text-end">
            <div class="btn-group btn-group-sm" role="group" aria-label="Place controls">
                <button type="button" class="btn btn-outline-secondary" data-move="up" aria-label="Move option up">Up</button>
                <button type="button" class="btn btn-outline-secondary" data-move="down" aria-label="Move option down">Down</button>
                <button type="button" class="btn btn-outline-danger" data-remove aria-label="Remove option">Remove</button>
            </div>
        </div>
    </div>
</div>