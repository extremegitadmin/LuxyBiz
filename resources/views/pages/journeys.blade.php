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

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/journeys.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/highlands-preview.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">Journeys</p>
    <h1 id="page-h">Find Your Perfect Journey</h1>
    <p class="page-intro">Kerala packs a lot into a small map: cool tea hills, slow backwaters, cliff-top beaches, temple towns alive with ritual, and the home of Ayurveda. Browse every LuxyBiz journey in one place, filter by the kind of experience you want, and open any journey to see the full plan and booking options.</p>
  </div>
</section>

<!-- 2 + 3. CATEGORY FILTERS AND JOURNEY LISTING (built from js/luxy-catalog.js and js/luxy-wellness.js) -->
<section class="sec foam" aria-labelledby="list-h"><div class="wrap">
  <h2 class="sr" id="list-h">All journeys</h2>
  <div class="chips jr-chips" id="jr-chips" role="group" aria-label="Filter journeys by category"></div>
  <p class="tp-count" id="jr-count" role="status" aria-live="polite"></p>
  <div class="jgrid tp-grid" id="jr-grid"></div>
  <p class="jnote">Prices are shown on each journey&rsquo;s own page, with the same booking steps for every journey. Wellness stays support rest and restoration and are not medical treatment.</p>
</div></section>

<!-- 5. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Let&rsquo;s Plan Your Journey', 'button' => 'Plan Your Journey'])

</main>

<!-- 6. FOOTER (shared) -->
@endsection
