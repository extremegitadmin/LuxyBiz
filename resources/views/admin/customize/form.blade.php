@extends('admin.layouts.master')

@php
    $isEdit = $package->exists;
    $field = fn (string $name) => old($name, $package->{$name});

    $places = old('places', $package->places->map(fn ($pl) => [
        'id' => $pl->id, 'name' => $pl->name, 'description' => $pl->description,
        'price' => $pl->price, 'is_active' => $pl->is_active,
    ])->all());
    if (! $places) {
        $places = [['is_active' => true, 'price' => 0]];   // start a new package with one empty row
    }
@endphp
@section('title', $isEdit ? 'Edit package' : 'Add package')

@section('content')
<div class="d-flex align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">{{ $isEdit ? $package->name : 'Add package' }}</h1>
    @if ($isEdit)
        @if ($package->is_active)<span class="badge text-bg-success">Visible</span>@else<span class="badge text-bg-secondary">Hidden</span>@endif
    @endif
    <a href="{{ route('admin.customize.index') }}" class="btn btn-primary ms-auto">Back to packages</a>
</div>

<form class="row-g3" method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.customize.update', $package) : route('admin.customize.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-12">
            <div class="card">                
                <div class="card-body row g-3">
                    <h5>Package</h5>
                    <div class="col-md-6">
                        <label class="form-label" for="tour_category_id">Tour category</label>
                        <select id="tour_category_id" name="tour_category_id" class="form-select @error('tour_category_id') is-invalid @enderror" required>
                            <option value="">Select category</option>
                            @foreach ($tourCategories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) $field('tour_category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('tour_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tour_package_id">Tour package</label>
                        <select id="tour_package_id" name="tour_package_id" class="form-select @error('tour_package_id') is-invalid @enderror" data-selected="{{ $field('tour_package_id') }}" required>
                            <option value="">Select tour package</option>
                        </select>
                        @error('tour_package_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="sort_order">Display order</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" class="form-control" value="{{ $field('sort_order') ?? 0 }}">
                        <div class="form-text">Lowest number first.</div>
                    </div>
                    <div class="col-md-3 align-self-center">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $package->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Visible on website</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" rows="3" maxlength="2000" class="form-control @error('description') is-invalid @enderror" placeholder="One or two lines shown on the website card">{{ $field('description') }}</textarea>
                    </div>
                    {{-- <div class="col-md-6">
                        <label class="form-label" for="image">Card photo <span class="text-secondary">(optional)</span></label>
                        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror">
                        <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div>
                        @if ($isEdit && $package->image_url)
                            <div class="d-flex align-items-center gap-3 mt-2">
                                <img src="{{ $package->image_url }}" alt="" width="64" height="64" class="rounded" style="object-fit:cover">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image"><label class="form-check-label" for="remove_image">Remove this photo</label></div>
                            </div>
                        @endif
                    </div> --}}                    
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex align-items-center">
                    <h5>Places to visit</h5>
                    <span class="ms-2 small text-secondary" id="places-summary"></span>
                </div>
                <div class="card-body">
                    <p class="text-secondary small">One row per place. Visitors can tick these in the popup. Use a price of 0 for free places. Use Up and Down to change the order.</p>
                    @error('places')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div id="places">
                        @foreach ($places as $i => $p)
                            @include('admin.customize._place', ['i' => $i, 'p' => $p, 'symbol' => $symbol])
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary" id="add-place"><i class="bi bi-plus-lg me-1"></i>Add place</button>
                    <template id="place-template">@include('admin.customize._place', ['i' => '__i__', 'p' => ['is_active' => true, 'price' => 0], 'symbol' => $symbol])</template>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Create package' }}</button>
                <a href="{{ route('admin.customize.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>

        {{-- <div class="col-lg-4">
            <div class="card" style="position:sticky;top:1rem">
                <div class="card-header fw-semibold">Website preview</div>
                <div class="card-body">
                    <div class="border rounded p-3" id="preview-card">
                        <div class="fw-semibold fs-5" id="pv-name">Package name</div>
                        <div class="small text-secondary text-uppercase mt-3" id="pv-category" style="letter-spacing:.06em">Category</div>
                        <div class="small mt-1" id="pv-description">Description appears here.</div>
                    </div>
                    <div class="small text-secondary mt-3">Popup lists the places that are ticked as Shown:</div>
                    <ul class="list-unstyled small mt-2 mb-0" id="pv-places"></ul>
                </div>
            </div>
        </div> --}}
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    // Tour package list depends on the selected tour category.
    var tourPackages = @json($tourPackages);
    var catSelect = document.getElementById('tour_category_id');
    var pkgSelect = document.getElementById('tour_package_id');

    function fillPackages(selected) {
        var matches = tourPackages.filter(function (p) { return String(p.tour_category_id) === catSelect.value; });
        var first = !catSelect.value ? 'Select a category first' : (matches.length ? 'Select tour package' : 'No packages in this category');
        pkgSelect.innerHTML = '';
        pkgSelect.add(new Option(first, ''));
        matches.forEach(function (p) {
            pkgSelect.add(new Option(p.name, p.id, false, String(p.id) === String(selected)));
        });
        pkgSelect.disabled = !matches.length;
    }

    catSelect.addEventListener('change', function () { fillPackages(''); });
    fillPackages(pkgSelect.dataset.selected);

    var symbol = @json($symbol);
    var list = document.getElementById('places');
    var tpl = document.getElementById('place-template');
    var counter = list.querySelectorAll('[data-place]').length + 1000;

    function money(v) {
        var n = parseFloat(v);
        if (isNaN(n)) n = 0;
        return symbol + (n % 1 === 0 ? n.toFixed(0) : n.toFixed(2));
    }

    function refresh() {
        var rows = list.querySelectorAll('[data-place]');
        var prices = [], items = [];
        rows.forEach(function (row) {
            var name = row.querySelector('.place-name').value.trim();
            var price = parseFloat(row.querySelector('.place-price').value);
            if (!isNaN(price)) prices.push(price);
            if (name && row.querySelector('.place-active').checked) items.push([name, row.querySelector('.place-price').value]);
        });

        var summary = rows.length + (rows.length === 1 ? ' place' : ' places');
        if (prices.length) {
            var min = Math.min.apply(null, prices), max = Math.max.apply(null, prices);
            summary += ' · ' + money(min) + (min !== max ? ' to ' + money(max) : '');
        }
        document.getElementById('places-summary').textContent = summary;

        var ul = document.getElementById('pv-places');
        if (!ul) return;   // preview card is commented out
        ul.innerHTML = '';
        items.forEach(function (it) {
            var li = document.createElement('li');
            li.className = 'd-flex justify-content-between border rounded px-2 py-1 mb-1';
            var a = document.createElement('span'); a.textContent = it[0];
            var b = document.createElement('span'); b.textContent = money(it[1]);
            li.appendChild(a); li.appendChild(b); ul.appendChild(li);
        });

        document.getElementById('pv-name').textContent = pkgSelect.value ? pkgSelect.options[pkgSelect.selectedIndex].text : 'Package name';
        document.getElementById('pv-category').textContent = catSelect.value ? catSelect.options[catSelect.selectedIndex].text : 'Category';
        document.getElementById('pv-description').textContent = document.getElementById('description').value || 'Description appears here.';
    }

    document.getElementById('add-place').addEventListener('click', function () {
        list.insertAdjacentHTML('beforeend', tpl.innerHTML.split('__i__').join(counter++));
        refresh();
        list.lastElementChild.querySelector('.place-name').focus();
    });

    list.addEventListener('click', function (e) {
        var row = e.target.closest('[data-place]');
        if (!row) return;
        if (e.target.closest('[data-remove]')) {
            if (list.querySelectorAll('[data-place]').length === 1) { alert('A package needs at least one place.'); return; }
            if (confirm('Remove this place?')) { row.remove(); refresh(); }
            return;
        }
        var mv = e.target.closest('[data-move]');
        if (!mv) return;
        if (mv.dataset.move === 'up' && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
        else if (mv.dataset.move === 'down' && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
        refresh();
    });

    document.addEventListener('input', refresh);
    document.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush