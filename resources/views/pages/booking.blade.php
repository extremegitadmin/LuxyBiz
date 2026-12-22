@extends('layouts.plain')

@section('html_attr')
data-cur="usd"
@endsection
@section('meta')
<title>Complete your booking | LuxyBiz Tours &amp; Wellness</title>
<meta name="description" content="Enter your travel details and complete your LuxyBiz package booking request.">
<meta name="theme-color" content="#F6F9F5">
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/booking.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/assets/css/traveller-type.css') }}">
@endpush

@push('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-catalog.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-wellness.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-combos.js') }}"></script>
@endpush

@push('service_scripts')
<script src="{{ asset('frontend/assets/js/traveller-type.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-demo-api.js') }}"></script>
@endpush

@push('scripts')
<script src="{{ asset('frontend/assets/js/multiselect.js') }}" defer></script>
<script src="{{ asset('frontend/assets/js/booking.js') }}" defer></script>
@endpush

@section('content')
<a class="skip" href="#main">Skip to content</a>
<header class="booking-header">
  <a class="brand" href="{{ route('home') }}" aria-label="LuxyBiz Tours &amp; Wellness, home">
    <span class="logo"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" width="200" height="200" alt=""></span>
    <span class="brand-copy"><strong>LUXYBIZ</strong><span>TOURS &amp; WELLNESS</span></span>
  </a>
