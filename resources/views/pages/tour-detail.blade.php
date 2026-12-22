@extends('layouts.app')

@section('html_attr')
data-cur="usd"
@endsection
@section('meta')
<title>Tour details | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Private, paced journeys through Kerala, planned around you.">
<meta name="theme-color" content="#F6F9F5">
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
<link rel="stylesheet" href="{{ asset('frontend/assets/css/tour-detail.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/traveller-type.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('service_scripts')
<script src="{{ asset('frontend/assets/js/traveller-type.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-demo-api.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/tour-detail.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
@endpush

@section('content')
<svg width="0" height="0" class="icon-defs" aria-hidden="true"><defs>
<symbol id="i-leaf" viewBox="0 0 34 34"><path d="M6 28C6 14 14 6 28 6c0 14-8 22-20 22z"/><path d="M6 28 20 14"/></symbol>
<symbol id="i-pin" viewBox="0 0 34 34"><path d="M17 30s9-8.5 9-16a9 9 0 0 0-18 0c0 7.5 9 16 9 16z"/><circle cx="17" cy="14" r="3"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
<symbol id="i-360" viewBox="0 0 34 34"><ellipse cx="17" cy="17" rx="13" ry="6"/><path d="M17 4a13 13 0 0 1 0 26"/><path d="M17 4a13 13 0 0 0 0 26"/></symbol>
<symbol id="i-person" viewBox="0 0 34 34"><circle cx="17" cy="12" r="5.5"/><path d="M6 29c0-6 5-9 11-9s11 3 11 9"/></symbol>
</defs></svg>


<main id="main">

<!-- 1. HERO: package summary and price in the selected country currency -->
<section class="td-hero" id="top" aria-labelledby="h1">
  <div class="td-hero-img" id="heroimg"><img id="hero-img" src="" alt="" fetchpriority="high"></div>
  <div class="shade"></div>
  <div class="wrap td-hero-in">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><a href="{{ route('travel-packages') }}">Packages</a><span aria-current="page" id="crumb"></span></nav>
    <h1 id="h1"></h1>
    <ul class="meta">
      <li><svg viewBox="0 0 34 34" aria-hidden="true"><use href="#i-pin"/></svg><span id="m-dest"></span></li>
      <li><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-clock"/></svg><span id="m-dur"></span></li>
      <!-- Senior / Elderly-Friendly: shown only when the flag is enabled for this package -->
      <li class="st" id="m-senior" hidden><svg viewBox="0 0 34 34" aria-hidden="true"><use href="#i-leaf"/></svg>Senior / Elderly-Friendly</li>
    </ul>
    <p class="pp-line"><span class="pp" id="pp-price"></span><small>indicative bundled pre-tax estimate per traveller</small></p>
    <p class="fx-rate-status" data-fx-status role="status">Loading daily exchange rates…</p>
    <div class="btns"><a class="btn light solid" href="#book">Book This Journey</a><a class="btn light" href="#plan">Enquire About This Package</a></div>
  </div>
</section>

<section class="td-main" id="tdmain" aria-label="Tour details">
  <div class="wrap td-grid">
  <div class="td-col">
    <nav class="subnav" id="subnav" aria-label="On this page">
      <ul>
        <li><a href="#overview" aria-current="true">Overview</a></li>
        <li><a href="#gallery">Gallery</a></li>
        <li><a href="#itinerary">Itinerary</a></li>
        <li><a href="#included">Included</a></li>
        <li><a href="#info">Good to know</a></li>
      </ul>
    </nav>

    <section id="overview" class="fx" aria-labelledby="ov-h">
      <h2 id="ov-h">Overview</h2>
      <p class="td-lead" id="ov-lead"></p>
      <div id="ov-body"></div>
      <dl class="glance" id="glance"></dl>
    </section>

    <section id="gallery" class="fx" aria-labelledby="g-h">
      <h2 id="g-h">Gallery</h2>
      <div class="gal" id="gal"></div>
      <!-- Optional 360° property panorama placeholder (integration not built). Delete this block if you do not want it yet. -->
      <div class="pano"><svg viewBox="0 0 34 34" aria-hidden="true"><use href="#i-360"/></svg><div><b>360° view of the property</b><br>Coming soon.</div></div>
    </section>

    <section id="itinerary" class="fx" aria-labelledby="it-h">
      <div class="ihead"><h2 id="it-h">Day-wise itinerary</h2></div>
      <ol class="itin" id="itin"></ol>
    </section>

    <section id="included" class="fx" aria-labelledby="inc-h">
      <h2 id="inc-h">What is included</h2>
      <div class="inex">
        <div class="yes"><h3>Included</h3><ul id="inc"></ul></div>
        <div class="no"><h3>Excluded</h3><ul id="exc"></ul></div>
      </div>
    </section>

    <section id="info" class="fx" aria-labelledby="kn-h">
      <h2 id="kn-h">Good to know</h2>
      <ul class="know" id="know"></ul>
    </section>
  </div>

  <!-- Sticky booking widget (a fixed bottom bar on mobile) -->
  <aside class="book" id="book" aria-labelledby="bk-h">
    <h3 id="bk-h"></h3>
    <p class="dur" id="b-dur"></p>
    <div class="st-line" id="b-senior" hidden><svg viewBox="0 0 34 34" aria-hidden="true"><use href="#i-leaf"/></svg>Senior / Elderly-Friendly</div>
    <div class="bprice"><b id="b-price" data-usd="" data-inr=""></b><span>indicative bundled pre-tax estimate per traveller</span></div>
    <p class="bother">Traveller details at booking update the bundled package total.</p>
    <!-- The shared package page gives every package the same calendar-based date picker. -->
    <div class="fld">
      <label for="b-date">Travel date</label>
      <input id="b-date" type="date" aria-describedby="b-err">
      <span class="err" id="b-err"></span>
    </div>
    <div class="fld tt-field">
      <span class="tt-label" id="b-type-label">Who is travelling? <span>(required)</span></span>
      <div id="b-type" aria-labelledby="b-type-label"></div>
      <span class="tt-err" id="b-type-err" role="alert"></span>
    </div>
    <p class="avail" id="availability-status" role="status">Package-specific cutoff and date availability require backend confirmation.</p>
    <button class="btn solid" type="button" id="bookbtn" disabled>Book This Journey</button>
    <p class="bmsg" id="bmsg" role="status" hidden></p>
    <hr>
    <p class="enqt">Consultation / discount enquiry</p>
    <a class="btn" href="#plan">Enquire About This Package</a>
    <p class="note">Not sure yet? Tell us your dates and pace and your planner will shape this journey around you.</p>
  </aside>

  </div>
