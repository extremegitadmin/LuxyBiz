@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Travel + Wellness Combos | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Combine a private Kerala journey with an Ayurveda wellness program. Choose your package and program length, filter by number of days, then continue to booking.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
combos
@endsection
@section('body_attr')
data-nav="combos"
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
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-combos.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/combo-packages.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/travel-wellness-combos.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">Travel + Wellness Combos</p>
    <h1 id="page-h">Travel + Wellness Experiences</h1>
    <p class="page-intro">See the tea hills, backwaters and coast, then slow right down. Pair any private Kerala journey with an Ayurveda program of three to fourteen days, so the sightseeing is followed by real rest. Choose both, see one bundled estimate, and book them together.</p>
  </div>
</section>

<!-- 2. COMBO PACKAGE LISTING (cards are built from js/luxy-combos.js) -->
<section class="sec foam" aria-labelledby="list-h"><div class="wrap">
  <div class="inner-head">
    <h2 id="list-h">Choose your combination</h2>
    <p class="lead">Each combo pairs a private Kerala journey with an Ayurveda program. Filter by trip length, then pick the one that suits you.</p>
  </div>

  <!-- Filter: same as the Travel Packages page (one pill per trip length found in the data, plus All) -->
  <div class="tp-filter" id="cp-filters" role="group" aria-labelledby="cp-filter-label">
    <span class="tp-filter-label" id="cp-filter-label">Trip length</span>
    <div class="tp-pills" id="cp-pills"></div>
  </div>
  <p class="tp-count" id="cp-count" role="status" aria-live="polite"></p>

  <div class="jgrid tp-grid" id="cp-grid"></div>

  <div class="tp-empty" id="cp-empty" hidden>
    <h3>No packages match this trip length</h3>
    <p>Try a different number of days, or show every package.</p>
    <button class="btn solid" type="button" data-reset>Show all packages</button>
  </div>

  <div class="tp-more" id="cp-more" hidden><button class="btn" type="button" id="cp-more-btn">Show more packages</button></div>
  <p class="jnote">Starting price is per traveller, for the whole combined journey. These are demo combinations; your planner confirms the final quote. Wellness stays support rest and restoration and are not medical treatment.</p>
  <!-- TIERS DISABLED: the old note said "Starting price is the Silver Comfort tier ..." and the lead line offered Silver Comfort, Gold Premium or Platinum Signature. -->
</div></section>

<!-- 3. BUILD YOUR OWN COMBINATION (the original selector, unchanged) -->
<!-- <section class="sec" id="travel-wellness-combos" aria-labelledby="combo-heading">
  <div class="wrap combo-wrap">
    <div>
      <p class="cz-eyebrow">Combine any travel package with any Ayurveda duration</p>
      <h2 id="combo-heading">Travel + Wellness Combos</h2>
      <p class="lead">Choose a travel package and an Ayurveda program length. The itinerary days and one bundled estimate update together.</p>
    </div>
    <div class="combo-card">
      <div class="combo-fields">
        <div class="fld"><label for="combo-package">Travel package</label><select id="combo-package"></select></div>

        <div class="fld"><label for="combo-ayurveda">Ayurveda duration</label><select id="combo-ayurveda"><option value="3">3 Days</option><option value="5">5 Days</option><option value="7">7 Days</option><option value="10">10 Days</option><option value="14">14+ Days</option></select></div>
      </div>
      <div class="combo-result" aria-live="polite" aria-atomic="true">
        <p><span>Total itinerary</span><b id="combo-days-total">Choose a package</b></p>
        <p><span>Bundled price estimate</span><b id="combo-price-total">Choose a package</b></p>
      </div>
      <p class="help">Estimate scales the selected package's per-day price across the combined duration. Stays, transport and included experiences remain bundled; your planner confirms the final quote.</p>
      <button class="btn solid" type="button" id="combo-request">Continue to booking</button>
    </div>
  </div>
</section> -->

<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection
