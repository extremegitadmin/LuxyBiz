@extends('admin.layouts.master')

@php
    $isEdit = $package->exists;
    $field = fn (string $name) => old($name, $package->{$name});

    $places = old('places', $package->places->map(fn ($pl) => [
        'id' => $pl->id, 'day' => $pl->day_number, 'name' => $pl->name, 'is_active' => $pl->is_active,
    ])->all());
    if (! $places) {
        $places = [['is_active' => true, 'day' => 1]];   // start a new package with one empty row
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
                    <h5>Day-wise options</h5>
                    <span class="ms-2 small text-secondary" id="places-summary"></span>
                </div>
                <div class="card-body">
                    <p class="text-secondary small">Add the options for each day. The number of days comes from the tour package.</p>
                    @error('places')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    @if ($errors->has('places.*'))<div class="alert alert-danger py-2">{{ $errors->first('places.*') }}</div>@endif
                    <div id="days"></div>
                    <div id="places" class="d-none">
                        @foreach ($places as $i => $p)
                            @include('admin.customize._place', ['i' => $i, 'p' => $p])
                        @endforeach
                    </div>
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

    var holder = document.getElementById('places');   // rows waiting to be placed in a day
    var daysBox = document.getElementById('days');
    var tpl = document.getElementById('place-template');
    var counter = holder.querySelectorAll('[data-place]').length + 1000;
    var editDays = @json($days ?? 0);

    function totalDays() {
        if (!catSelect) return editDays;
        var chosen = tourPackages.find(function (p) { return String(p.id) === pkgSelect.value; });
        return chosen ? chosen.days : 0;
    }

    function buildDays() {
        daysBox.querySelectorAll('[data-place]').forEach(function (row) { holder.appendChild(row); });
        daysBox.innerHTML = '';
        var n = totalDays();
        for (var d = 1; d <= n; d++) {
            daysBox.insertAdjacentHTML('beforeend',
                '<div class="border rounded p-3 mb-3"><h6>Day ' + d + '</h6><div data-rows="' + d + '"></div>' +
                '<button type="button" class="btn btn-sm btn-outline-primary" data-add="' + d + '">Add option</button></div>');
        }
        if (!n) daysBox.textContent = pkgSelect && !pkgSelect.value ? 'Select a tour package to see its days.' : 'This tour package has no days set.';
        else holder.querySelectorAll('[data-place]').forEach(function (row) {
            var input = row.querySelector('.place-day');
            input.value = Math.min(Math.max(parseInt(input.value, 10) || 1, 1), n);
            daysBox.querySelector('[data-rows="' + input.value + '"]').appendChild(row);
        });
        refresh();
    }

    function refresh() {
        var count = document.querySelectorAll('#days [data-place], #places [data-place]').length;
        document.getElementById('places-summary').textContent = totalDays() + ' days · ' + count + ' options';
    }

    daysBox.addEventListener('click', function (e) {
        var add = e.target.closest('[data-add]');
        if (add) {
            var target = daysBox.querySelector('[data-rows="' + add.dataset.add + '"]');
            target.insertAdjacentHTML('beforeend', tpl.innerHTML.split('__i__').join(counter++));
            target.lastElementChild.querySelector('.place-day').value = add.dataset.add;
            target.lastElementChild.querySelector('.place-name').focus();
            refresh();
            return;
        }
        var row = e.target.closest('[data-place]');
        if (!row) return;
        if (e.target.closest('[data-remove]')) {
            if (confirm('Remove this option?')) { row.remove(); refresh(); }
            return;
        }
        var mv = e.target.closest('[data-move]');
        if (!mv) return;
        var rows = row.parentNode;
        if (mv.dataset.move === 'up' && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
        else if (mv.dataset.move === 'down' && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
    });

    if (catSelect) {
        catSelect.addEventListener('change', buildDays);
        pkgSelect.addEventListener('change', buildDays);
    }
    buildDays();
})();
</script>
@endpush