@extends('layouts.app')

@section('meta')
<title>Choose package tier | LuxyBiz Tours &amp; Wellness</title>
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
<link rel="stylesheet" href="{{ asset('frontend/assets/css/package-tiers.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/package-tiers.js') }}" defer></script>
@endpush

@section('content')
  <main>
    <section class="tiers-hero">
      <div class="tiers-hero-img"><img id="tier-hero" src="" alt=""></div>
      <div class="tiers-shade"></div>
      <div class="wrap tiers-hero-in">
        <a class="tiers-back" id="tier-back" href="{{ route('travel-packages') }}">&larr; Back to packages</a>
        <p class="tiers-kicker">Choose your experience</p>
        <h1 id="tier-name"></h1>
        <p id="tier-summary"></p>
      </div>
    </section>

    <section class="wrap tier-section" aria-labelledby="tier-heading">
      <div class="tier-heading">
        <h2 id="tier-heading">Select a package tier</h2>
        <p>Choose the tier and inclusions that suit your journey.</p>
        <p class="fx-rate-status" data-fx-status role="status">Loading daily exchange rates…</p>
      </div>
      <div class="tier-grid" id="tier-grid">
        <article class="tier-card tier-silver">
          <p class="tier-label">Silver Comfort</p>
          <h3>Silver Comfort</h3>
          <p>Essential services for a well-paced, comfortable journey.</p>
          <p class="tier-price"><b data-tier-price="silver"></b><span>price per traveller</span></p>
          <ul><li>Private transport</li><li>Core itinerary activities</li><li>Essential services</li></ul>
          <a class="btn" href="#" data-tier="silver">Choose Silver Comfort</a>
        </article>
        <article class="tier-card tier-gold">
          <p class="tier-label">Gold Premium</p>
          <h3>Gold Premium</h3>
          <p>Enhanced inclusions and personalised service throughout.</p>
          <p class="tier-price"><b data-tier-price="gold"></b><span>price per traveller</span></p>
          <ul><li>Private transport</li><li>Enhanced experiences</li><li>Personalised service</li></ul>
          <a class="btn" href="#" data-tier="gold">Choose Gold Premium</a>
        </article>
        <article class="tier-card tier-platinum">
          <p class="tier-label">Platinum Signature</p>
          <h3>Platinum Signature</h3>
          <p>Our top tier: private transport, curated experiences and priority service.</p>
          <p class="tier-price"><b data-tier-price="platinum"></b><span>price per traveller</span></p>
          <ul><li>Private transport</li><li>Priority planning and service</li><li>Premium inclusions</li></ul>
          <a class="btn" href="#" data-tier="platinum">Choose Platinum Signature</a>
        </article>
      </div>
      <p class="tier-note" id="tier-notfound" hidden>This package could not be found. <a href="{{ route('travel-packages') }}">Browse available packages</a>.</p>
    </section>
  </main>
@endsection
