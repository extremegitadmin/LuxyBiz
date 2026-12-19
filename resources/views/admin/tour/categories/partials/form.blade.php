<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                <input type="text" id="category_name" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $category->name) }}" placeholder="e.g. Travel Package" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label" for="slug">Slug</label>
                <input type="text"
                    id="category_slug"
                    name="slug"
                    class="form-control @error('slug') is-invalid @enderror"
                    value="{{ old('slug', $category->slug) }}"
                    placeholder="Auto-generated slug">
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label class="form-label" for="short_description">Short description</label>
                <textarea id="short_description" name="short_description" rows="3" maxlength="500"
                          class="form-control @error('short_description') is-invalid @enderror">{{ old('short_description', $category->short_description) }}</textarea>
                @error('short_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label" for="image">Image</label>
                <input type="file" id="image" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror

                @if ($category->exists && $category->image_url)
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

            <div class="col-md-3">
                <label class="form-label" for="sort_order">Sort order</label>
                <input type="number" min="0" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
                       value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Lower numbers show first.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label d-block">Status</label>
                <input type="hidden" name="status" value="0">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="status" value="1" id="status"
                           @checked(old('status', $category->exists ? $category->status : true))>
                    <label class="form-check-label" for="status">Active</label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $category->exists ? 'Save changes' : 'Create category' }}</button>
    <a href="{{ route('admin.tour-categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const nameInput = document.getElementById('category_name');
    const slugInput = document.getElementById('category_slug');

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