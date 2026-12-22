@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Packages | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Explore LuxyBiz packages: private Kerala travel journeys, Ayurveda wellness programmes and travel + wellness combinations.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
packages
@endsection
@section('body_attr')
data-nav="packages"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/packages.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/packages.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO: heading + short introduction -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/highlands-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">LuxyBiz Tours &amp; Wellness</p>
    <h1 id="page-h">Explore Our Packages.</h1>
    <p class="page-intro">Private journeys through the Highlands, Backwaters and Coast, Ayurveda programmes made for rest, and stays that bring the two together. Choose the Kerala experience that sounds like you.</p>
  </div>
</section>

<!-- 3. CATEGORY CARDS (moved from the homepage "Book your Kerala journey" section) -->
<section class="sec foam" aria-labelledby="cats-h"><div class="wrap">
  <div class="inner-head">
    <p class="cz-eyebrow">Three ways to experience Kerala</p>
    <h2 id="cats-h">Find the package that fits you</h2>
  </div>
  <div class="jgrid pkg-grid">

    <article class="jc pkg-card">
      <div class="arch zoom"><img src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="A houseboat drifting through palm-lined Kerala backwaters" loading="lazy" decoding="async"></div>
      <h3>Travel Packages</h3>
      <p class="d">Curated private journeys across the Highlands, Backwaters and Coast. Pick a ready-made itinerary, choose your tier, and we handle stays, transfers and guides.</p>
      <p class="pkg-meta" data-pkg-meta="travel">Highlands, Backwaters and Coast</p>
      <a class="btn solid pkg-btn" href="{{ route('travel-packages') }}" data-nav-target="travel" aria-label="Explore Travel Packages">Explore Packages</a>
    </article>

    <article class="jc pkg-card">
      <div class="arch zoom"><img src="{{ asset('frontend/assets/images/wellness.webp') }}" alt="A woman practising yoga in a quiet wellness setting" loading="lazy" decoding="async"></div>
      <h3>Wellness Packages</h3>
      <p class="d">Authentic Ayurveda programmes of 3 to 14 days: consultations, therapies, yoga and meals prepared for your treatment, in a setting made for rest.</p>
      <p class="pkg-meta">3, 5, 7, 10 or 14+ day programmes</p>
      <a class="btn solid pkg-btn" href="{{ route('wellness-packages') }}" data-nav-target="wellness" aria-label="Explore Wellness Packages">Explore Packages</a>
    </article>

    <article class="jc pkg-card">
      <div class="arch zoom"><img src="{{ asset('frontend/assets/images/pkg-wellness.jpg') }}" alt="A calm Ayurveda retreat setting in Kerala" loading="lazy" decoding="async"></div>
      <h3>Travel + Wellness Combos</h3>
      <p class="d">The best of both: a travel itinerary paired with an Ayurveda programme. Explore Kerala, then slow down and restore, or begin with rest and finish with discovery.</p>
      <p class="pkg-meta" data-pkg-meta="combos">Any journey, any programme length</p>
      <a class="btn solid pkg-btn" href="{{ route('travel-wellness-combos') }}" data-nav-target="combos" aria-label="Explore Travel + Wellness Combos">Explore Packages</a>
    </article>

  </div>
</div></section>

<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection
