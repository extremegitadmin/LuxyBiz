@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Wellness Packages | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Ayurveda programs and wellness retreats in Kerala, from a 3-day reset to a 14+ day extended stay. Filter by number of days and compare durations and prices.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
wellness
@endsection
@section('body_attr')
data-nav="wellness"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/travel-packages.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/wellness-packages.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/wellness-packages.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/wellness.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">Wellness Packages</p>
    <h1 id="page-h">Discover Kerala&rsquo;s Wellness Experiences</h1>
    <p class="page-intro">Kerala is the home of Ayurveda: warm-oil massage, herbal steam, yoga at first light and food cooked to restore. Choose a short reset or a long retreat, and let slow mornings, quiet gardens and skilled local practitioners help you rest, rejuvenate and come home lighter.</p>
  </div>
</section>

<!-- 2. WELLNESS PACKAGE LISTING (cards are built from js/luxy-wellness.js) -->
<section class="sec foam" aria-labelledby="list-h"><div class="wrap">
  <div class="inner-head">
    <h2 id="list-h">Choose your program length</h2>
    <p class="lead">From a three-day reset to an extended stay, every program includes treatments, yoga, restorative meals and a named planner.</p>
  </div>

  <!-- Filter: same as the Travel Packages page (one pill per trip length found in the data, plus All) -->
  <div class="tp-filter" id="wp-filters" role="group" aria-labelledby="wp-filter-label">
    <span class="tp-filter-label" id="wp-filter-label">Trip length</span>
    <div class="tp-pills" id="wp-pills"></div>
  </div>
  <p class="tp-count" id="wp-count" role="status" aria-live="polite"></p>

  <div class="jgrid tp-grid" id="wp-grid"></div>

  <div class="tp-empty" id="wp-empty" hidden>
    <h3>No packages match this trip length</h3>
    <p>Try a different number of days, or show every package.</p>
    <button class="btn solid" type="button" data-reset>Show all packages</button>
  </div>

  <div class="tp-more" id="wp-more" hidden><button class="btn" type="button" id="wp-more-btn">Show more packages</button></div>
  <p class="jnote">Starting price is per traveller, with stay, meals and treatments bundled in. Wellness stays support rest and restoration and are not medical treatment.</p>
  <!-- TIERS DISABLED: the old note said "Starting price is the Silver Comfort tier ... You choose Silver Comfort, Gold Premium or Platinum Signature on the package page." -->
</div></section>

<!-- A sample wellness day (moved from the home page) -->
<section class="sec rhythm wp-day" aria-labelledby="day-h"><div class="wrap rwrap">
  <div>
    <h2 id="day-h">A day in a Kerala wellness stay</h2>
    <p class="lead">Whichever length you choose, the days share one gentle rhythm: movement, treatment, a long lunch and an early night.</p>
    <div class="arch a45 zoom rv"><img src="{{ asset('frontend/assets/images/wellness.webp') }}" alt="A woman doing yoga on a deck overlooking a lake" loading="lazy" decoding="async"></div>
  </div>
  <ol class="day" id="day" aria-label="A sample wellness day"></ol>
</div></section>

<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Begin Your Wellness Journey', 'text' => 'Tell us how long you would like to stay and what you would like help with. A planner will shape a Kerala wellness stay around your dates, your health needs and your budget.', 'button' => 'Plan My Wellness Stay'])

</main>
@endsection
