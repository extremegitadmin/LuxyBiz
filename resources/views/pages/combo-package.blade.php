@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Combo Package | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Travel + wellness combo details: itinerary, Ayurveda programme, inclusions, pricing and booking.">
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
<link rel="stylesheet" href="{{ asset('frontend/assets/css/package-tiers.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/wellness-packages.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/traveller-type.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/booking-widget.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-combos.js') }}"></script>
@endpush

@push('service_scripts')
<script src="{{ asset('frontend/assets/js/traveller-type.js') }}"></script>
<script src="{{ asset('frontend/assets/js/booking-widget.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/combo-package.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- HERO -->
<section class="page-hero" id="wd-hero" aria-labelledby="wd-h1">
  <div class="page-hero-img"><img id="wd-img" src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <a class="tiers-back" href="{{ route('travel-wellness-combos') }}">&larr; All combo packages</a>
    <p class="page-kicker" id="wd-kicker">Combo Package</p>
    <h1 id="wd-h1">Combo package</h1>
    <p class="page-intro" id="wd-lead"></p>
    <ul class="wd-meta" id="wd-meta"></ul>
  </div>
</section>

<div id="wd-body">
<section class="sec foam"><div class="wrap wd-grid">
  <div class="wd-col">
    @include('pages.partials.package-tabs', ['middle' => ['tj-h' => 'Itinerary', 'tr-h' => 'Ayurveda']])
    <section aria-labelledby="ov-h">
      <h2 id="ov-h">Overview</h2>
      <div id="wd-overview"></div>
      <dl class="glance wd-glance" id="wd-glance"></dl>
    </section>
    <section aria-labelledby="g-h" id="wd-gallery" hidden>
      <h2 id="g-h">Gallery</h2>
      <div class="gal is-plain" id="gal"></div>
    </section>
    <section aria-labelledby="tj-h">
      <h2 id="tj-h">Part 1: Your Kerala journey</h2>
      <ul class="wd-treat" id="cb-travel"></ul>
    </section>
    <section aria-labelledby="tr-h">
      <h2 id="tr-h">Part 2: Ayurveda programme</h2>
      <ul class="wd-treat" id="wd-treat"></ul>
      <p class="wd-note" id="wd-note"></p>
    </section>
    <section aria-labelledby="in-h">
      <h2 id="in-h">What&rsquo;s included</h2>
      <ul class="wd-inc" id="wd-inc"></ul>
    </section>
    <section aria-labelledby="ex-h" id="wd-exc-wrap" hidden>
      <h2 id="ex-h">What&rsquo;s excluded</h2>
      <ul class="wd-inc" id="wd-exc"></ul>
    </section>
    <section aria-labelledby="kn-h" id="wd-info" hidden>
      <h2 id="kn-h">Good to know</h2>
      <ul class="wd-know" id="wd-know"></ul>
    </section>
  </div>

  <!-- Sticky booking widget (same as the travel package page; a fixed bottom bar on mobile) -->
  <aside class="book" id="book" aria-labelledby="bk-h">
    <h3 id="bk-h"></h3>
    <p class="dur" id="b-dur"></p>
    <!-- TIERS DISABLED: <p class="tier-line" id="b-tier"></p> -->
    <div class="bprice"><b id="b-price"></b><span>price per traveller</span></div>
    <p class="bother">Traveller details at booking update the package total.</p>
    <div class="fld">
      <label for="b-date">Start date</label>
      <input id="b-date" type="date" aria-describedby="b-err">
      <span class="err" id="b-err"></span>
    </div>
    <div class="fld tt-field">
      <span class="tt-label" id="b-type-label">Who is travelling? <span>(required)</span></span>
      <div id="b-type" aria-labelledby="b-type-label"></div>
      <span class="tt-err" id="b-type-err" role="alert"></span>
    </div>
    <p class="avail" id="availability-status" role="status">Package-specific cutoff and date availability require backend confirmation.</p>
    <button class="btn solid" type="button" id="bookbtn">Book this combo</button>
    <p class="bmsg" id="bmsg" role="status" hidden></p>
    <hr>
    <p class="enqt">Consultation / discount enquiry</p>
    <a class="btn" id="wd-ask" href="{{ route('contact') }}#plan">Ask a planner first</a>
    <p class="note">Not sure yet? Tell us your dates and your health needs and your planner will shape this combination around you. Wellness stays are not medical treatment.</p>
    <p class="fx-rate-status" data-fx-status role="status"></p>
  </aside>
</div></section>

<!-- TIERS DISABLED (client request): the "Package tier and pricing" section (Silver Comfort / Gold Premium / Platinum Signature) is commented out.
     Restore it together with the commented tier code in js/combo-package.js.
<section class="sec" aria-labelledby="tier-h"><div class="wrap">
  <div class="inner-head">
    <h2 id="tier-h">Package tier and pricing</h2>
    <p class="lead">Choose the tier that suits you. The itinerary and programme stay the same; the level of service and inclusions change.</p>
  </div>
  <div class="tier-grid" id="wd-tiers" role="radiogroup" aria-labelledby="tier-h"></div>
</div></section>
-->

<!-- You may also like (cards are built from js/luxy-combos.js; hidden if fewer than 2 other combos) -->
<section class="sec related" id="related" aria-labelledby="rel-h" hidden><div class="wrap">
  <div class="sechead"><h2 id="rel-h">You may also like</h2></div>
  <div class="rel-grid" id="relgrid"></div>
</div></section>
</div>

<section class="sec" id="wd-missing" hidden><div class="wrap">
  <div class="tp-empty"><h2>Package not found</h2><p>This combo package could not be found.</p><a class="btn solid" href="{{ route('travel-wellness-combos') }}">Browse combo packages</a></div>
</div></section>

@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection

@section('after_footer')
<!-- Mobile: compact fixed bottom bar "[Price] · Book" + Enquire -->
<div class="mbar" id="mbar">
  <div class="mp"><small>Price from</small><b id="mb-price"></b></div>
  <a class="btn q" href="{{ route('contact') }}#plan">Enquire</a>
  <a class="btn solid" href="#book">Book this combo</a>
</div>
@endsection
