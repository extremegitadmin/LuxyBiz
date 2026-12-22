{{-- One "place to visit" row. $i = row key, $p = array of values, $symbol = currency symbol --}}
<div class="border rounded bg-white p-3 mb-2" data-place>
    <input type="hidden" name="places[{{ $i }}][id]" value="{{ $p['id'] ?? '' }}">
    <div class="row g-2 align-items-end">
        <div class="col-md-9">
            <label class="form-label small">Place to visit</label>
            <input name="places[{{ $i }}][name]" value="{{ $p['name'] ?? '' }}" maxlength="160" placeholder="For example: Jew Town"
                   class="form-control place-name @error('places.' . $i . '.name') is-invalid @enderror">
            @error('places.' . $i . '.name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        {{-- <div class="col-md-2">
            <label class="form-label small">Price</label>
            <div class="input-group">
                <span class="input-group-text">{{ $symbol }}</span>
                <input name="places[{{ $i }}][price]" value="{{ $p['price'] ?? 0 }}" type="number" step="0.01" min="0"
                       class="form-control place-price @error('places.' . $i . '.price') is-invalid @enderror">
            </div>
            @error('places.' . $i . '.price')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label class="form-label small">Short note <span class="text-secondary">(optional)</span></label>
            <input name="places[{{ $i }}][description]" value="{{ $p['description'] ?? '' }}" maxlength="255" class="form-control" placeholder="Opening hours, duration...">
        </div> --}}
        <div class="col-md-1">
            <input type="hidden" name="places[{{ $i }}][is_active]" value="0">
            <div class="form-check mb-2">
                <input class="form-check-input place-active" type="checkbox" name="places[{{ $i }}][is_active]" value="1" id="place-active-{{ $i }}" @checked((bool) ($p['is_active'] ?? true))>
                <label class="form-check-label small" for="place-active-{{ $i }}" title="Untick to hide this place on the website">Shown</label>
            </div>
        </div>
        <div class="col-md-2 text-end">
            <div class="btn-group btn-group-sm" role="group" aria-label="Place controls">
                <button type="button" class="btn btn-outline-secondary" data-move="up" aria-label="Move place up">Up</button>
                <button type="button" class="btn btn-outline-secondary" data-move="down" aria-label="Move place down">Down</button>
                <button type="button" class="btn btn-outline-danger" data-remove aria-label="Remove place">Remove</button>
            </div>
        </div>
    </div>
</div>
