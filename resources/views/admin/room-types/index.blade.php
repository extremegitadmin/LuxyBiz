@extends('admin.layouts.master')
@section('title', 'Room types')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Room types</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger"><strong>Please fix the following:</strong>
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="alert alert-light border small">
        The price of a booking starts from the tour tier's 1st-adult (single room) price. In a 2-adult room, the 2nd adult pays the amount set here:
        a <strong>percentage of the 1st adult's price</strong> or a <strong>flat amount</strong>. Children under 12 are free up to the number set per room.
    </div>

    @can('admin.room_types.create')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-3">Add room type</h5>
            <form class="row g-3" method="POST" action="{{ route('admin.room-types.store') }}">
                @csrf
                <div class="col-md-4"><label class="form-label" for="r-name">Name shown to customers</label>
                    <input id="r-name" name="name" class="form-control" required maxlength="80" value="{{ old('name') }}"></div>
                <div class="col-md-2"><label class="form-label" for="r-adults">Adults in room</label>
                    <select id="r-adults" name="adults" class="form-select"><option value="1" @selected(old('adults') == 1)>1</option><option value="2" @selected(old('adults') == 2)>2</option></select></div>
                <div class="col-md-3"><label class="form-label" for="r-mode">2nd adult pays</label>
                    <select id="r-mode" name="second_adult_mode" class="form-select"><option value="">n/a (1-adult room)</option>
                        <option value="percent" @selected(old('second_adult_mode') === 'percent')>Percentage of 1st adult</option>
                        <option value="flat" @selected(old('second_adult_mode') === 'flat')>Flat amount</option></select></div>
                <div class="col-md-3"><label class="form-label" for="r-val">Percentage or amount</label>
                    <input id="r-val" name="second_adult_value" type="number" step="0.01" min="0" class="form-control" value="{{ old('second_adult_value') }}"></div>
                <div class="col-md-3"><label class="form-label" for="r-free">Free children per room</label>
                    <input id="r-free" name="free_children" type="number" min="0" max="3" class="form-control" required value="{{ old('free_children', 1) }}"></div>
                <div class="col-md-3"><label class="form-label" for="r-fee">Extra child / bed fee (optional)</label>
                    <input id="r-fee" name="extra_child_fee" type="number" step="0.01" min="0" class="form-control" value="{{ old('extra_child_fee') }}"></div>
                <div class="col-12"><button class="btn btn-primary px-4">Save</button></div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3">Room types</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle" style="width:100%">
                    <thead><tr><th>Name</th><th>Code</th><th style="width:90px">Adults</th><th>2nd adult pays</th><th style="width:140px">Value</th>
                        <th style="width:110px">Free children</th><th style="width:130px">Extra child fee</th><th style="width:80px">Order</th><th style="width:80px">Active</th>
                        @canany(['admin.room_types.edit', 'admin.room_types.delete'])<th class="text-end">Actions</th>@endcanany</tr></thead>
                    <tbody>
                    @foreach ($types as $t)
                        @php $f = 'rt-'.$t->id; @endphp
                        <tr>
                            @can('admin.room_types.edit')
                                <td><input form="{{ $f }}" name="name" class="form-control" required maxlength="80" value="{{ $t->name }}" aria-label="Name"></td>
                                <td><code>{{ $t->code }}</code>@if ($t->is_system)<div class="small text-secondary">Base room</div>@endif</td>
                                <td>@if ($t->is_system){{ $t->adults }}@else
                                    <select form="{{ $f }}" name="adults" class="form-select" aria-label="Adults"><option value="1" @selected($t->adults === 1)>1</option><option value="2" @selected($t->adults === 2)>2</option></select>@endif</td>
                                <td><select form="{{ $f }}" name="second_adult_mode" class="form-select" aria-label="2nd adult pays" @disabled($t->adults < 2 && $t->is_system)>
                                    <option value="">n/a</option>
                                    <option value="percent" @selected($t->second_adult_mode === 'percent')>Percentage</option>
                                    <option value="flat" @selected($t->second_adult_mode === 'flat')>Flat amount</option></select></td>
                                <td><input form="{{ $f }}" name="second_adult_value" type="number" step="0.01" min="0" class="form-control" value="{{ $t->second_adult_value }}" aria-label="Value" @disabled($t->adults < 2 && $t->is_system)></td>
                                <td><input form="{{ $f }}" name="free_children" type="number" min="0" max="3" class="form-control" required value="{{ $t->free_children }}" aria-label="Free children"></td>
                                <td><input form="{{ $f }}" name="extra_child_fee" type="number" step="0.01" min="0" class="form-control" value="{{ $t->extra_child_fee }}" aria-label="Extra child fee"></td>
                                <td><input form="{{ $f }}" name="sort_order" type="number" min="0" class="form-control" value="{{ $t->sort_order }}" aria-label="Order"></td>
                                <td class="text-center"><input form="{{ $f }}" type="checkbox" name="is_active" value="1" class="form-check-input" @checked($t->is_active) @disabled($t->is_system) aria-label="Active"></td>
                            @else
                                <td>{{ $t->name }}</td><td><code>{{ $t->code }}</code></td><td>{{ $t->adults }}</td>
                                <td>{{ $t->second_adult_mode ? ucfirst($t->second_adult_mode) : '-' }}</td><td>{{ $t->second_adult_value ?? '-' }}</td>
                                <td>{{ $t->free_children }}</td><td>{{ $t->extra_child_fee ?? '-' }}</td><td>{{ $t->sort_order }}</td><td>{{ $t->is_active ? 'Yes' : 'No' }}</td>
                            @endcan
                            @canany(['admin.room_types.edit', 'admin.room_types.delete'])
                                <td class="text-end text-nowrap">
                                    @can('admin.room_types.edit')
                                        <form id="{{ $f }}" method="POST" action="{{ route('admin.room-types.update', $t) }}" class="d-inline">@csrf @method('PUT')
                                            <button class="btn btn-sm btn-primary">Save</button></form>
                                    @endcan
                                    @can('admin.room_types.delete')
                                        @unless ($t->is_system)
                                            <form method="POST" action="{{ route('admin.room-types.destroy', $t) }}" class="d-inline" onsubmit="return confirm('Delete this room type?')">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                        @endunless
                                    @endcan
                                </td>
                            @endcanany
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