</header>
<main class="booking-main" id="main">
  <div id="booking-notfound" class="booking-card" hidden>
    <h1>Package not found</h1>
    <p>We could not load this package. Return to the packages page and try again.</p>
    <a class="btn solid" href="{{ route('travel-packages') }}">Browse packages</a>
  </div>
  <div id="booking-content" hidden>
    <a class="back-link" id="back-package" href="#">Back to package</a>
    <p class="booking-step">PACKAGE BOOKING</p>
    <h1>Complete your booking</h1>
    <p class="booking-lead" id="booking-lead">Tell us who is travelling. Your planner will confirm availability and final arrangements.</p>
    <div class="booking-layout">
      <section class="booking-card" aria-labelledby="booking-form-heading">
        <h2 id="booking-form-heading">Traveller details</h2>
        <p class="package-name" id="package-name"></p>
        <p class="package-duration" id="package-duration"></p>
        <ol class="checkout-steps" aria-label="Checkout progress">
          <li class="on" data-step-indicator="1" aria-current="step"><span>1</span>Traveller details</li>
          <li data-step-indicator="2"><span>2</span>Health &amp; intake</li>
          <!-- INSURANCE HIDDEN (client request): step indicator
          <li data-step-indicator="3"><span>3</span>Insurance</li>
          -->
          <li data-step-indicator="4"><span>3</span>Confirm to payment</li>
        </ol>
        <form id="booking-form" novalidate>
          <section class="checkout-panel" data-checkout-step="1" aria-labelledby="traveller-step-heading">
            <h3 id="traveller-step-heading">Traveller details</h3>
            <div class="fld tt-field" id="booking-type-field">
              <span class="tt-label" id="booking-type-label">Who is travelling? <span>(required)</span></span>
              <div id="booking-type-picker" aria-labelledby="booking-type-label"></div>
              <span class="tt-err" id="booking-type-err" role="alert"></span>
              <p class="tt-note" id="booking-type-note" role="status"></p>
            </div>
            <div class="frow dates">
              <div class="fld">
                <label for="booking-date">Travel start date</label>
                <input id="booking-date" name="date" type="date" required>
                <span class="err" id="booking-date-err"></span>
              </div>
              <div class="fld">
                <label for="booking-end-date">Travel end date</label>
                <input id="booking-end-date" type="date" readonly>
              </div>
            </div>
            <p class="payment-note" id="booking-availability-status" role="status">Select travel dates to check availability, date-based pricing and GST.</p>
            <div class="frow name-age">
              <div class="fld">
                <label for="booking-name">Lead traveller's full name</label>
                <input id="booking-name" name="name" autocomplete="name" required>
                <span class="err" id="booking-name-err"></span>
              </div>
              <div class="fld">
                <label for="booking-lead-age">Lead traveller's age</label>
                <input id="booking-lead-age" name="leadAge" type="number" min="18" max="120" inputmode="numeric" required>
                <span class="err" id="booking-lead-age-err"></span>
              </div>
            </div>
            <div class="fld">
                <label for="booking-email">Email address</label>
                <input id="booking-email" name="email" type="email" autocomplete="email" required>
                <span class="err" id="booking-email-err"></span>
              </div>
            <div class="frow trio">
              <div class="fld">
                <label for="booking-phone">Phone number</label>
                <input id="booking-phone" name="phone" type="tel" autocomplete="tel" required>
                <span class="err" id="booking-phone-err"></span>
              </div>
              <div class="fld">
                <label for="booking-travelers">Number of adults (13+)</label>
                <select id="booking-travelers" name="travelers">
                  <option value="1">1 adult</option><option value="2" selected>2 adults</option>
                  <option value="3">3 adults</option><option value="4">4 adults</option>
                  <option value="5">5 adults</option><option value="6">6 adults</option>
                </select>
              </div>
              <div class="fld">
                <label for="booking-children">Children (12 and under)</label>
                <select id="booking-children" name="children">
                  <option value="0" selected>0 children</option>
                </select>
              </div>
            </div>
            <!-- Accommodation preference: switched off for now, restore by removing this comment (booking.js falls back to shared rooms while it is off)
            <fieldset class="insurance-choice" id="booking-accommodation-field" hidden>
              <legend>Accommodation preference</legend>
              <label><input type="radio" name="accommodationMode" value="shared" checked><span>Shared Accommodation (default)</span></label>
              <label><input type="radio" name="accommodationMode" value="private"><span>Separate Private Rooms</span></label>
              <small class="upload-help">Final room pricing is supplied by the backend quote.</small>
            </fieldset>
            -->
            <section class="fld" id="booking-guests-section" aria-labelledby="guest-details-heading" hidden>
              <h4 id="guest-details-heading">Other travellers</h4>
              <p class="upload-help">Enter the name and age of each additional adult and child. Anyone aged 13 or over counts as an adult. The lead traveller is listed above.</p>
              <div id="booking-guest-list"></div>
            </section>
            <div class="fld">
              <fieldset class="document-choice" id="booking-document-source" aria-describedby="booking-document-choice-err" hidden>
                <legend>We found documents in your dashboard. Can we use them for this booking, or would you like to upload new ones?</legend>
                <label><input id="booking-use-existing" type="radio" name="documentSource" value="existing"><span>Use documents from my dashboard</span></label>
                <label><input id="booking-upload-new" type="radio" name="documentSource" value="new"><span>Upload new documents</span></label>
              </fieldset>
              <span class="err" id="booking-document-choice-err"></span>
              <div id="booking-existing-documents" hidden>
                <p class="upload-help">Select the document(s) you want to use for this booking.</p>
                <ul class="selected-documents existing-documents" id="booking-existing-documents-list"></ul>
              </div>
              <div id="booking-upload-fields">
                <label for="booking-documents">Lead traveller’s travel document <span>(optional)</span></label>
                <input id="booking-documents" name="documents" type="file" accept=".pdf,.jpg,.jpeg,.png,.docx" multiple aria-describedby="booking-documents-help booking-documents-err">
                <small class="upload-help" id="booking-documents-help">Upload one document for the lead traveller only (passport or ID). PDF, JPG, PNG or DOCX, up to 5 MB.</small>
              </div>
              <ul class="selected-documents" id="booking-documents-list" aria-live="polite" hidden></ul>
              <span class="err" id="booking-documents-err"></span>
            </div>
            <div class="fld">
              <label for="booking-notes">Important details for your planner <span>(optional)</span></label>
              <textarea id="booking-notes" name="notes" rows="3"></textarea>
            </div>
            <div class="form-error" id="booking-form-error" role="alert" hidden></div>
            <button class="btn solid booking-submit" id="checkout-to-intake" type="button" disabled>Continue to health &amp; intake</button>
          </section>
          <section class="checkout-panel" data-checkout-step="2" aria-labelledby="intake-step-heading" hidden>
            <h3 id="intake-step-heading">Health &amp; intake</h3>
            <!-- Multi-select dropdown (was a checkbox list). The options are still real checkboxes named "healthIssues", so js/booking.js reads them unchanged. -->
            <div class="fld ms" id="booking-health-issues" data-multiselect data-placeholder="Select health issues or support needs">
              <label id="booking-health-issues-label" for="booking-health-issues-btn">Main health issues or support needs <span>(optional, select all that apply)</span></label>
              <div class="ms-box">
                <button class="ms-btn" id="booking-health-issues-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="booking-health-issues-panel" aria-describedby="booking-health-issues-help">
                  <span class="ms-text">Select health issues or support needs</span>
                  <svg class="ms-chev" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4"/></svg>
                </button>
                <div class="ms-panel" id="booking-health-issues-panel" role="group" aria-labelledby="booking-health-issues-label" hidden>
                  <label class="ms-opt"><input type="checkbox" name="healthIssues" value="wheelchair"><span>Wheelchair or mobility aid</span></label>
                  <label class="ms-opt"><input type="checkbox" name="healthIssues" value="walking-stairs"><span>Difficulty walking long distances or climbing stairs</span></label>
                  <label class="ms-opt"><input type="checkbox" name="healthIssues" value="heart-bp"><span>Heart condition or high blood pressure</span></label>
                  <label class="ms-opt"><input type="checkbox" name="healthIssues" value="diabetes"><span>Diabetes</span></label>
                  <label class="ms-opt"><input type="checkbox" name="healthIssues" value="allergies"><span>Severe allergies (food, medicine or insect)</span></label>
                </div>
              </div>
              <ul class="ms-chips" aria-label="Selected health issues or support needs" hidden></ul>
              <small class="upload-help" id="booking-health-issues-help">Optional. You can choose more than one. This helps your planner arrange suitable transport, rooms, meals and pace.</small>
            </div>
            <div class="fld">
              <label for="booking-health-intake">Current health message <span>(optional)</span></label>
              <textarea id="booking-health-intake" aria-describedby="booking-health-intake-help" maxlength="1200" rows="5" placeholder="Tell your planner about your current condition, any medication, recent surgery or illness, or anything else we should know."></textarea>
              <small class="upload-help" id="booking-health-intake-help">Frontend preview only: this text stays in the page and is not saved or sent. Secure backend handling must be connected before launch.</small>
            </div>
            <div class="checkout-actions">
              <button class="btn" type="button" data-checkout-back="1">Back</button>
              <button class="btn solid" type="button" id="checkout-to-insurance">Continue to confirm payment</button>
            </div>
          </section>
          <!-- INSURANCE HIDDEN (client request): travel insurance step. Remove this comment wrapper (and see js/booking.js, css/booking.css notes) to bring it back.
          <section class="checkout-panel" data-checkout-step="3" aria-labelledby="insurance-step-heading" hidden>
            <h3 id="insurance-step-heading">Travel insurance</h3>
            <fieldset class="insurance-choice">
              <legend>Would you like to add travel insurance?</legend>
              <label><input id="insurance-no" type="radio" name="insurance" value="no" checked><span>No</span></label>
              <label><input id="insurance-yes" type="radio" name="insurance" value="yes"><span>Yes</span></label>
            </fieldset>
            <div id="insurance-plans" hidden>
              <fieldset class="insurance-plans">
                <legend>Select one plan</legend>
                <label class="insurance-plan" for="insurance-essential">
                  <input id="insurance-essential" type="radio" name="insurancePlan" value="essential">
                  <span><b>Essential Travel Cover</b><small>Illustrative emergency medical and trip-interruption cover.</small></span>
                  <strong data-insurance-price="essential"></strong>
                </label>
                <label class="insurance-plan" for="insurance-comprehensive">
                  <input id="insurance-comprehensive" type="radio" name="insurancePlan" value="comprehensive">
                  <span><b>Comprehensive Travel Cover</b><small>Illustrative medical, baggage and trip-disruption cover.</small></span>
                  <strong data-insurance-price="comprehensive"></strong>
                </label>
              </fieldset>
            </div>
            <p class="err" id="insurance-error" role="alert"></p>
            <div class="checkout-actions">
              <button class="btn" type="button" data-checkout-back="2">Back</button>
              <button class="btn solid" type="button" id="checkout-to-payment">Continue to confirm payment</button>
            </div>
          </section>
          -->
          <section class="checkout-panel" data-checkout-step="4" aria-labelledby="payment-step-heading" hidden>
            <h3 id="payment-step-heading">Confirm to payment</h3>
            <p class="payment-note">Booking confirmation and secure payment require the backend booking service.</p>
            <button class="btn solid booking-submit" id="payment-button" type="button" disabled>Confirm to payment</button>
            <div class="checkout-actions">
              <button class="btn" type="button" data-checkout-back="2">Back</button>
            </div>
          </section>
        </form>
        <section class="booking-confirmation" id="booking-confirmation" aria-live="polite" hidden>
          <h3>Booking confirmation</h3>
          <p id="booking-confirmation-message"></p>
        </section>
      </section>
      <aside class="booking-card price-card" aria-labelledby="price-heading">
        <h2 id="price-heading">Price summary</h2>
        <p class="price-package" id="price-package"></p>
        <p class="fx-rate-status" data-fx-status role="status">Waiting for the date-based booking quote…</p>
        <p class="payment-note" id="booking-quote-status" role="status" tabindex="-1">Date-based pricing, GST and availability will be shown when the backend quote is available.</p>
        <div class="promo-entry">
          <label for="promo-code">Promo code</label>
          <div class="promo-controls">
            <input id="promo-code" type="text" autocomplete="off" maxlength="32" placeholder="Enter promo code">
            <button class="btn sm" id="apply-promo" type="button">Apply</button>
          </div>
          <p class="promo-status" id="promo-status" role="status" aria-live="polite">Use code LUXY10 for 10% off your total.</p>
        </div>
        <div class="price-line"><span>Travellers</span><b id="price-count">2 adults</b></div>
        <div class="price-line" id="price-travel-line" hidden><span id="price-travel-label">Travel package</span><b id="price-travel"></b></div>
        <div class="price-line" id="price-wellness-line" hidden><span id="price-wellness-label">Ayurveda program</span><b id="price-wellness"></b></div>
        <ul class="price-breakdown" id="price-breakdown" aria-label="How your price is calculated" hidden></ul>
        <div class="price-line"><span>Package subtotal</span><b id="price-subtotal">—</b></div>
        <div class="price-line"><span id="gst-label">GST</span><b id="gst-total">—</b></div>
        <div class="price-line" id="insurance-price-line" hidden><span id="insurance-line-label">Insurance</span><b id="insurance-total"></b></div>
        <!-- <div class="price-line total-line"><span id="total-label">Total</span><b id="price-total">—</b></div> -->
        <div class="price-line" id="promo-discount-line" hidden>
          <span id="promo-discount-label">Promo discount</span>
          <b id="promo-discount-total"></b>
        </div>
        <div class="price-line total-line">
          <span id="total-label">Total</span>
          <b class="total-amount">
            <del id="price-original-total" aria-label="Original total" hidden></del>
            <span id="price-total">—</span>
          </b>
        </div>
        <p class="price-disclaimer">Departures inside the booking cutoff or dates marked unavailable cannot be booked online.</p>
      </aside>
    </div>
  </div>
</main>
@endsection
