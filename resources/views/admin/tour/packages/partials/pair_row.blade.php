{{-- $field, $k, $row = [title, text] --}}
<div class="row g-2 mb-2 fact-row">
    <div class="col-md-4"><input type="text" name="{{ $field }}[{{ $k }}][title]" maxlength="400" class="form-control" placeholder="Heading" value="{{ $row['title'] ?? '' }}"></div>
    <div class="col-md-7"><textarea name="{{ $field }}[{{ $k }}][text]" rows="2" maxlength="1500" class="form-control" placeholder="Details">{{ $row['text'] ?? '' }}</textarea></div>
    <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-row" title="Remove">&times;</button></div>
</div>
