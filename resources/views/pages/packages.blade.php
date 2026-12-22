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

    @foreach (\App\Models\TourCategory::active()->ordered()->get() as $category)
      @php($total = \App\Support\TourCatalog::packages()->where('tour_category_id', $category->id)->count())
      <article class="jc pkg-card">
        <div class="arch zoom"><img src="{{ \App\Support\TourCatalog::image($category->image) }}" alt="{{ $category->name }}" loading="lazy" decoding="async"></div>
        <h3>{{ $category->name }}</h3>
        <p class="d">{{ $category->short_description }}</p>
        <p class="pkg-meta">{{ $total }} {{ \Illuminate\Support\Str::plural('package', $total) }}</p>
        <a class="btn solid pkg-btn" href="{{ \App\Support\TourCatalog::listingUrl($category) }}" aria-label="Explore {{ $category->name }}">Explore Packages</a>
      </article>
    @endforeach


  </div>
</div></section>

<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection
