{{-- $t = tier index, $field = included|excluded, $k = row index, $value = string --}}
<div class="input-group mb-2 item-row">
    <input type="text" name="{{ $inputBase ?? "tiers[{$t}][{$field}]" }}[{{ $k }}]" maxlength="400" class="form-control" value="{{ $value ?? '' }}" placeholder="One item per line">
    <button type="button" class="btn btn-outline-danger remove-row" title="Remove">&times;</button>
</div>
