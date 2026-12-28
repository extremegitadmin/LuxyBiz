@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Privacy Policy | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="How LuxyBiz collects, uses and protects your personal information.">
<meta name="theme-color" content="#12332A">
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<style>
.page-hero.policy-hero{background:#12332A;color:#fff}
.lp{background:#f7f7f4;color:#3c4a45;padding:48px 20px 72px}
.lp-in{max-width:1080px;margin:0 auto;display:grid;grid-template-columns:240px minmax(0,1fr);gap:40px;align-items:start}
.lp-toc{position:sticky;top:110px;font-size:.92rem}
.lp-toc p{font-weight:700;color:#12332A;margin:0 0 10px}
.lp-toc ol{list-style:none;margin:0;padding:0;border-left:1px solid #d9ddd7}
.lp .lp-toc a{display:block;padding:6px 14px;margin-left:-1px;border-left:2px solid transparent;color:#52615b;text-decoration:none;line-height:1.45}
.lp .lp-toc a:hover,.lp .lp-toc a:focus-visible{color:#12332A;border-left-color:#12332A;background:#eef1ec}
.lp-doc{background:#fff;border:1px solid #e4e6e0;border-radius:10px;padding:40px 52px;line-height:1.75}
.lp-date{font-size:.875rem;color:#6b7772;margin:0 0 8px}
.lp-doc section{padding:28px 0;border-bottom:1px solid #eceee9;scroll-margin-top:110px}
.lp-doc section:last-child{border-bottom:0;padding-bottom:0}
.lp-doc h2{font-family:Fraunces,Georgia,serif;font-weight:500;font-size:1.3rem;line-height:1.35;color:#12332A;margin:0 0 12px}
.lp-doc p{margin:0 0 10px}.lp-doc ul{margin:0;padding-left:20px}.lp-doc li{margin-bottom:6px}
.lp-doc a{color:#12332A;text-decoration:underline;text-underline-offset:3px}
@media(max-width:820px){.lp{padding:24px 14px 48px}.lp-in{grid-template-columns:1fr;gap:20px}.lp-toc{position:static}.lp-doc{padding:24px 20px}}
</style>
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
@endpush

@section('content')
<main id="main">
<section class="page-hero policy-hero" aria-labelledby="page-h"><div class="wrap page-hero-in">
<h1 id="page-h">Privacy Policy</h1><p class="page-intro">How we collect, use and protect your information when you use LuxyBiz.</p></div></section>
<div class="lp"><div class="lp-in">
<nav class="lp-toc" aria-label="On this page"><p>On this page</p><ol><li><a href="#s1">1. Information we collect</a></li><li><a href="#s2">2. How we use it</a></li><li><a href="#s3">3. Health information and consent</a></li><li><a href="#s4">4. Sharing your information</a></li><li><a href="#s5">5. Cookies and browser storage</a></li><li><a href="#s6">6. Retention and security</a></li><li><a href="#s7">7. Your rights</a></li><li><a href="#s8">8. Children</a></li><li><a href="#contact">Contact us</a></li></ol></nav>
<article class="lp-doc">
<p class="lp-date">Last updated: <mark>[date of publishing]</mark></p>
<section id="s1"><h2>1. Information we collect</h2><ul><li>Contact and account details: name, email, phone number, country and password.</li><li>Booking details: travel dates, number of adults and children, preferences and notes.</li><li>Documents and insurance details that you upload or provide.</li><li>Health information, such as mobility needs or medical conditions, that you share for wellness planning.</li></ul></section>
<section id="s2"><h2>2. How we use it</h2><ul><li>To answer enquiries and arrange, manage and support bookings.</li><li>To plan suitable travel and wellness programmes.</li><li>To send booking updates, and offers only if you have agreed.</li><li>To meet legal, tax and safety obligations.</li></ul></section>
<section id="s3"><h2>3. Health information and consent</h2><p>We collect health information only with your consent and use it only to plan your stay and keep you safe. You may withdraw consent, although we may then be unable to provide some wellness services.</p></section>
<section id="s4"><h2>4. Sharing your information</h2><p>We share only what is needed with hotels, wellness centres, transport providers, payment processors and technology providers, or with authorities where the law requires it. We do not sell your personal information.</p></section>
<section id="s5"><h2>5. Cookies and browser storage</h2><p>The website uses cookies or browser storage to keep you signed in and remember choices such as currency. You can clear these in your browser settings.</p></section>
<section id="s6"><h2>6. Retention and security</h2><p>We keep information only as long as needed for the purposes above or as the law requires, and use reasonable safeguards to protect it. No online system is completely secure.</p></section>
<section id="s7"><h2>7. Your rights</h2><p>You may ask to access, correct or delete your information, withdraw consent or raise a complaint by writing to us.</p><p>Grievance contact: <mark>[name and designation of grievance officer]</mark></p></section>
<section id="s8"><h2>8. Children</h2><p>A parent or guardian must give details and consent for anyone under 18.</p></section>
<section id="contact"><h2>Contact us</h2><p>{{ config('luxybiz.company') }}, {!! implode(', ', array_map('e', config('luxybiz.address'))) !!}<br>Email: <a href="mailto:{{ config('luxybiz.email') }}">{{ config('luxybiz.email') }}</a><br>Phone: <a href="tel:{{ config('luxybiz.phone_tel') }}">{{ config('luxybiz.phone') }}</a></p></section>
</article>
</div></div>
</main>
@endsection
