{{-- Include this inside the existing Tour create/edit form. --}}
<div class="col-md-6">
    <label for="package_type" class="form-label">Package Type *</label>
    <select name="package_type" id="package_type" class="form-select" required>
        <option value="travel" @selected(old('package_type', $tour->package_type ?? 'travel') === 'travel')>Travel Package</option>
        <option value="wellness" @selected(old('package_type', $tour->package_type ?? 'travel') === 'wellness')>Wellness Package</option>
        <option value="combined" @selected(old('package_type', $tour->package_type ?? 'travel') === 'combined')>Combined Travel + Wellness Package</option>
    </select>
    @error('package_type') <small class="text-danger">{{ $message }}</small> @enderror
    <small class="text-muted">Package options available for this tour are controlled by this selection.</small>
</div>
