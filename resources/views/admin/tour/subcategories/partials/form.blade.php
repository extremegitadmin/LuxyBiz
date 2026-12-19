<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="tour_category_id">Category <span class="text-danger">*</span></label>
                <select id="tour_category_id" name="tour_category_id" class="form-select @error('tour_category_id') is-invalid @enderror" required>
                    <option value="">Select category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('tour_category_id', $subcategory->tour_category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('tour_category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label" for="name">Subcategory <span class="text-danger">*</span></label>
                <input type="text" id="subcategory_name" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $subcategory->name) }}" placeholder="e.g. Highlands" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label" for="slug">Slug</label>
                <input type="text"
                id="subcategory_slug"
                name="slug"
                class="form-control @error('slug') is-invalid @enderror"
                value="{{ old('slug', $subcategory->slug) }}"
                placeholder="Auto-generated slug">
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label" for="sort_order">Sort order</label>
                <input type="number" min="0" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
                       value="{{ old('sort_order', $subcategory->sort_order ?? 0) }}">
                @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Lower numbers show first.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label d-block">Status</label>
                <input type="hidden" name="status" value="0">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="status" value="1" id="status"
                           @checked(old('status', $subcategory->exists ? $subcategory->status : true))>
                    <label class="form-check-label" for="status">Active</label>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="image">Image <span class="text-muted small">(optional)</span></label>
                <input type="file" id="image" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror

                @if ($subcategory->exists && $subcategory->image)
                    <div class="mt-2">
                        <img src="{{ asset('storage/' . $category->image) }}" alt="" class="img-thumbnail" style="max-height:120px">
                        <input type="hidden" name="remove_image" value="0">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                            <label class="form-check-label" for="remove_image">Remove current image</label>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $subcategory->exists ? 'Save changes' : 'Create subcategory' }}</button>
    <a href="{{ route('admin.tour-subcategories.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const nameInput = document.getElementById('subcategory_name');
    const slugInput = document.getElementById('subcategory_slug');

    let manuallyEdited = false;

    function generateSlug(value) {
        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    slugInput.addEventListener('input', function () {
        manuallyEdited = true;
    });

    nameInput.addEventListener('input', function () {
        if (!manuallyEdited) {
            slugInput.value = generateSlug(nameInput.value);
        }
    });

});
</script>