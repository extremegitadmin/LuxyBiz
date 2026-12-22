@extends('layouts.plain')

@section('meta')
<title>Dashboard | LuxyBiz Tours &amp; Wellness</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('portal')
dashboard
@endsection
@section('body_attr')
data-page="dashboard"
@endsection

@push('head_scripts')
@include('partials.auth-guard')
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/portal.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/portal.js') }}" defer></script>
@endpush

@section('content')
@include('partials.portal-sidebar')
  <main class="main" id="main" aria-busy="false">
    <div class="phead">
      <div><h1>Welcome, <span id="first"></span></h1><p class="sub" id="subline">&nbsp;</p></div>
      <a class="btn" href="{{ route('travel-packages') }}">Explore packages</a>
    </div>
    <div id="notice" aria-live="polite"></div>

    <div class="grid" id="s-loading" aria-label="Loading your dashboard">
      <div class="card sk-card wide"><i class="sk" style="height:200px"></i><i class="sk" style="height:18px;width:40%"></i><i class="sk" style="height:18px;width:70%"></i></div>
      <div class="card sk-card"><i class="sk" style="height:18px;width:50%"></i><i class="sk"></i><i class="sk"></i><i class="sk"></i></div>
      <div class="card sk-card"><i class="sk" style="height:56px"></i><i class="sk" style="height:56px"></i><i class="sk" style="height:56px"></i></div>
    </div>

    <div class="grid" id="s-ready" hidden>
      <section class="card jny wide" id="jny" aria-labelledby="jny-h" hidden>
        <div class="photo"><img id="jny-img" src="" alt="" loading="lazy"></div>
        <div class="jbody">
          <p class="eyebrow">Upcoming journey</p>
          <h2 id="jny-h"><span id="j-tour"></span></h2>
          <p class="when"><span id="j-dates"></span><span class="dot" aria-hidden="true"></span><span id="j-len"></span></p>
          <div class="chips" id="j-chips"></div>
          <div class="count" role="timer" aria-live="off"><b id="j-days"></b><span id="j-unit"></span><i class="cbar" aria-hidden="true"><i id="j-bar"></i></i></div>
          <div class="acts"><a class="btn solid" id="j-itin" href="{{ route('my-bookings') }}">View itinerary</a><a class="btn" id="j-book" href="{{ route('my-bookings') }}">Booking details</a></div>
        </div>
      </section>

      <section class="card empty wide" id="jny-empty" aria-labelledby="je-h" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg>
        <div><h2 id="je-h">No upcoming journey</h2><p>When you book, your next trip appears here with a countdown, your itinerary and your documents.</p></div>
        <a class="btn solid" href="{{ route('travel-packages') }}">Explore packages</a>
      </section>

      <section class="card wide" aria-labelledby="q-h">
        <div class="chead"><h2 id="q-h">Quick links</h2></div>
        <ul class="quick">
          <li><a href="{{ route('my-bookings') }}"><span class="qi"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg></span><span class="qt"><b>My Bookings</b><small id="q-b"></small></span><svg class="go" viewBox="0 0 16 16" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
          <li><a href="{{ route('my-bookings') }}" id="q-itin"><span class="qi"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg></span><span class="qt"><b>Itinerary</b><small id="q-i"></small></span><svg class="go" viewBox="0 0 16 16" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
          <li><a href="{{ route('documents') }}"><span class="qi"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg></span><span class="qt"><b>Documents</b><small id="q-d"></small></span><svg class="go" viewBox="0 0 16 16" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
        </ul>
      </section>
    </div>
  </main>
  <nav class="mbot" aria-label="Customer portal"><a href="{{ route('dashboard') }}" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>Bookings</span></a><a href="{{ route('documents') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
</div>
@endsection
