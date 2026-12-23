@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Customizable Packages | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Create your own Kerala journey: choose a travel tier, trip length and destinations day by day, then send an enquiry.">
<meta name="theme-color" content="#12332A">
@endsection
@section('nav')
custom
@endsection
@section('body_attr')
data-nav="custom" data-custom-page
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/customize.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script>window.LUXY_CUSTOMIZE = @json($customPackages ?? []);
window.LUXY_ENQUIRY = { url: @json(route('customize-enquiry', [], false)), token: @json(csrf_token()) };</script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/customize-enquiry.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/customize.js') }}" defer></script>
@endpush

@section('content')
<main id="main">

<!-- 1. HERO -->
<section class="page-hero" aria-labelledby="page-h">
  <div class="page-hero-img"><img src="{{ asset('frontend/assets/images/highlands-preview.webp') }}" alt="" fetchpriority="high" decoding="async"></div>
  <div class="wrap page-hero-in">
    <p class="page-kicker">Customizable Packages</p>
    <h1 id="page-h">Create Your Own Kerala Journey</h1>
    <p class="page-intro">Your holiday, your way. Choose how you like to travel, the tier that suits you, the places you want to see day by day and the experiences to add along the way, then review one bundled estimate before you book. A planner confirms the details and keeps the pace unhurried.</p>
  </div>
</section>

<!-- 2. CUSTOMIZABLE PACKAGE CONFIGURATOR (moved unchanged from the home page; members only, signed-out visitors see a sign-up / log-in pop-up) -->
<section class="sec custom-sec" id="customize" aria-labelledby="cz-h"><div class="wrap custom-wrap">
  <div class="custom-txt">
    <p class="cz-eyebrow">Customizable packages</p>
    <h2 id="cz-h">Build it in three steps</h2>
    <p class="lead">Choose a travel tier, select your trip length and add destinations day by day. Your bundled package estimate updates as you make choices.</p>
    <ol class="custom-steps">
      <li><b>Pick your days</b><span>Choose from one to six days.</span></li>
      <li><b>Choose destinations</b><span>Day by day. Places you chose earlier stay ticked, and locked.</span></li>
      <li><b>Update the total</b><span>Tier, travellers and places contribute to one package estimate.</span></li>
    </ol>
    <p class="custom-note" id="cz-signin" hidden>Sign up or log in to use this option. <a class="btn solid sm" href="{{ route('auth') }}?next=customizable-packages#login">Log in</a> <a class="btn sm" href="{{ route('auth') }}?next=customizable-packages#register">Sign up</a></p>
  </div>
  <div class="custom-viz" aria-hidden="true">
    <div class="cv-day"><b>Day 1</b><span class="cv on">Fort Kochi</span><span class="cv">Munnar</span><span class="cv">Thekkady</span></div>
    <div class="cv-day"><b>Day 2</b><span class="cv lock">Fort Kochi</span><span class="cv">Munnar</span><span class="cv on">Thekkady</span></div>
    <div class="cv-day"><b>Day 3</b><span class="cv lock">Fort Kochi</span><span class="cv on">Munnar</span><span class="cv lock">Thekkady</span><span class="cv">Alleppey</span></div>
  </div>
</div>
<div class="wrap custom-builder-shell" id="customize-builder" data-mode="pkg" hidden>
<div class="cz-modes" role="tablist" aria-label="How would you like to customise?">
  <button type="button" role="tab" id="tab-pkg" aria-controls="pk-app" aria-selected="true" data-mode="pkg"><b>Customise a travel package</b><small>Start from one of our packages and adjust it</small></button>
  <!-- "Build your own journey" tab commented out for now; only "Customise a travel package" is shown.
  <button type="button" role="tab" id="tab-build" aria-controls="cz-app" aria-selected="false" data-mode="build"><b>Build your own journey</b><small>Choose your days and destinations from scratch</small></button>
  -->
