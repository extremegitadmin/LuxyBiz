@extends('admin.layouts.master')

@php
    $isEdit = $package->exists;
    $field = fn (string $name) => old($name, $package->{$name});

    $places = old('places', $package->places->map(fn ($pl) => [
        'id' => $pl->id, 'name' => $pl->name, 'is_active' => $pl->is_active,
    ])->all());
    if (! $places) {
        $places = [['is_active' => true]];   // start a new package with one empty row
    }
@endphp
@section('title', $isEdit ? 'Edit package' : 'Add package')

@section('content')
<div class="d-flex align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">{{ $isEdit ? $packageTitle : 'Add package' }}</h1>
    @if ($isEdit)
        @if ($package->is_active)<span class="badge text-bg-success">Visible</span>@else<span class="badge text-bg-secondary">Hidden</span>@endif
    @endif
    <a href="{{ route('admin.customize.index') }}" class="btn btn-primary ms-auto">Back to packages</a>
</div>

<form class="row-g3" method="POST" action="{{ $isEdit ? route('admin.customize.update', $package) : route('admin.customize.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-12">
            <div class="card">                
                <div class="card-body row g-3">
                    <h5>Package</h5>
                    @if ($isEdit)
                    <div class="col-md-6">
                        <label class="form-label">Tour category</label>
                        <input class="form-control" value="{{ $categoryTitle }}" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tour package</label>
                        <input class="form-control" value="{{ $packageTitle }}" disabled>
                    </div>
                    @else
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
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex align-items-center">
                    <h5>Places to visit</h5>
                    <span class="ms-2 small text-secondary" id="places-summary"></span>
                </div>
                <div class="card-body">
                    <p class="text-secondary small">One row per place. Visitors can tick these in the popup. Use Up and Down to change the order.</p>
                    @error('places')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div id="places">
                        @foreach ($places as $i => $p)
                            @include('admin.customize._place', ['i' => $i, 'p' => $p])
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary" id="add-place"><i class="bi bi-plus-lg me-1"></i>Add place</button>
                    <template id="place-template">@include('admin.customize._place', ['i' => '__i__', 'p' => ['is_active' => true]])</template>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary">{{ $isEdit ? 'Save places' : 'Create package' }}</button>
                <a href="{{ route('admin.customize.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>

    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    // Tour package list depends on the selected tour category (add screen only).
    var catSelect = document.getElementById('tour_category_id');
    if (catSelect) {
        var tourPackages = @json($tourPackages ?? []);
        var pkgSelect = document.getElementById('tour_package_id');

        var fillPackages = function (selected) {
            var matches = tourPackages.filter(function (p) { return String(p.tour_category_id) === catSelect.value; });
            var first = !catSelect.value ? 'Select a category first' : (matches.length ? 'Select tour package' : 'No packages left to add in this category');
            pkgSelect.innerHTML = '';
            pkgSelect.add(new Option(first, ''));
            matches.forEach(function (p) {
                pkgSelect.add(new Option(p.name, p.id, false, String(p.id) === String(selected)));
            });
            pkgSelect.disabled = !matches.length;
        };

        catSelect.addEventListener('change', function () { fillPackages(''); });
        fillPackages(pkgSelect.dataset.selected);
    }

    var list = document.getElementById('places');
    var tpl = document.getElementById('place-template');
    var counter = list.querySelectorAll('[data-place]').length + 1000;

    function refresh() {
        var count = list.querySelectorAll('[data-place]').length;
        document.getElementById('places-summary').textContent = count + (count === 1 ? ' place' : ' places');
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
    });

    refresh();
})();
</script>
@endpush