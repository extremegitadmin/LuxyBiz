@extends('layouts.plain')

@section('meta')
<title>Account | LuxyBiz Tours &amp; Wellness</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('portal')
account
@endsection
@section('body_attr')
data-page="account"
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
    <div class="phead"><div><h1>Account</h1><p class="sub">Your details and password.</p></div></div>
    <div id="notice" aria-live="polite"></div>
    <div class="vstack">
      <section class="card" aria-labelledby="pf-h"><h2 id="pf-h">Your details</h2>
        <form class="pform" id="f-prof" novalidate>
          <div class="fld"><label for="a-name">Full name</label><input id="a-name" autocomplete="name" required aria-describedby="a-name-e"><span class="err" id="a-name-e"></span></div>
          <div class="row2">
            <div class="fld"><label for="a-mail">Email</label><input id="a-mail" type="email" readonly aria-describedby="a-mail-h"><span class="help" id="a-mail-h">To change your email, contact your planner.</span></div>
            <div class="fld"><label for="a-phone">Phone</label><input id="a-phone" type="tel" autocomplete="tel" aria-describedby="a-phone-e"><span class="err" id="a-phone-e"></span></div>
          </div>
          <div class="fld"><label for="a-country">Country</label><select id="a-country" data-country-select="settings" autocomplete="country-name"></select><small class="help">Prices will be shown in <b id="a-currency">USD</b>.</small></div>
          <button class="btn solid" type="submit">Save details</button>
        </form>
      </section>
      <section class="card" aria-labelledby="pw-h"><h2 id="pw-h">Change password</h2>
        <form class="pform" id="f-pass" novalidate>
          <div class="fld"><label for="p-cur">Current password</label><div class="pw"><input id="p-cur" type="password" autocomplete="current-password" aria-describedby="p-cur-e"><button type="button" data-toggle="p-cur" aria-label="Show password">Show</button></div><span class="err" id="p-cur-e"></span></div>
          <div class="row2">
            <div class="fld"><label for="p-new">New password</label><div class="pw"><input id="p-new" type="password" autocomplete="new-password" aria-describedby="p-new-e"><button type="button" data-toggle="p-new" aria-label="Show password">Show</button></div><span class="err" id="p-new-e"></span></div>
            <div class="fld"><label for="p-new2">Confirm new password</label><div class="pw"><input id="p-new2" type="password" autocomplete="new-password" aria-describedby="p-new2-e"><button type="button" data-toggle="p-new2" aria-label="Show password">Show</button></div><span class="err" id="p-new2-e"></span></div>
          </div>
          <button class="btn solid" type="submit">Change password</button>
        </form>
      </section>
      <section class="card" aria-labelledby="se-h"><h2 id="se-h">Session</h2>
        <p class="muted">Log out on this device when you are done, especially on a shared computer.</p>
        <a class="btn" href="{{ route('auth') }}#login" data-logout>Log out</a>
        <!-- Design preview only: remove before launch -->
        <hr style="border:0;border-top:1px dashed var(--line);margin:22px 0">
        <!-- <p class="help">Design preview: this demo keeps its data in this browser. You can clear it and start again.</p> -->
        <button class="btn sm danger" type="button" id="demo-reset">Reset demo data</button>
      </section>
    </div>
  </main>
  <nav class="mbot" aria-label="Customer portal"><a href="{{ route('dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>Bookings</span></a><!-- HIDDEN FOR NOW (customizable package menu): <a href="{{ route('customize') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg><span>Customize</span></a> --><a href="{{ route('documents') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
</div>
@endsection