</div>
<div class="cz-embed cz-pk-embed"><div id="pk-app" role="tabpanel" aria-labelledby="tab-pkg">
  <section class="card" id="pk-pick" aria-labelledby="pk-h">
    <div class="chead"><h2 id="pk-h">1. Choose a package to customise</h2></div>
    <div class="pk-grid" id="pk-grid"></div>
  </section>
  <section class="card" id="pk-none" role="status" hidden>
    <div class="chead"><h2 id="pk-none-name"></h2></div>
    <p class="help">No customisation is available for this package. <a href="{{ route('contact') }}">Contact us</a> and we will help you plan it.</p>
  </section>
  <div id="pk-edit" hidden>
    <section class="card pk-head" aria-labelledby="pk-edit-title">
      <div class="chead"><h2 id="pk-edit-title"></h2><button class="link" id="pk-change" type="button">Change package</button></div>
      <p class="help">2. Untick places you would like to avoid, choose how many days to spend at each stop, or skip a day completely. Then add extra days if you would like longer.</p>
    </section>
    <div class="cz-daylist" id="pk-days"></div>
    <section class="card pk-extra" aria-labelledby="pk-x-h">
      <div class="chead"><h2 id="pk-x-h">Extend your trip</h2><div id="pk-extra-step"></div></div>
      <p class="help">Add extra days at the end of the journey. Tell us where you would like to spend them.</p>
      <div class="fld" id="pk-extra-note-wrap" hidden><label for="pk-extra-note">Where should we add the extra days?</label><textarea id="pk-extra-note" rows="2" placeholder="e.g. two more days in Munnar, one extra on the houseboat"></textarea></div>
    </section>
    <section class="card pk-enq" aria-labelledby="pk-e-h">
      <div class="chead"><h2 id="pk-e-h">3. Send your enquiry</h2></div>
      <ul class="pk-sum" id="pk-sum"></ul>
      <p class="help pk-warn" id="pk-warn" hidden>Keep at least one day, or add extra days, to send an enquiry.</p>
      <div id="pk-enq-slot"></div>
    </section>
  </div>
</div></div>
<!-- "Build your own journey" panel commented out for now; remove these comment markers (and the tab above) to bring it back.
<div class="cz-embed cz-build-embed"><div hidden="True" id="cz-app"><h3 class="cz-builder-title">Build your custom package</h3>

<div aria-live="polite" id="notice"></div>
<p aria-live="polite" class="sr" id="cz-live"></p>
<ol aria-label="Progress" class="cz-steps">
<li class="on" id="st-1"><span>1</span>Choose your days</li>
<li id="st-2"><span>2</span>Pick destinations</li>
<li id="st-3"><span>3</span>Review your route</li>
</ol>
<div class="cz-grid">
<div class="cz-main">
<section aria-labelledby="cz-tier-heading" class="card">
<div class="chead"><h2 id="cz-tier-heading" style="margin:0">Choose your travel tier</h2></div>
<div class="cz-tier-options" id="cz-tier-options" role="radiogroup" aria-labelledby="cz-tier-heading">
  <label><input type="radio" name="cz-tier" value="silver" checked><span><b>Silver Comfort</b><small>Essential services for a well-paced, comfortable journey.</small></span></label>
  <label><input type="radio" name="cz-tier" value="gold"><span><b>Gold Premium</b><small>Enhanced inclusions and personalised service.</small></span></label>
  <label><input type="radio" name="cz-tier" value="platinum"><span><b>Platinum Signature</b><small>Our top tier: private transport, curated experiences and priority service.</small></span></label>
</div>
</section>
<section aria-labelledby="d-h" class="card">
<div class="chead"><h2 id="d-h" style="margin:0">How many days?</h2><span class="help" id="d-max">Up to 6 days for now</span></div>
<div aria-labelledby="d-h" class="cz-days" id="cz-days" role="radiogroup"></div>
</section>
<div class="cz-daylist" id="cz-daylist"></div>
<section aria-labelledby="cz-e-h" class="card" id="cz-enquiry" hidden>
<div class="chead"><h2 id="cz-e-h">Send your enquiry</h2></div>
<p class="help">Your route is attached automatically. Add your contact details and our team will get in touch to plan it with you. No booking or payment is made.</p>
<div id="cz-enq-slot"></div>
</section>
</div>
<aside aria-labelledby="sm-h" class="cz-side">
<div class="card">
<h2 id="sm-h"><span class="cz-route-title">Your route</span><span class="cz-price-title">Price summary</span></h2>
<div class="cz-route-overview">
<p class="help" id="sm-count">No destinations chosen yet.</p>
<ol class="cz-sum" id="cz-sum"></ol>
</div>
<div class="cz-cost-lines">
  <p class="fx-rate-status" data-fx-status role="status">Loading daily exchange rates…</p>
  <div><span>Package estimate (before tax)</span><b id="cz-package-subtotal"></b></div>
  <div id="cz-insurance-line" hidden><span id="cz-insurance-label"></span><b id="cz-insurance-total"></b></div>
</div>
<div class="cz-grand-total" aria-live="polite" aria-atomic="true"><span>Estimated package total<small id="cz-grand-total-note">Indicative pre-tax estimate; final quote required</small></span><b id="cz-grand-total">$0</b></div>
<p class="help cz-total-note">One bundled pre-tax estimate updates with your tier, route and traveller count. Final seasonal pricing, GST and insurance require a backend quote.</p>
<button class="btn solid" disabled="" id="cz-next" type="button">Send enquiry</button>
<button class="link" id="cz-reset" style="margin-top:14px" type="button">Start over</button>
</div>
</aside>
</div>
</div></div>
--></div>
</section>


<!-- 4. CALL TO ACTION (shared card) -->
@include('partials.cta', ['title' => 'Start Your Journey'])

</main>
@endsection