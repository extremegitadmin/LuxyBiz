<a class="skip" href="#main">Skip to content</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="i-home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9H4z"/><path d="M10 20v-6h4v6"/></symbol>
<symbol id="i-book" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></symbol>
<symbol id="i-doc" viewBox="0 0 24 24"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-4 3-6 7-6s7 2 7 6"/></symbol>
<symbol id="i-out" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/></symbol>
<symbol id="i-route" viewBox="0 0 24 24"><circle cx="6" cy="18" r="2.4"/><circle cx="18" cy="6" r="2.4"/><path d="M8.4 18H14a3.5 3.5 0 0 0 0-7h-4a3.5 3.5 0 0 1 0-7h5.6"/></symbol>
<symbol id="i-arrow" viewBox="0 0 16 16"><path d="M2 8h12M9 3l5 5-5 5"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></symbol>
</defs></svg>
<div class="portal">
  <aside class="side" aria-label="Account">
    <a class="brand" href="{{ route('home') }}" aria-label="LuxyBiz Tours &amp; Wellness, home">
      <span class="mark"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" width="200" height="200" alt=""></span>
      <span class="bc"><strong>LuxyBiz</strong><span>TOURS &amp; WELLNESS</span></span>
    </a>
    <nav class="pnav" aria-label="Customer portal"><a href="{{ route('dashboard') }}" @if (trim($__env->yieldContent('portal')) === 'dashboard') aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-home"/></svg><span>Dashboard</span></a><a href="{{ route('my-bookings') }}" @if (trim($__env->yieldContent('portal')) === 'bookings') aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-book"/></svg><span>My Bookings</span></a><!-- HIDDEN FOR NOW (customizable package menu): <a href="{{ route('customize') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-route"/></svg><span>Customize</span></a> --><a href="{{ route('documents') }}" @if (trim($__env->yieldContent('portal')) === 'documents') aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg><span>Documents</span></a><a href="{{ route('account') }}" @if (trim($__env->yieldContent('portal')) === 'account') aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-user"/></svg><span>Account</span></a></nav>
    <div class="who"><span class="av" id="av" aria-hidden="true"></span><span class="wn"><b id="who-name"></b><small id="who-mail"></small></span></div>
    <a class="logout" href="{{ route('auth') }}#login" data-logout><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-out"/></svg><span>Log out</span></a>
  </aside>
  <header class="mtop">
    <a class="brand" href="{{ route('home') }}" aria-label="LuxyBiz, home"><span class="mark"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" width="200" height="200" alt=""></span><span class="bc"><strong>LuxyBiz</strong></span></a>
    <a class="logout sm" href="{{ route('auth') }}#login" data-logout><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-out"/></svg><span>Log out</span></a>
  </header>
