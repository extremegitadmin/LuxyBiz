@extends('admin.layouts.master')

@php
    $isAdmin = auth()->user()?->is_super == 1;

    $canCreate = $isAdmin || auth()->user()->can('admin.tour-packages.create');
    $canEdit = $isAdmin || auth()->user()->can('admin.tour-packages.edit');
    $canDelete = $isAdmin || auth()->user()->can('admin.tour-packages.destroy');
    $canPublish = $isAdmin || auth()->user()->can('admin.tour-packages.publish');
@endphp

@push('css')
<style>
.pk{--line:#e3e9ef;--ink:#16263d;--muted:#6b7a90;--brand:#1e5874}
.pk-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px}
.pk-head h4{margin:0;font-weight:700}
.pk-bar{background:var(--bs-body-bg);border:1px solid var(--line);border-radius:14px;padding:12px;margin-bottom:20px}
.pk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:20px}
.pk-card{display:flex;flex-direction:column;background:var(--bs-body-bg);border:1px solid var(--line);border-radius:16px;overflow:hidden;transition:box-shadow .2s}
.pk-card:hover{box-shadow:0 10px 26px rgba(22,38,61,.12)}
.pk-cover{position:relative;aspect-ratio:16/9;background:linear-gradient(135deg,#1e5874,#6babc1);display:flex;align-items:center;justify-content:center}
.pk-cover img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.pk-cover>i{font-size:46px;color:rgba(255,255,255,.7)}
.pk-badge{position:absolute;top:10px;display:inline-flex;align-items:center;gap:4px;border-radius:20px;padding:4px 10px;font-size:12px;font-weight:600;background:#fff;color:#56657a}
.pk-badge i{font-size:15px}
.pk-badge.status{left:10px}
.pk-badge.live{color:#1b7446}
.pk-badge.featured{right:10px;background:#ffc53d;color:#4a3300}
.pk-body{padding:14px 16px;flex:1}
.pk-cat{font-size:12px;color:var(--brand);font-weight:600}
.pk-title{font-size:16px;font-weight:700;margin:4px 0 2px;color:var(--bs-emphasis-color)}
.pk-code{font-size:12px;color:var(--muted)}
.pk-meta{display:flex;flex-wrap:wrap;gap:6px 14px;margin:12px 0;font-size:13px;color:var(--muted)}
.pk-meta span{display:inline-flex;align-items:center;gap:4px}
.pk-meta i{font-size:16px}
.pk-price{font-size:19px;font-weight:700;color:var(--bs-emphasis-color)}
.pk-price small{font-size:12px;font-weight:400;color:var(--muted)}
.pk-links{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
.pk-links a{display:inline-flex;align-items:center;gap:4px;font-size:12px;padding:5px 9px;border-radius:8px;background:rgba(30,88,116,.08);color:var(--brand);text-decoration:none}
.pk-links a:hover{background:var(--brand);color:#fff}
.pk-links i{font-size:14px}
.pk-foot{display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--line);flex-wrap:wrap}
.pk-foot form{margin:0;flex:1}
.pk-foot .btn{display:inline-flex;align-items:center;justify-content:center;gap:5px;border-radius:9px}
.pk-foot i{font-size:17px}
.pk-empty{text-align:center;padding:50px 20px;border:1px dashed var(--line);border-radius:16px;color:var(--muted)}
[data-bs-theme="dark"] .pk{--line:var(--bs-border-color);--brand:#7cc0d6}
</style>
@endpush

@section('content')

<div class="container-fluid pk">

    {{-- PAGE HEADER --}}
    <div class="pk-head">
        <div>
            <h4>Tour packages</h4>
            <div class="text-muted small">
                {{ $packages->total() }} package(s)
                {{ $filtering ? 'found' : 'in your catalogue' }}
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($canEdit)
                <a href="{{ route('admin.tour-packages.export', request()->only('search', 'category')) }}"
                   class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                    <i class="material-icons-outlined" style="font-size:18px">download</i>
                    Export Excel
                </a>
            @endif

            @if($canCreate)
                <a href="{{ route('admin.tour-packages.template') }}"
                   class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                    <i class="material-icons-outlined" style="font-size:18px">description</i>
                    Template
                </a>
            @endif

            @if($canCreate && $canEdit)
                <form method="POST"
                      action="{{ route('admin.tour-packages.import') }}"
                      enctype="multipart/form-data"
                      class="m-0">
                    @csrf
                    <label class="btn btn-outline-primary d-inline-flex align-items-center gap-1 m-0">
                        <i class="material-icons-outlined" style="font-size:18px">upload</i>
                        Import Excel
                        <input type="file"
                               name="file"
                               accept=".xlsx"
                               class="d-none"
                               onchange="if (confirm('Import this file? Existing packages in it will be overwritten.')) { this.form.submit() } else { this.value = '' }">
                    </label>
                </form>
            @endif

            @if($canCreate)
                <a href="{{ route('admin.tour-packages.create') }}"
                   class="btn btn-primary d-inline-flex align-items-center gap-1">
                    <i class="material-icons-outlined" style="font-size:18px">add</i>
                    Add tour package
                </a>
            @endif
        </div>
    </div>

    @include('admin.tour.partials.alerts')


    {{-- SEARCH AND FILTER --}}
    <form method="GET"
          action="{{ route('admin.tour-packages.index') }}"
          class="pk-bar row g-2 mx-0">

        <div class="col-md-6">
            <input type="search"
                   name="search"
                   value="{{ $search }}"
                   class="form-control"
                   placeholder="Search by name, code or category"
                   aria-label="Search packages">
        </div>

        <div class="col-md-3">
            <select name="category"
                    class="form-select"
                    aria-label="Category"
                    onchange="this.form.submit()">

                <option value="">All categories</option>

                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected($categoryId === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach

            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill">
                Search
            </button>

            @if ($filtering)
                <a href="{{ route('admin.tour-packages.index') }}"
                   class="btn btn-light border">
                    Clear
                </a>
            @endif
        </div>
    </form>


    {{-- EMPTY STATE --}}
    @if ($packages->isEmpty())

        <div class="pk-empty">
            <i class="material-icons-outlined" style="font-size:40px">luggage</i>

            <div class="fw-bold mt-2">
                {{ $filtering ? 'No packages match your search' : 'No tour packages yet' }}
            </div>

            <div class="small">
                {{ $filtering ? 'Try another name, code or category.' : 'Add your first tour package to get started.' }}
            </div>

            @if(!$filtering && $canCreate)
                <a href="{{ route('admin.tour-packages.create') }}"
                   class="btn btn-primary btn-sm mt-3">
                    <i class="material-icons-outlined">add</i>
                    Add tour package
                </a>
            @endif
        </div>

    @else

        {{-- PACKAGE CARDS --}}
        <div class="pk-grid">

            @foreach ($packages as $package)

                @php
                    $live = $package->status === 'published';
                    $tiered = $package->usesTiers();
                    $price = $package->startingPrice();

                    $edit = $canEdit
                        ? route('admin.tour-packages.edit', $package)
                        : null;

                    $links = [
                        'basic' => ['info', 'Basic details']
                    ]
                    + ($tiered
                        ? ['tiers' => ['layers', 'Tiers']]
                        : ['details' => ['map', 'Itinerary']])
                    + [
                        'seasons' => ['event', 'Seasons'],
                        'overview' => ['article', 'Overview'],
                        'gallery' => ['photo_library', 'Gallery'],
                        
                    ];
                @endphp

                <div class="pk-card">

                    {{-- COVER IMAGE --}}
                    <div class="pk-cover">

                        <i class="material-icons-outlined">landscape</i>

                        @if ($package->cover_url)
                            <img src="{{ $package->cover_url }}"
                                 alt=""
                                 loading="lazy">
                        @endif

                        <span class="pk-badge status {{ $live ? 'live' : '' }}">
                            <i class="material-icons-outlined">
                                {{ $live ? 'check_circle' : 'edit_note' }}
                            </i>
                            {{ $live ? 'Published' : 'Draft' }}
                        </span>

                        @if ($package->is_featured)
                            <span class="pk-badge featured">
                                <i class="material-icons-outlined">star</i>
                                Featured
                            </span>
                        @endif

                    </div>


                    {{-- PACKAGE DETAILS --}}
                    <div class="pk-body">

                        <div class="pk-cat">
                            {{ $package->category->name ?? 'No category' }}
                            {{ $package->subcategory ? ' / ' . $package->subcategory->name : '' }}
                        </div>

                        <div class="pk-title">
                            {{ $package->title }}
                        </div>

                        <div class="pk-code">
                            {{ $package->tour_code }}
                        </div>


                        {{-- META INFORMATION --}}
                        <div class="pk-meta">

                            <span>
                                <i class="material-icons-outlined">schedule</i>
                                {{ $package->days }} days, {{ $package->nights }} nights
                            </span>

                            <span>
                                <i class="material-icons-outlined">event</i>
                                {{ $package->seasons_count }} seasons
                            </span>

                            @if ($tiered)
                                <span>
                                    <i class="material-icons-outlined">layers</i>
                                    {{ $package->tiers_count }} tiers
                                </span>
                            @endif

                        </div>


                        {{-- PRICE --}}
                        <div class="pk-price">

                            @if ($price)
                                ₹{{ number_format($price) }}
                                <small>
                                    {{ $tiered ? 'lowest tier' : 'default price' }}
                                </small>
                            @else
                                <small>No price set</small>
                            @endif

                        </div>


                        {{-- MANAGEMENT LINKS --}}
                        @if($canEdit)

                            <div class="pk-links">

                                @foreach ($links as $hash => [$icon, $label])

                                    <a href="{{ $edit }}#{{ $hash }}">
                                        <i class="material-icons-outlined">{{ $icon }}</i>
                                        {{ $label }}
                                    </a>

                                @endforeach

                            </div>

                        @endif

                    </div>


                    {{-- ACTION BUTTONS --}}
                    <div class="pk-foot">

                        {{-- EDIT --}}
                        @if($canEdit)

                            <a href="{{ route('admin.tour-packages.edit', $package) }}"
                               class="btn btn-sm btn-outline-primary flex-fill">

                                <i class="material-icons-outlined">edit</i>
                                Edit

                            </a>

                        @endif


                        {{-- PUBLISH / UNPUBLISH --}}
                        @if($canPublish)

                            <form method="POST"
                                  action="{{ route(
                                      $live
                                          ? 'admin.tour-packages.move-to-draft'
                                          : 'admin.tour-packages.publish',
                                      $package
                                  ) }}"
                                  onsubmit="return confirm('{{ $live
                                      ? 'Move this package back to Draft? It will no longer be visible on the website.'
                                      : 'Publish this package? It will become visible on the website.' }}')">

                                @csrf

                                <button type="submit"
                                        class="btn btn-sm w-100 {{ $live ? 'btn-outline-secondary' : 'btn-success' }}">

                                    <i class="material-icons-outlined">
                                        {{ $live ? 'visibility_off' : 'publish' }}
                                    </i>

                                    {{ $live ? 'Unpublish' : 'Publish' }}

                                </button>

                            </form>

                        @endif


                        {{-- DELETE --}}
                        @if($canDelete)

                            <form method="POST"
                                  action="{{ route('admin.tour-packages.destroy', $package) }}"
                                  onsubmit="return confirm('Delete this package with all its details and seasons?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Delete"
                                        aria-label="Delete">

                                    <i class="material-icons-outlined">delete_outline</i>

                                </button>

                            </form>

                        @endif


                        {{-- NO ACCESS MESSAGE --}}
                        @if(!$isAdmin && !$canEdit && !$canPublish && !$canDelete)

                            <span class="text-muted small">
                                You don't have access to manage this package.
                            </span>

                        @endif

                    </div>

                </div>

            @endforeach

        </div>


        {{-- PAGINATION --}}
        <div class="mt-4">
            {{ $packages->links() }}
        </div>

    @endif

</div>

@endsection
