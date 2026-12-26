{{-- $i = index, $fact = array --}}
<div class="row g-2 mb-2 fact-row">
    <div class="col-md-4">
        <input type="text" name="facts[{{ $i }}][label]" class="form-control" value="{{ $fact['label'] ?? '' }}" placeholder="Label, e.g. Best months">
    </div>
    <div class="col-md-7">
        <input type="text" name="facts[{{ $i }}][value]" maxlength="400" class="form-control" value="{{ $fact['value'] ?? '' }}" placeholder="Value, e.g. September to March">
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-outline-danger w-100 remove-row" title="Remove">&times;</button>
    </div>
</div>