</section>

<section class="wrap" id="notfound" hidden>
  <h1>Package not found</h1>
  <p><a class="tlink" href="{{ route('travel-packages') }}">Browse available packages</a></p>
</section>

<!-- 3. RELATED PACKAGES: real package data only, excludes this package, hidden if fewer than 2 -->
<section class="sec related" id="related" aria-labelledby="rel-h" hidden><div class="wrap">
  <div class="sechead"><h2 id="rel-h">You may also like</h2></div>
  <div class="rel-grid" id="relgrid"></div>
</div></section>

<!-- 4. FINAL CTA -->
<section class="final" id="plan" aria-labelledby="plan-h">
  <div class="bg"><img src="https://images.unsplash.com/photo-1755547944443-3bb7114e2b1f?fm=jpg&q=80&w=1600&h=800&fit=crop&auto=format" alt="" loading="lazy"></div>
  <div class="wrap sec frow">
    <div>
      <h2 id="plan-h">Your Kerala story begins here.</h2>
      <p class="lead">Tell us what you imagine. Let us help you plan the journey.</p>
    </div>
    <form class="enq" id="enq" novalidate>
      <input type="hidden" name="package" id="f-pkg" value="">
      <div class="fld"><label for="f-name">Your name</label><input id="f-name" name="name" autocomplete="name" required><span class="err" id="e-name"></span></div>
      <div class="fld"><label for="f-mail">Email</label><input id="f-mail" name="email" type="email" autocomplete="email" required><span class="err" id="e-mail"></span></div>
      <div class="fld"><label for="f-phone">Phone number</label><div class="phone-field"><select class="country-code" data-country-code name="country_code" aria-label="Country code"></select><input id="f-phone" name="phone" type="tel" autocomplete="tel" placeholder="98765 43210" aria-describedby="e-phone"></div><span class="err" id="e-phone"></span></div>
      <div class="fld"><label for="f-when">When are you thinking of going?</label>
        <select id="f-when" name="when"><option>Within 3 months</option><option>In 3 to 6 months</option><option>In 6 to 12 months</option><option>I'm flexible</option></select></div>
      <div class="fld"><label for="f-int">What are you drawn to?</label>
        <select id="f-int" name="interest"><option>Not sure yet</option><option>The Highlands</option><option>The Backwaters</option><option>The Coast</option><option>A wellness stay</option><option>Heritage and culture</option></select></div>
      <div class="fld full"><label for="f-msg">Tell us about your trip</label><textarea id="f-msg" name="message"></textarea></div>
      <button class="btn solid" type="submit">Plan Your Journey</button>
      <p class="okmsg" id="ok" role="status" hidden></p>
      <p class="small">This preview form does not send data yet. Connect it to your enquiry endpoint when the backend is ready.</p>
    </form>
  </div>
</section>
</main>
@endsection

@section('after_footer')
<!-- Mobile: compact fixed bottom bar "[Price] · Book This Journey" + Enquire -->
<div class="mbar" id="mbar">
  <div class="mp"><small>Estimate from</small><b id="mb-price" data-usd="" data-inr=""></b></div>
  <a class="btn q" href="#plan">Enquire</a>
  <a class="btn solid" href="#book">Book This Journey</a>
</div>

<!-- Photo viewer -->
<dialog class="lb" id="lb" aria-label="Photo viewer">
  <div class="lb-in"><div style="text-align:center"><img id="lb-img" src="" alt=""><p class="lb-cap" id="lb-cap"></p></div></div>
  <button class="lb-btn lb-x" type="button" id="lb-x" aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  <button class="lb-btn lb-p" type="button" id="lb-p" aria-label="Previous photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
  <button class="lb-btn lb-n" type="button" id="lb-n" aria-label="Next photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
</dialog>
@endsection
