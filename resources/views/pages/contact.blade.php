@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Contact Us | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Contact LuxyBiz for Kerala travel and Ayurveda wellness enquiries. Send an enquiry, call, email or message us on WhatsApp.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
contact
@endsection
@section('body_attr')
data-nav="contact"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/contact.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/contact.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO: heading + short welcome -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <h1 id="page-h">Let&rsquo;s Talk About Your Next Journey.</h1>
    <p class="page-intro">Whether you are dreaming of a private Kerala escape, an Ayurveda stay or a little of both, we would love to hear from you. Send us an enquiry or reach us directly, and a LuxyBiz planner will help you shape the journey.</p>
  </div>
</section>

<!-- 2 + 3. CONTACT DETAILS and ENQUIRY FORM (the form moved here from the homepage) -->
<section class="sec foam contact-sec">
  <div class="wrap contact-grid">

    <section class="contact-info" aria-labelledby="ci-h">
      <h2 id="ci-h">Reach us directly</h2>
      <p class="cx-lead">Prefer to talk it through? Call us, write to us or message us on WhatsApp.</p>
      
      @include('partials.contact-details')
    </section>

    <section class="contact-form" id="plan" aria-labelledby="plan-h">
      <h2 id="plan-h">Send us an enquiry</h2>
      <p class="cx-lead">Tell us what you imagine. Let us help you plan the journey.</p>
      <form class="enq" id="enq" novalidate>
        <div class="fld"><label for="f-name">Your name</label><input id="f-name" name="name" autocomplete="name" required><span class="err" id="e-name"></span></div>
        <div class="fld"><label for="f-mail">Email</label><input id="f-mail" name="email" type="email" autocomplete="email" required><span class="err" id="e-mail"></span></div>
        <div class="fld"><label for="f-phone">Phone number</label><div class="phone-field"><select class="country-code" data-country-code name="country_code" aria-label="Country code"></select><input id="f-phone" name="phone" type="tel" autocomplete="tel" placeholder="98765 43210" aria-describedby="e-phone"></div><span class="err" id="e-phone"></span></div>
        <div class="fld"><label for="f-when">When are you thinking of going?</label>
          <select id="f-when" name="when"><option>Within 3 months</option><option>In 3 to 6 months</option><option>In 6 to 12 months</option><option>I'm flexible</option></select></div>
        <div class="fld"><label for="f-int">What are you drawn to?</label>
          <select id="f-int" name="interest"><option>Not sure yet</option><option>The Highlands</option><option>The Backwaters</option><option>The Coast</option><option>A wellness stay</option><option>Heritage and culture</option></select></div>
        <div class="fld full"><label for="f-msg">Tell us about your trip</label><textarea id="f-msg" name="message" placeholder="Who is travelling, what pace suits you, anything you'd love to do."></textarea></div>
        <button class="btn solid" type="submit">Plan Your Journey</button>
        <p class="okmsg" id="ok" role="status" hidden></p>
        <p class="small">This preview form does not send data yet. Connect it to your enquiry endpoint when the backend is ready.</p>
      </form>
    </section>

  </div>
</section>

<!-- 4. CALL TO ACTION (shared card, compact; leads to the packages because the enquiry form is already on this page) -->
@include('partials.cta', ['title' => 'Start Your Journey', 'text' => 'Not ready to write yet? Browse our travel, wellness and combination packages, then come back whenever you like.', 'button' => 'Explore Packages', 'href' => route('packages'), 'compact' => true])

</main>
@endsection
