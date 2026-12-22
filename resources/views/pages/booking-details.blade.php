@extends('layouts.plain')

@section('meta')
<title>Booking details | LuxyBiz Tours &amp; Wellness</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('portal')
detail
@endsection
@section('body_attr')
data-page="detail"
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

@push('service_scripts')
<script src="{{ asset('frontend/assets/js/luxy-demo-api.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/portal.js') }}" defer></script>
@endpush

@section('content')
@include('partials.portal-sidebar')
  <main class="main" id="main" aria-busy="false">
    <div id="notice" aria-live="polite"></div>
    <div id="detail"><div class="grid"><div class="card sk-card wide"><i class="sk" style="height:34px;width:50%"></i><i class="sk"></i><i class="sk"></i></div></div></div>
  </main>
  <nav class="mbot" aria-label="Customer portal"><a href="{{ route('dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>Bookings</span></a><!-- HIDDEN FOR NOW (customizable package menu): <a href="{{ route('customize') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg><span>Customize</span></a> --><a href="{{ route('documents') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
</div>
@endsection
