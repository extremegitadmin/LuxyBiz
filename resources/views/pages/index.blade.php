@extends('layouts.app')

@section('html_attr')
data-cur="inr"
@endsection
@section('meta')
<title>LuxyBiz Tours &amp; Wellness | Kerala Journeys</title>
<meta name="description" content="Discover private Kerala journeys, restorative wellness stays and thoughtful travel with LuxyBiz.">
<meta name="theme-color" content="#F6F9F5">
@endsection
@section('nav')
home
@endsection
@section('body_attr')
data-nav="home"
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/site.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/header.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/gate.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/inner.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/site.js') }}" defer></script>
@endpush

@section('content')
<main id="main">
  <section class="hero" id="top" aria-labelledby="h1">
    <div class="stage">
      <div class="scenes">
        <img class="scene is-active" src="{{ asset('frontend/assets/images/backwaters-slider.webp') }}" alt="" fetchpriority="high" decoding="async">
      </div>
      <div class="shade"></div>
      <div class="hint" aria-hidden="true">Kerala, at your pace</div>
      <div class="wrap hero-in">
        <h1 id="h1"><span>Meet LuxyBiz.</span><span>Find your pace in Kerala.</span></h1>
        <p class="hero-sub">Private journeys, restorative wellness and local care, thoughtfully brought together for the way you want to travel.</p>
        <hr class="hero-rule" aria-hidden="true">
        <div class="btns">
          <a class="btn light solid" href="{{ route('journeys') }}">Explore Journeys</a>
          <a class="btn light" href="{{ route('contact') }}#plan">Plan Your Journey</a>
        </div>
      </div>
    </div>
  </section>

  <section class="sec" id="about" aria-labelledby="about-h">
    <div class="wrap home-intro">
      <div>
        <p class="page-kicker">A little about us</p>
        <h2 id="about-h">Kerala, thoughtfully experienced.</h2>
        <p class="lead">LuxyBiz brings local knowledge, considered stays and unhurried planning together, so your journey feels personal from the first conversation.</p>
        <div class="btns"><a class="btn solid" href="{{ route('about') }}">Learn More About Us</a></div>
      </div>
      <div class="arch home-visual">
        <img src="{{ asset('frontend/assets/images/highlands-preview.webp') }}" alt="Misty green hills in Kerala" loading="lazy" decoding="async">
      </div>
    </div>
  </section>

  <section class="sec why-section" aria-labelledby="why-h">
    <div class="wrap">
      <div class="sechead"><h2 id="why-h">Why LuxyBiz</h2></div>
      <ul class="three">
        <li><h3>Pace comes first</h3><p>We plan around how you like to travel, then fit the sights around it.</p></li>
        <li><h3>One planner throughout</h3><p>The person who plans your trip is the person you can call along the way.</p></li>
        <li><h3>Clear pricing</h3><p>You see the full price in your selected currency before you commit, with no surprises later.</p></li>
      </ul>
    </div>
  </section>

  <section class="sec foam" aria-labelledby="travel-h">
    <div class="wrap">
      <div class="jhead">
        <div><h2 id="travel-h">Featured travel packages</h2><p class="lead compact-lead">Private journeys and experiences, with the details taken care of.</p></div>
        <a class="tlink" href="{{ route('travel-packages') }}">View All Travel Packages</a>
      </div>
      <div class="jgrid home-feature-grid">
        <article class="jc">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/highlands-preview.webp') }}" alt="Tea gardens across the Munnar hills" loading="lazy" decoding="async"></div>
          <h3>Munnar Mist &amp; Tea Trails</h3>
          <p class="d">Estate walks, a planter&rsquo;s bungalow and slow mornings above the clouds.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=munnar-mist-tea-trails">Explore Package</a>
        </article>
        <article class="jc">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/pkg-alleppey.jpg') }}" alt="A houseboat on Kerala&rsquo;s palm-lined backwaters" loading="lazy" decoding="async"></div>
          <h3>Alleppey Private Houseboat Escape</h3>
          <p class="d">A private houseboat, a village canoe and meals cooked on board.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=alleppey-private-houseboat-escape">Explore Package</a>
        </article>
        <article class="jc">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/pkg-varkala.jpg') }}" alt="Varkala&rsquo;s red cliffs above the Arabian Sea" loading="lazy" decoding="async"></div>
          <h3>Varkala Cliffside Calm</h3>
          <p class="d">A cliff-top villa, quiet beaches and long evenings by the sea.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=varkala-cliffside-calm">Explore Package</a>
        </article>
        <article class="jc">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/pkg-wellness.jpg') }}" alt="Morning yoga by the sea" loading="lazy" decoding="async"></div>
          <h3>Kerala Wellness Retreat</h3>
          <p class="d">Daily yoga, restorative meals and a lot of unscheduled time.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=kerala-wellness-retreat">Explore Package</a>
        </article>
        <article class="jc">
          <div class="arch home-feature-image"><img src="https://images.unsplash.com/photo-1741243780976-998c58d1b3aa?fm=jpg&amp;q=80&amp;w=800&amp;h=600&amp;fit=crop&amp;auto=format" alt="A Theyyam ritual performance lit by fire" loading="lazy" decoding="async"></div>
          <h3>Heritage and Temple Towns</h3>
          <p class="d">Old palaces, lamp-lit temple evenings and a guide who grew up nearby.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=heritage-and-temple-towns">Explore Package</a>
        </article>
        <article class="jc">
          <div class="arch home-feature-image"><img src="https://images.unsplash.com/photo-1736950825214-1b5e2bdbb5f8?fm=jpg&amp;q=80&amp;w=800&amp;h=600&amp;fit=crop&amp;auto=format" alt="Tea gardens of the Kannan Devan hills" loading="lazy" decoding="async"></div>
          <h3>Highlands to Backwaters Grand Loop</h3>
          <p class="d">Cool hills first, then the water. The full arc of Kerala in nine nights.</p>
          <a class="tlink" href="{{ route('package-tiers') }}?package=highlands-to-backwaters-grand-loop">Explore Package</a>
        </article>
      </div>
    </div>
  </section>

  <!-- <section class="sec" aria-labelledby="wellness-h">
    <div class="wrap">
      <div class="jhead">
        <div><h2 id="wellness-h">Featured wellness packages</h2><p class="lead compact-lead">Restorative Ayurveda programs for a few days or a little longer.</p></div>
        <a class="tlink" href="{{ route('wellness-packages') }}">Explore Wellness</a>
      </div>
      <div class="jgrid home-feature-grid">
        <article class="jc home-wellness-card">
          <p class="page-kicker">3 days</p>
          <h3>Ayurveda Short Reset</h3>
          <p class="d">A short, restorative pause with daily massage, yoga and light Ayurvedic meals.</p>
          <a class="tlink" href="{{ route('wellness-package') }}?package=ayurveda-3-day">Explore Program</a>
        </article>
        <article class="jc home-wellness-card">
          <p class="page-kicker">7 days</p>
          <h3>Ayurveda Rest and Restore</h3>
          <p class="d">A full week of personalised therapies, yoga and seasonal Kerala food.</p>
          <a class="tlink" href="{{ route('wellness-package') }}?package=ayurveda-7-day">Explore Program</a>
        </article>
        <article class="jc home-wellness-card">
          <p class="page-kicker">14+ days</p>
          <h3>Ayurveda Extended Stay</h3>
          <p class="d">A longer retreat with a phased plan, regular reviews and time to truly unwind.</p>
          <a class="tlink" href="{{ route('wellness-package') }}?package=ayurveda-14-day">Explore Program</a>
        </article>
      </div>
    </div>
  </section> -->

  <!-- <section class="sec foam" aria-labelledby="combo-h">
    <div class="wrap home-path">
      <div>
        <p class="page-kicker">Two ways to unwind</p>
        <h2 id="combo-h">Travel + Wellness</h2>
        <p class="lead">Pair the places you want to discover with time set aside for wellbeing. Build a balanced Kerala escape in one considered itinerary.</p>
      </div>
      <a class="btn solid" href="{{ route('travel-wellness-combos') }}">Explore Travel + Wellness</a>
    </div>
  </section> -->

  <!-- <section class="sec" aria-labelledby="custom-h">
    <div class="wrap home-path">
      <div>
        <p class="page-kicker">Made for you</p>
        <h2 id="custom-h">Your journey, your choices.</h2>
        <p class="lead">Choose your travel style, trip length and destinations day by day to create a Kerala journey that feels like yours.</p>
      </div>
      <a class="btn solid" href="{{ route('customizable-packages') }}" data-customize>Customise Your Journey</a>
    </div>
  </section> -->

  <section class="sec foam" aria-labelledby="journeys-h">
    <div class="wrap">
      <div class="jhead">
        <div><h2 id="journeys-h">Featured journeys &amp; destinations</h2><p class="lead compact-lead">A first glimpse of Kerala&rsquo;s many moods.</p></div>
        <a class="tlink" href="{{ route('journeys') }}">Explore Journeys</a>
      </div>
      <div class="jgrid home-feature-grid">
        <a class="jc home-destination" href="{{ route('journeys') }}">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/highlands-slider.webp') }}" alt="Misty highlands and tea plantations" loading="lazy" decoding="async"></div>
          <h3>The Highlands</h3><p class="d">Munnar and Wayanad, above the cloud line.</p>
        </a>
        <a class="jc home-destination" href="{{ route('journeys') }}">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/backwaters-preview.jpeg') }}" alt="A quiet Kerala backwater framed by palms" loading="lazy" decoding="async"></div>
          <h3>The Backwaters</h3><p class="d">Alleppey and Kumarakom, by slow boat.</p>
        </a>
        <a class="jc home-destination" href="{{ route('journeys') }}">
          <div class="arch home-feature-image"><img src="{{ asset('frontend/assets/images/coastals-slider.webp') }}" alt="Kerala coastline beside the Arabian Sea" loading="lazy" decoding="async"></div>
          <h3>The Coast</h3><p class="d">Varkala and Kovalam, where cliffs meet the sea.</p>
        </a>
      </div>
    </div>
  </section>

  <section class="sec" aria-labelledby="testimonials-h">
    <div class="wrap">
      <div class="sechead"><h2 id="testimonials-h">What travellers remember</h2></div>
      <div class="tview">
        <figure class="quote">
          <span class="stars" role="img" aria-label="5 out of 5 stars"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg></span>
          <blockquote>The houseboat night was the first time in years I switched my phone off without being told to.</blockquote>
          <figcaption><b>Meera K.</b>Alleppey Private Houseboat Escape</figcaption>
        </figure>
        <figure class="quote">
          <span class="stars" role="img" aria-label="5 out of 5 stars"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9-1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg></span>
          <blockquote>The rain came in on day three and our planner reworked the route before breakfast. It turned out better than the original.</blockquote>
          <figcaption><b>Daniel R.</b>Munnar Mist &amp; Tea Trails</figcaption>
        </figure>
        <figure class="quote">
          <span class="stars" role="img" aria-label="5 out of 5 stars"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3l6.9-1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9-1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9-1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21.1 7 14.2 2 9.3 6.9 1z"/></svg></span>
          <blockquote>We paired a week of travel with five days of wellness. It was the first holiday where we came back rested.</blockquote>
          <figcaption><b>Thomas &amp; Anika W.</b>Travel &amp; Wellness Combo</figcaption>
        </figure>
      </div>
      <!-- <p class="tnote">Sample testimonials for design review. Replace with approved client quotes before launch.</p> -->
    </div>
  </section>

  @include('partials.cta', ['title' => 'Ready to plan your Kerala journey?', 'text' => 'Tell us what you have in mind. Our team will help you take the next step.', 'button' => 'Contact Us', 'href' => route('contact'), 'compact' => true])
</main>
@endsection
