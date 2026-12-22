@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>About Us | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="LuxyBiz plans private Kerala journeys and Ayurvedic wellness retreats, led by a team built on proven governance and local knowledge.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
about
@endsection
@section('body_attr')
data-nav="about"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
@endpush

@section('content')
<svg width="0" height="0" class="icon-defs" aria-hidden="true"><defs>
<symbol id="i-route" viewBox="0 0 34 34"><circle cx="8" cy="26" r="3"/><circle cx="26" cy="8" r="3"/><path d="M11 26h9a5 5 0 0 0 0-10h-6a5 5 0 0 1 0-10h9"/></symbol>
<symbol id="i-pin" viewBox="0 0 34 34"><path d="M17 30s9-8.5 9-16a9 9 0 0 0-18 0c0 7.5 9 16 9 16z"/><circle cx="17" cy="14" r="3"/></symbol>
<symbol id="i-sparkle" viewBox="0 0 34 34"><path d="M17 4c1 8 5 12 13 13-8 1-12 5-13 13-1-8-5-12-13-13 8-1 12-5 13-13z"/></symbol>
</defs></svg>


<main id="main">

<!-- 1. HERO: heading + short introduction -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/highlands-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">LuxyBiz Tours &amp; Wellness</p>
    <h1 id="page-h">About Us</h1>
    <p class="page-intro">Private Kerala journeys and Ayurvedic wellness retreats, planned by a team with deep roots in the state and the discipline to do the work well.</p>
  </div>
</section>

<!-- 2. WELCOME: approved Kerala introduction -->
<section class="sec" aria-labelledby="welcome-h"><div class="wrap"><div class="statement-block">
  <p class="cz-eyebrow" id="welcome-h">Welcome to Kerala</p>
  <p class="statement">Nestled in South India, Kerala&mdash;&lsquo;God&rsquo;s Own Country&rsquo;&mdash;offers warm tropical weather year-round amidst serene backwaters and lush tea hills. At Luxybiz, we specialize in bespoke retreats and Ayurvedic wellness sanctuaries designed to restore your mind, body, and spirit.</p>
</div></div></section>

<!-- 3. WHO WE ARE: existing About Us content -->
<section class="sec foam" aria-labelledby="who-h"><div class="wrap">
  <div class="about">
    <div class="txt">
      <p class="cz-eyebrow">Who we are</p>
      <h2 id="who-h">Built on Proven Governance. Powered by Global Ambition.</h2>
      <p>At Luxybiz, we bridge the gap between institutional stability and high-growth innovation. Our leadership team brings over 25 years of distinguished executive experience within the Kerala Government, pairing deep administrative mastery and disciplined governance with strategic capital backing from United States investors. This rare synergy equips us to scale a modern, forward-thinking enterprise with the operational rigor, transparency, and resilience required to create lasting value for our partners and clients.</p>
    </div>
    <div class="pair">
      <div class="arch"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" alt="LuxyBiz" loading="lazy" decoding="async"></div>
    </div>
  </div>
  <ul class="pillars">
    <li><b>25+ years</b><span>Distinguished executive experience within the Kerala Government.</span></li>
    <li><b>Disciplined governance</b><span>Administrative mastery, operational rigor and transparency.</span></li>
    <li><b>Global backing</b><span>Strategic capital from United States investors.</span></li>
  </ul>
</div></section>

<!-- 4. WELLNESS, ROOTED IN KERALA (moved from the homepage) -->
<section class="sec" aria-labelledby="root-h"><div class="wrap rooted">
  <div class="arch a45 zoom rv"><img src="{{ asset('frontend/assets/images/about-inline-1.jpg') }}" alt="A Kerala meal served on a banana leaf" loading="lazy" decoding="async"></div>
  <div>
    <h2 id="root-h">Wellness, rooted in Kerala</h2>
    <p class="lead">Kerala has a long habit of slowing down: lamps lit at dusk, meals on banana leaves, mornings on the water. We build wellness stays around these everyday rhythms.</p>
    <ul class="practices">
      <li>Yoga and breathing<span>Morning sessions with local teachers, for every level.</span></li>
      <li>The Kerala table<span>Seasonal, mostly plant-led meals from nearby kitchens.</span></li>
      <li>Unhurried rest<span>Spa time, quiet gardens and space with no schedule.</span></li>
    </ul>
    <p class="wellness-note">Our stays are about calm and restoration. They are not medical treatment.</p>
    <a class="btn solid" href="{{ route('packages') }}">Discover Kerala</a>
  </div>
</div></section>

<!-- 5. WHAT WE OFFER (moved from the homepage) -->
<section class="sec foam" aria-labelledby="offer-h"><div class="wrap">
  <div class="inner-head"><h2 id="offer-h">What we offer</h2></div>
  <ul class="three">
    <li><svg class="ico" aria-hidden="true"><use href="#i-sparkle"/></svg><h3>Thoughtfully Curated Journeys</h3><p>Fewer, better stops, each one tested by our team.</p></li>
    <li><svg class="ico" aria-hidden="true"><use href="#i-pin"/></svg><h3>Authentic Local Experiences</h3><p>Cook with a family, walk with a tea picker, learn the canals from a boatman.</p></li>
    <li><svg class="ico" aria-hidden="true"><use href="#i-route"/></svg><h3>Personalized Travel Planning</h3><p>Change dates, add days or swap a stay. We handle the rest.</p></li>
  </ul>
</div></section>

<!-- 6. CALL TO ACTION -->
@include('partials.cta')

</main>
@endsection
