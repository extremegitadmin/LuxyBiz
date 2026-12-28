@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>Cancellation Policy | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Cancellation, refund and rescheduling terms for LuxyBiz bookings.">
<meta name="theme-color" content="#12332A">
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/policy.css') }}">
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
<h1 id="page-h">Cancellation Policy</h1><p class="page-intro">What happens if you need to cancel or change a booking.</p></div></section>
<div class="sec foam policy-sec"><div class="wrap policy-grid">
<nav class="policy-toc" aria-label="On this page"><p>On this page</p><ol><li><a href="#s1">How to cancel</a></li><li><a href="#s2">Cancellation charges</a></li><li><a href="#s3">Refunds</a></li><li><a href="#s4">Changes and rescheduling</a></li><li><a href="#s5">Unused services</a></li><li><a href="#s6">Cancellation by LuxyBiz</a></li><li><a href="#s7">Events beyond our control</a></li></ol></nav>
<article class="policy-body">
<p class="policy-date">Last updated: <mark>[date of publishing]</mark></p>
<section id="s1"><h2>1. How to cancel</h2><p>Send your request from <a href="{{ route('my-bookings') }}">My Bookings</a> or email us with your booking reference. A request takes effect when we receive it, and we confirm the outcome in writing.</p></section>
<section id="s2"><h2>2. Cancellation charges</h2><div class="policy-table"><table><thead><tr><th>When you cancel</th><th>Charge (of booking value)</th></tr></thead><tbody><tr><td>30 days or more before arrival</td><td><mark>[%]</mark></td></tr><tr><td>15 to 29 days before</td><td><mark>[%]</mark></td></tr><tr><td>7 to 14 days before</td><td><mark>[%]</mark></td></tr><tr><td>Less than 7 days before, or no-show</td><td><mark>[%]</mark></td></tr></tbody></table></div><p>Hotels, airlines, wellness centres and peak season bookings may have stricter terms. These are shown before you pay.</p></section>
<section id="s3"><h2>3. Refunds</h2><p>Approved refunds go to the original payment method within <mark>[number]</mark> working days. Bank, payment gateway and currency conversion charges may be deducted.</p></section>
<section id="s4"><h2>4. Changes and rescheduling</h2><p>Changes depend on availability. Any difference in price and supplier change fees are payable by you.</p></section>
<section id="s5"><h2>5. Unused services</h2><p>There is generally no refund for services you miss or leave early. If a treatment is stopped on medical advice, we will try to arrange an alternative or credit where the provider allows it.</p></section>
<section id="s6"><h2>6. Cancellation by LuxyBiz</h2><p>If we cancel a confirmed booking, we will offer an alternative or a full refund of the amount paid to us.</p></section>
<section id="s7"><h2>7. Events beyond our control</h2><p>For natural disasters, extreme weather, strikes, epidemics or government restrictions, refunds or credits depend on what we can recover from suppliers.</p></section>
<section><h2>Contact us</h2><p>{{ config('luxybiz.company') }}, {!! implode(', ', array_map('e', config('luxybiz.address'))) !!}<br>Email: <a href="mailto:{{ config('luxybiz.email') }}">{{ config('luxybiz.email') }}</a><br>Phone: <a href="tel:{{ config('luxybiz.phone_tel') }}">{{ config('luxybiz.phone') }}</a></p></section>
</article></div></div>
</main>
@endsection
