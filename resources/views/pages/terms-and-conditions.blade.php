@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Terms and Conditions | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Terms for using the LuxyBiz website and booking its services.">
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
<h1 id="page-h">Terms and Conditions</h1><p class="page-intro">Please read these terms before using our website or booking with us.</p></div></section>
<div class="lp"><div class="lp-in">
<nav class="lp-toc" aria-label="On this page"><p>On this page</p><ol><li><a href="#s1">1. About these terms</a></li><li><a href="#s2">2. Accounts and eligibility</a></li><li><a href="#s3">3. Bookings, prices and payment</a></li><li><a href="#s4">4. Travel documents and insurance</a></li><li><a href="#s5">5. Wellness services</a></li><li><a href="#s6">6. Third party providers</a></li><li><a href="#s7">7. Your conduct</a></li><li><a href="#s8">8. Liability</a></li><li><a href="#s9">9. Website content</a></li><li><a href="#s10">10. Governing law and changes</a></li><li><a href="#contact">Contact us</a></li></ol></nav>
<article class="lp-doc">
<p class="lp-date">Last updated: <mark>[date of publishing]</mark></p>
<section id="s1"><h2>1. About these terms</h2><p>This website is operated by LUXYBIZ PRIVATE LIMITED. By using it or making a booking, you agree to these terms, our <a href="{{ route('privacypolicy') }}">Privacy Policy</a> and our <a href="{{ route('cancellationpolicy') }}">Cancellation Policy</a>.</p></section>
<section id="s2"><h2>2. Accounts and eligibility</h2><p>You must be 18 or older to book. Give accurate information and keep your login details secure.</p></section>
<section id="s3"><h2>3. Bookings, prices and payment</h2><p>A booking is confirmed only when we send written confirmation. Prices and availability can change until then. Converted currency amounts are estimates. Taxes and payment terms are shown before you pay.</p></section>
<section id="s4"><h2>4. Travel documents and insurance</h2><p>You are responsible for valid passports, visas, permits and identification. We strongly recommend travel and medical insurance.</p></section>
<section id="s5"><h2>5. Wellness services</h2><p>Wellness and Ayurveda programmes are provided by the chosen centre or practitioner. Website content is not medical advice and no result is guaranteed. Disclose relevant health conditions and consult your doctor before booking.</p></section>
<section id="s6"><h2>6. Third party providers</h2><p>Hotels, transport operators and wellness centres have their own terms, which also apply.</p></section>
<section id="s7"><h2>7. Your conduct</h2><p>Do not misuse the website, and follow local laws and provider rules while travelling.</p></section>
<section id="s8"><h2>8. Liability</h2><p>To the extent permitted by law, our liability for a booking is limited to the amount you paid us for it. Nothing here limits rights you have under consumer protection law.</p></section>
<section id="s9"><h2>9. Website content</h2><p>Text, images and branding belong to LuxyBiz or their owners and may not be reused without permission.</p></section>
<section id="s10"><h2>10. Governing law and changes</h2><p>Indian law applies, and courts in Thiruvananthapuram have jurisdiction, subject to your statutory rights. We may update these terms; the version in force when you book applies to that booking.</p></section>
<section id="contact"><h2>Contact us</h2><p>{{ config('luxybiz.company') }}, {!! implode(', ', array_map('e', config('luxybiz.address'))) !!}<br>Email: <a href="mailto:{{ config('luxybiz.email') }}">{{ config('luxybiz.email') }}</a><br>Phone: <a href="tel:{{ config('luxybiz.phone_tel') }}">{{ config('luxybiz.phone') }}</a></p></section>
</article>
</div></div>
</main>
@endsection
