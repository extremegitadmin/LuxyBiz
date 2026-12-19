
@extends('admin.layouts.master')

@push('css')
<style>
.tour-page{--tour-ink:#17243b;--tour-muted:#718096;color:var(--tour-ink)}
.tour-hero{background:linear-gradient(115deg,#142b4a,#245c72);color:#fff;border-radius:18px;padding:26px 28px;margin-bottom:22px;box-shadow:0 12px 30px rgba(22,48,76,.12)}
.tour-hero p{color:rgba(255,255,255,.72);margin:5px 0 0}
.tour-hero .btn{background:#fff;color:#173b59;border:0;font-weight:600;border-radius:10px;padding:10px 17px}
.tour-panel{background:#fff;border:1px solid #e8edf3;border-radius:16px;box-shadow:0 5px 22px rgba(30,55,90,.045);overflow:hidden}
.tour-table{margin:0}
.tour-table thead th{background:#f6f8fb;color:#66758b;text-transform:uppercase;font-size:11px;letter-spacing:.07em;font-weight:700;border:0;padding:15px 16px;white-space:nowrap}
.tour-table tbody td{padding:15px 16px;border-color:#edf1f5;vertical-align:middle}
.tour-code{display:inline-flex;background:#eef5fb;color:#245878;border-radius:7px;padding:4px 8px;font-size:11px;font-weight:700}
.tour-title{font-weight:700;color:#1b2b43}
.tour-sub{font-size:12px;color:#8793a4;margin-top:3px}
.tour-status{border-radius:20px;padding:6px 10px;font-size:11px;font-weight:700}
.tour-status.published{background:#e8f7ef;color:#218653}
.tour-status.draft{background:#fff4df;color:#a66b0a}
.tour-metric{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:28px;padding:0 8px;background:#f2f5f9;border-radius:8px;font-weight:700;color:#43536a;font-size:12px}
.tour-actions .btn{border-radius:8px}
.tour-empty{padding:42px!important;color:#8793a4!important}
.section-links{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px}
.section-links a{font-size:11px;padding:4px 7px;border:1px solid #e4eaf0;border-radius:6px;color:#53677e;text-decoration:none}
.section-links a:hover{background:#eef5fb}
@media(max-width:767px){.tour-hero{padding:20px}.tour-panel{overflow-x:auto}}
</style>
@endpush

@section('content')
<div class="container-fluid tour-page">

    <div class="tour-hero">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div class="small text-uppercase fw-semibold"
                     style="letter-spacing:.12em;color:#a9d5e5">
                    Travel inventory
                </div>

                <h3 class="text-white mb-0 mt-1">Tour packages</h3>

                <p>Manage package details, pricing tiers and travel seasons.</p>
            </div>

            <a href="{{ route('admin.tour-packages.create') }}" class="btn">
                <i class="material-icons-outlined align-middle me-1"
                   style="font-size:18px">add</i>
                Add tour package
            </a>
        </div>
    </div>

    @include('admin.tour.partials.alerts')

    <div class="tour-panel">

        <div class="d-flex justify-content-between align-items-center px-3 px-md-4 py-3 border-bottom">
            <div>
                <h6 class="mb-1 fw-bold">All packages</h6>
                <div class="text-muted small">
                    {{ $packages->total() }} package(s) in your tour catalogue
                </div>
            </div>

            <span class="badge bg-light text-secondary">
                Page {{ $packages->currentPage() }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table tour-table align-middle">

                <thead>
                    <tr>
                        <th>Tour / Code</th>
                        <th>Category</th>
                        <th>Duration</th>
                        <th>Tiers</th>
                        <th>Seasons</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>

                @forelse ($packages as $package)

                    <tr>
                        <td>
                            <div class="tour-title">{{ $package->title }}</div>

                            <div class="mt-1">
                                <span class="tour-code">{{ $package->tour_code }}</span>
                            </div>

                            <div class="section-links">
                                <a href="{{ route('admin.tour-packages.edit', $package) }}">
                                    Basic details
                                </a>

                                <a href="{{ route('admin.tour-packages.edit', $package) }}#tab-tiers">
                                    Tiers
                                </a>

                                <a href="{{ route('admin.tour-packages.edit', $package) }}#tab-seasons">
                                    Seasons
                                </a>

                                <a href="{{ route('admin.tour-packages.edit', $package) }}#tab-overview">
                                    Overview
                                </a>

                                <a href="{{ route('admin.tour-packages.edit', $package) }}#tab-gallery">
                                    Gallery
                                </a>
                            </div>
                        </td>

                        <td>
                            <div class="fw-semibold small">
                                {{ $package->category->name ?? '—' }}
                            </div>
                            <div class="tour-sub">
                                {{ $package->subcategory->name ?? '—' }}
                            </div>
                        </td>

                        <td class="fw-semibold">
                            {{ $package->days }}D
                            <span class="text-muted">/</span>
                            {{ $package->nights }}N
                        </td>

                        <td>
                            <span class="tour-metric">{{ $package->tiers_count }}</span>
                        </td>

                        <td>
                            <span class="tour-metric">{{ $package->seasons_count }}</span>
                        </td>

                        <td>
                            @if($package->status === 'published')
                                <span class="tour-status published">
                                    ● Published
                                </span>
                            @else
                                <span class="tour-status draft">
                                    ● Draft
                                </span>
                            @endif

                            @if($package->is_featured)
                                <div class="tour-sub mt-1">★ Featured</div>
                            @endif
                        </td>

                        <td>
                            <div class="tour-actions d-flex justify-content-end flex-wrap gap-1">

                                <a href="{{ route('admin.tour-packages.edit', $package) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="material-icons-outlined align-middle"
                                       style="font-size:16px">edit</i>
                                    
                                </a>

                                @if($package->status === 'draft')

                                    <form method="POST"
                                          action="{{ route('admin.tour-packages.publish', $package) }}"
                                          onsubmit="return confirm('Publish this package? It will become visible on the website.')">
                                        @csrf

                                        <button class="btn btn-sm btn-success">
                                            <i class="material-icons-outlined align-middle"
                                               style="font-size:16px">publish</i>
                                            Publish
                                        </button>
                                    </form>

                                @else

                                    <form method="POST"
                                          action="{{ route('admin.tour-packages.move-to-draft', $package) }}"
                                          onsubmit="return confirm('Move this package back to Draft? It will no longer be visible on the website.')">
                                        @csrf

                                        <button class="btn btn-sm btn-warning">
                                            <i class="material-icons-outlined align-middle"
                                               style="font-size:16px">unpublished</i>
                                            
                                        </button>
                                    </form>

                                @endif

                                <form method="POST"
                                      action="{{ route('admin.tour-packages.destroy', $package) }}"
                                      onsubmit="return confirm('Delete this package with all its tiers and seasons?')">
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="material-icons-outlined align-middle"
                                           style="font-size:16px">delete_outline</i>
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="text-center tour-empty">
                            <div class="mb-2">
                                <i class="material-icons-outlined" style="font-size:34px">
                                    luggage
                                </i>
                            </div>

                            <strong>No tour packages yet</strong>

                            <div class="small mt-1">
                                Create your first package to start building your tour catalogue.
                            </div>
                        </td>
                    </tr>

                @endforelse

                </tbody>
            </table>
        </div>

        @if($packages->hasPages())
            <div class="px-3 px-md-4 py-3 border-top">
                {{ $packages->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
