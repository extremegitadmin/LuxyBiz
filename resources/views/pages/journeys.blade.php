@extends('layouts.app')

@section('html_attr')
    data-cur="inr"
@endsection

@section('meta')
    <title>Journeys | LuxyBiz Tours &amp; Wellness</title>
    <meta name="description" content="Explore every LuxyBiz journey in Kerala: Highlands, Coast, Backwaters, cultural experiences, Ayurveda wellness and Travel + Wellness combinations.">
    <meta name="theme-color" content="#12332A">
@endsection

@section('nav')
    journeys
@endsection

@section('body_attr')
    data-nav="journeys"
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/travel-packages.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/journeys.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
    <script src="{{ asset('frontend/assets/js/journeys.js') }}" defer></script>
@endpush

@section('content')

@php
    use App\Support\TourCatalog;

    // Get the published packages from the existing catalog helper.
    $packages = TourCatalog::packages();

    // Get unique subcategories for the filter buttons.
    $filters = $packages
        ->pluck('subcategory')
        ->filter()
        ->unique('id')
        ->sortBy('name')
        ->values();
@endphp

<main id="main">

    {{-- Original Hero Section --}}
    <section class="page-hero" aria-labelledby="page-h">

        <div class="page-hero-img">
            <img
                src="{{ asset('frontend/assets/images/highlands-preview.webp') }}"
                alt=""
                fetchpriority="high"
                decoding="async"
            >
        </div>

        <div class="wrap page-hero-in">

            <p class="page-kicker">Journeys</p>

            <h1 id="page-h">Find Your Perfect Journey</h1>

            <p class="page-intro">
                Kerala packs a lot into a small map: cool tea hills, slow backwaters,
                cliff-top beaches, temple towns alive with ritual, and the home of
                Ayurveda. Browse every LuxyBiz journey in one place, filter by the
                kind of experience you want, and open any journey to see the full
                plan and booking options.
            </p>

        </div>
    </section>


    {{-- Original Journeys Listing Section --}}
    <section class="sec foam" aria-labelledby="list-h">

        <div class="wrap">

            <h2 class="sr" id="list-h">All journeys</h2>

            {{-- Dynamic Subcategory Filters --}}
            <div
                class="chips jr-chips"
                id="jr-chips"
                role="group"
                aria-label="Filter journeys by category"
            >

                <button
                    class="chip"
                    type="button"
                    data-f="all"
                    aria-pressed="true"
                >
                    All journeys
                    <small>{{ $packages->count() }}</small>
                </button>

                @foreach ($filters as $subcategory)

                    @php
                        $filterCount = $packages
                            ->filter(fn ($package) => $package->subcategory?->id == $subcategory->id)
                            ->count();
                    @endphp

                    <button
                        class="chip"
                        type="button"
                        data-f="{{ $subcategory->id }}"
                        aria-pressed="false"
                    >
                        {{ $subcategory->name }}
                        <small>{{ $filterCount }}</small>
                    </button>

                @endforeach

            </div>


            {{-- Dynamic Count --}}
            <p
                class="tp-count"
                id="jr-count"
                role="status"
                aria-live="polite"
            >
                Showing all {{ $packages->count() }} journeys
            </p>


            {{-- Dynamic Package Cards --}}
            <div class="jgrid tp-grid" id="jr-grid">

                @forelse ($packages as $package)

                    @php
                        $subcategory = $package->subcategory;

                        $image = $package->cover_image
                            ?: optional($package->images->first())->image_path;

                        $imageUrl = TourCatalog::image($image);

                        $duration = $package->days
                            ? $package->days . ' ' . \Illuminate\Support\Str::plural('day', $package->days)
                            : '';

                        $subcategoryId = $subcategory?->id ?? '';
                    @endphp

                    <article
                        class="jc tp-card"
                        data-sub="{{ $subcategoryId }}"
                    >

                        <div class="arch zoom">

                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $package->title }}"
                                loading="lazy"
                                decoding="async"
                            >

                            <div class="tp-badges">

                                @if ($subcategory)
                                    <span class="tp-badge">
                                        {{ $subcategory->name }}
                                    </span>
                                @endif

                            </div>

                        </div>


                        <h3>{{ $package->title }}</h3>

                        <p class="d">
                            {{ $package->short_description }}
                        </p>


                        <div class="jmeta">

                            @if ($duration)
                                <span class="nights">
                                    {{ $duration }}
                                </span>
                            @endif

                        </div>


                        <a
                            class="btn solid tp-btn"
                            href="{{ TourCatalog::url($package) }}"
                            aria-label="Explore journey: {{ $package->title }}"
                        >
                            Explore Journey
                        </a>

                    </article>

                @empty

                    <p class="jnote">
                        No journeys are currently available. Please check back soon.
                    </p>

                @endforelse

            </div>


            <p class="jnote">
                Prices are shown on each journey&rsquo;s own page, with the same
                booking steps for every journey. Wellness stays support rest and
                restoration and are not medical treatment.
            </p>

        </div>

    </section>


    {{-- Original CTA --}}
    @include('partials.cta', [
        'title' => 'Let&rsquo;s Plan Your Journey',
        'button' => 'Plan Your Journey'
    ])

</main>

@endsection