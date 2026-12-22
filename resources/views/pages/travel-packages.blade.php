@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Travel Packages | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Browse LuxyBiz private Kerala travel packages across the Highlands, Backwaters, Coast and heritage towns. Filter by number of days.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
travel
@endsection
@section('body_attr')
data-nav="travel"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/travel-packages.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/travel-packages.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">Travel Packages</p>
    <h1 id="page-h">Discover Kerala Through Our Travel Packages</h1>
    <p class="page-intro">Cool tea hills, slow backwaters, cliff-top coastline and old temple towns: Kerala changes every few hours by road. Each package is a private journey with transfers and local guides taken care of, so you can simply arrive and settle in.</p>
  </div>
</section>

<!-- 2 + 3. FILTERS AND PACKAGE GRID (every option and card is built from js/luxy-catalog.js) -->
<section class="sec foam" aria-labelledby="list-h"><div class="wrap">
  <h2 class="sr" id="list-h">Travel packages</h2>

  <div class="tp-filter" id="tp-filters" role="group" aria-labelledby="tp-filter-label">
    <span class="tp-filter-label" id="tp-filter-label">Trip length</span>
    <div class="tp-pills" id="tp-pills"></div>
  </div>
  <p class="tp-count" id="tp-count" role="status" aria-live="polite"></p>

  <div class="jgrid tp-grid" id="tp-grid"></div>

  <div class="tp-empty" id="tp-empty" hidden>
    <h3>No packages match this trip length</h3>
    <p>Try a different number of days, or show every package.</p>
    <button class="btn solid" type="button" data-reset>Show all packages</button>
  </div>

  <div class="tp-more" id="tp-more" hidden><button class="btn" type="button" id="tp-more-btn">Show more packages</button></div>
  <p class="jnote">Starting price is the Silver Comfort tier, per traveller. You choose Silver Comfort, Gold Premium or Platinum Signature on the next page.</p>
</div></section>

<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection
