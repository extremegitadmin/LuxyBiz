
@extends('admin.layouts.master')

@section('title', 'Objectives')

@php
    $isAdmin = auth()->user()?->is_super == 1;

    $canCreate = $isAdmin || auth()->user()->can('admin.objectives.create');
    $canEdit = $isAdmin || auth()->user()->can('admin.objectives.edit');
    $canDelete = $isAdmin || auth()->user()->can('admin.objectives.destroy');
@endphp

@section('content')

<div class="container-fluid">

    {{-- PAGE HEADER --}}
    <h1 class="page-title h3 mb-1">Objectives</h1>

    <p class="text-secondary mb-3">
        The goals visitors can filter tours by on the website, such as Wellness or Adventure.
    </p>


    {{-- ADD OBJECTIVE SECTION --}}
    @if($canCreate)

        <form method="POST"
              action="{{ route('admin.objectives.store') }}"
              class="panel panel-body mb-3 d-flex gap-2 align-items-end"
              style="max-width:520px">

            @csrf

            <div class="flex-grow-1">

                <label class="form-label small" for="name">
                    New objective
                </label>

                <input id="name"
                       name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       maxlength="80"
                       required>

                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <button type="submit" class="btn btn-primary">
                Add
            </button>

        </form>

    @endif


    {{-- OBJECTIVES TABLE --}}
    <div class="panel" style="max-width:720px">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Tours</th>

                        @if($canEdit || $canDelete)
                            <th class="text-end">Actions</th>
                        @endif
                    </tr>
                </thead>

                <tbody>

                    @forelse ($objectives as $o)

                        <tr>

                            {{-- OBJECTIVE NAME --}}
                            <td>

                                @if($canEdit)

                                    <input form="obj-{{ $o->id }}"
                                           name="name"
                                           value="{{ $o->name }}"
                                           class="form-control form-control-sm"
                                           aria-label="Objective name"
                                           required
                                           maxlength="80">

                                @else

                                    {{ $o->name }}

                                @endif

                            </td>


                            {{-- TOUR COUNT --}}
                            <td>
                                {{ $o->tours_count }}
                            </td>


                            {{-- ACTIONS --}}
                            @if($canEdit || $canDelete)

                                <td class="text-end text-nowrap">

                                    {{-- RENAME --}}
                                    @if($canEdit)

                                        <form id="obj-{{ $o->id }}"
                                              method="POST"
                                              action="{{ route('admin.objectives.update', $o) }}"
                                              class="d-inline">

                                            @csrf
                                            @method('PUT')

                                            <button type="submit" class="btn btn-sm btn-primary">
                                                Rename
                                            </button>

                                        </form>

                                    @endif


                                    {{-- DELETE --}}
                                    @if($canDelete)

                                        <form method="POST"
                                              action="{{ route('admin.objectives.destroy', $o) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Delete this objective?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    @disabled($o->tours_count > 0)
                                                    title="{{ $o->tours_count > 0 ? 'In use by tours' : 'Delete objective' }}">

                                                Delete

                                            </button>

                                        </form>

                                    @endif

                                </td>

                            @endif

                        </tr>

                    @empty

                        <tr>
                            <td colspan="{{ ($canEdit || $canDelete) ? 3 : 2 }}"
                                class="p-4 text-secondary">

                                No objectives yet.

                                @if($canCreate)
                                    Add the first one above.
                                @endif

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection
