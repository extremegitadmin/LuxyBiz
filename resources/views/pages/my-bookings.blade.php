@extends('layouts.plain')

@section('meta')
<title>My Bookings | LuxyBiz Tours &amp; Wellness</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('portal')
bookings
@endsection
@section('body_attr')
data-page="bookings"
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
      <div><h1>My Bookings</h1><p class="sub">Every journey you have booked with LuxyBiz.</p></div>
      <a class="btn" href="{{ route('travel-packages') }}">Explore journeys</a>
    </div>
    <div id="notice" aria-live="polite"></div>
    <div class="card tcard" id="sk" aria-label="Loading your bookings"><div class="sk-card" style="padding:22px"><i class="sk" style="height:44px"></i><i class="sk" style="height:44px"></i><i class="sk" style="height:44px"></i></div></div>
    <div class="toolbar" id="bar" hidden>
      <div class="seg" role="group" aria-label="Filter bookings">
        <button type="button" data-f="all" aria-pressed="true">All<i></i></button>
        <button type="button" data-f="upcoming" aria-pressed="false">Upcoming<i></i></button>
        <button type="button" data-f="past" aria-pressed="false">Past<i></i></button>
        <button type="button" data-f="cancelled" aria-pressed="false">Cancelled<i></i></button>
      </div>
      <div class="search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/></svg><input id="q" type="search" placeholder="Search reference or tour" aria-label="Search bookings"></div>
    </div>
    <div class="card tcard" id="tbl">
      <table class="dt">
        <thead><tr><th scope="col">Reference</th><th scope="col">Tour</th><th scope="col">Travel date</th><th scope="col">Booking status</th><th scope="col">Payment status</th><th scope="col"><span class="sr">Action</span></th></tr></thead>
        <tbody id="rows"></tbody>
      </table>
    </div>
    <p class="help" id="result-count" aria-live="polite" style="margin-top:12px"></p>
    <div class="pager" id="pager" hidden>
      <label class="pager-size">Per page <select id="page-size" aria-label="Bookings per page"><option value="5" selected>5</option><option value="10">10</option><option value="20">20</option></select></label>
      <div class="pager-btns" id="pager-btns"></div>
    </div>
    <div class="card empty-in" id="none" hidden><b>No bookings yet</b>When you book a journey it will appear here.<br><a class="btn solid" href="{{ route('travel-packages') }}">Explore journeys</a></div>
    <div class="card empty-in" id="nomatch" hidden><b>No bookings match</b>Try a different filter or search.<br><button class="btn sm" id="clear" type="button">Clear filters</button></div>
  </main>
  <nav class="mbot" aria-label="Customer portal"><a href="{{ route('dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>Bookings</span></a><!-- HIDDEN FOR NOW (customizable package menu): <a href="{{ route('customize') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg><span>Customize</span></a> --><a href="{{ route('documents') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
</div>
@endsection
