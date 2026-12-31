(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var CAT = window.LuxyCatalog, S = window.LuxyStore, CU = window.LuxyCurrency, API = window.LuxyApi, params = window.LuxyUrl.params();
  var demoMode = document.documentElement.getAttribute('data-booking-mode') === 'demo';
  var slug = params.get('package') || '', tour = CAT.get(slug), form = $('#booking-form');
  if (tour && CAT.db && !tour.db) tour = null;   /* draft or removed packages cannot be booked */
  /* Customizable package: ?custom=1 reads the route and choices the builder saved in the member's draft */
  var custom = null, draft = null;
  if (params.get('custom') === '1' && S) {
    draft = S.customDraft();
    var okRoute = draft && Number.isInteger(draft.days) && draft.days >= 1 && draft.days <= (CAT.MAX_CUSTOM_DAYS || 6) && Array.isArray(draft.picks);
    if (okRoute) for (var d = 0; d < draft.days; d++) if (!Array.isArray(draft.picks[d]) || draft.picks[d].length !== 1 || !CAT.destination(draft.picks[d][0])) okRoute = false;
    if (okRoute) {
      custom = { days: draft.days, picks: draft.picks.slice(0, draft.days), details: draft.details || {} };
      tour = { slug: 'custom-journey', name: 'Custom Kerala journey', nights: draft.days - 1 };
    }
  }
  if (!tour || !S) {
    $('#booking-notfound').hidden = false;
    return;
  }

  var date = $('#booking-date'), endDate = $('#booking-end-date'), name = $('#booking-name');
  var email = $('#booking-email'), phone = $('#booking-phone'), travelers = $('#booking-travelers');
  var children = $('#booking-children');
  var TT = window.LuxyTravellerType;
  var travellerType = TT.valid(params.get('traveller')) ? params.get('traveller') : '';
  var documents = $('#booking-documents');
  var existingDocuments = S.docs().filter(function (doc) { return doc.source === 'You'; });
  var documentSource = $('#booking-document-source');
  var uploadFields = $('#booking-upload-fields');
  var existingDocumentFields = $('#booking-existing-documents');
  if (existingDocuments.length) {
    documentSource.hidden = false;
    existingDocuments.forEach(function (doc, index) {
      var item = document.createElement('li');
      var label = document.createElement('label');
      var checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.name = 'existingDocuments';
      checkbox.value = doc.id;
      checkbox.id = 'booking-existing-document-' + index;
      label.htmlFor = checkbox.id;
      label.appendChild(checkbox);
      label.appendChild(document.createTextNode(' ' + doc.name));
      item.appendChild(label);
      $('#booking-existing-documents-list').appendChild(item);
    });
  }
  if (demoMode) {
    $('#booking-lead').textContent = 'Complete the details to submit a booking request. Availability must be confirmed by our team; payment is not processed here.';
    $('#payment-step-heading').textContent = 'Submit booking request';
    $('#payment-button').textContent = 'Submit booking request';
    var paymentStep = $('[data-step-indicator="4"]');
    paymentStep.removeChild(paymentStep.lastChild);
    paymentStep.appendChild(document.createTextNode('Booking request'));
  }
  var cutoffDays = 5, unavailableDates = [], quoteSequence = 0, currentQuote = null, appliedPromoCode = '';
  var promoInput = $('#promo-code'), promoStatus = $('#promo-status');
  /* promo message colour: red when the code is not valid, green when it is applied, grey otherwise */
  function setPromoTone(tone) {
    promoStatus.classList.toggle('is-bad', tone === 'bad'); promoStatus.classList.toggle('is-ok', tone === 'ok');
    promoInput.classList.toggle('is-bad', tone === 'bad'); if (tone === 'bad') promoInput.setAttribute('aria-invalid', 'true'); else promoInput.removeAttribute('aria-invalid');
  }

  function isoDate(value) {
    return value.getFullYear() + '-' + ('0' + (value.getMonth() + 1)).slice(-2) + '-' + ('0' + value.getDate()).slice(-2);
  }
  function addDays(iso, days) {
    var value = new Date(iso + 'T00:00:00');
    value.setDate(value.getDate() + days);
    return isoDate(value);
  }
  function setCutoff(days) {
    if (!Number.isInteger(days) || days < 0) throw new Error('Booking rules returned an invalid cutoff.');
    cutoffDays = days;
    var minDate = addDays(isoDate(new Date()), cutoffDays);
    date.min = minDate;
    if (date.value && date.value < minDate) date.value = '';
  }
  setCutoff(cutoffDays);
  date.value = params.get('date') || '';
  if (date.value < date.min) date.value = '';
  /* Travel + Wellness combo: ?wellness=<3|5|7|10|14> adds an Ayurveda program after the travel package */
  var wellnessDays = CAT.comboDays && CAT.comboDays.indexOf(+params.get('wellness')) > -1 ? +params.get('wellness') : 0;
  var totalNights = tour.nights + wellnessDays;
  var displayName = custom ? 'Custom Kerala journey (' + custom.days + (custom.days === 1 ? ' day' : ' days') + ')' : tour.name + (wellnessDays ? ' + ' + wellnessDays + '-day Ayurveda program' : '');
  var duration = (totalNights + 1) + ' days / ' + totalNights + ' nights';
  $('#package-name').textContent = displayName;
  $('#package-duration').textContent = duration + (date.value ? ' · ' + new Date(date.value + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '');
  $('#price-package').textContent = displayName;
  if (custom) {
    var route = document.createElement('p');
    route.className = 'package-duration';
    route.textContent = 'Route: ' + custom.picks.map(function (ids, i) { return 'Day ' + (i + 1) + ' ' + CAT.destination(ids[0]).name; }).join(' · ');
    $('#package-duration').parentNode.insertBefore(route, $('#package-duration').nextSibling);
  }
  var comboId = params.get('combo') || '', comboPkg = wellnessDays && window.LuxyCombos && window.LuxyCombos.get(comboId);
  var back = custom ? 'customizable-packages' : comboPkg
    ? window.LuxyCombos.detailHref(comboPkg, params.get('tier'))
    : tour.wellnessProgram
    ? 'wellness-package?package=' + encodeURIComponent(tour.slug) + (params.get('tier') ? '&tier=' + encodeURIComponent(params.get('tier')) : '')
    : wellnessDays
    ? 'travel-wellness-combos?package=' + encodeURIComponent(tour.slug) + '&wellness=' + wellnessDays + (params.get('tier') ? '&tier=' + encodeURIComponent(params.get('tier')) : '')
    : 'tour-detail?package=' + encodeURIComponent(tour.slug) + (params.get('tier') ? '&tier=' + encodeURIComponent(params.get('tier')) : '');
  $('#back-package').href = comboPkg && !custom ? back : window.LuxyUrl.to(back);
  if (wellnessDays) $('#back-package').textContent = 'Back to Travel + Wellness Combos';
  if (tour.wellnessProgram) $('#back-package').textContent = 'Back to the wellness package';
  if (custom) $('#back-package').textContent = 'Back to the journey builder';
  $('#booking-content').hidden = false;
  document.title = 'Complete booking: ' + displayName + ' | LuxyBiz';

  var tier = (params.get('tier') || '').toLowerCase();
  var tierNames = CAT.tierNames || { silver: 'Silver Comfort', gold: 'Gold Premium', platinum: 'Platinum Signature' };
  var selectedTier = Object.prototype.hasOwnProperty.call(tierNames, tier) ? tier : '';
  if (selectedTier) {
    $('#package-name').textContent += ' · ' + tierNames[selectedTier];
    $('#price-package').textContent += ' · ' + tierNames[selectedTier];
  }
  var insurancePlans = {
    essential: 'Essential Travel Cover',
    comprehensive: 'Comprehensive Travel Cover'
  };
  var continueButton = $('#checkout-to-intake'), paymentButton = $('#payment-button');
  function formatQuotePrice(value, currency) {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(value);
  }
  function selectedInsurance() {
    /* INSURANCE HIDDEN (client request): no insurance UI on the page, so no plan is ever selected */
    var insuranceYes = $('#insurance-yes');
    if (!insuranceYes || !insuranceYes.checked) return null;
    var selected = $('input[name="insurancePlan"]:checked');
    return selected ? selected.value : null;
  }
  /* children are 0 to 12; anyone 13 or over is an adult. Returns '' when the age is allowed. */
  function ageError(input) {
    var age = input.value.trim() === '' ? NaN : +input.value, isChild = input.id.indexOf('child-') !== -1;
    if (Number.isInteger(age) && age >= +input.min && age <= +input.max) return '';
    if (!isChild) return 'Enter an adult age from 13 to 120.';
    return age > +input.max ? 'Children must be 12 or under. Please add this traveller as an adult.' : 'Enter a child age from 0 to 12.';
  }
  function renderGuestDetails(adults, childCount) {
    var container = $('#booking-guest-list'), values = {}, layout = adults + '-' + childCount;
    /* redraw only when the counts change, so typing and focus are not lost */
    if (container.dataset.layout === layout) return;
    container.dataset.layout = layout;
    $$('[data-guest-key]', container).forEach(function (input) { values[input.dataset.guestKey] = input.value; });
    container.innerHTML = '';
    var guests = [];
    for (var adult = 2; adult <= adults; adult++) guests.push({ key: 'adult-' + adult, label: 'Adult ' + adult, min: 13, max: 120 });
    for (var child = 1; child <= childCount; child++) guests.push({ key: 'child-' + child, label: 'Child ' + child, min: 0, max: 12 });
    $('#booking-guests-section').hidden = !guests.length;
    guests.forEach(function (guest) {
      var group = document.createElement('div'), heading = document.createElement('h5'), row = document.createElement('div'), ageMessage;
      group.className = 'guest-detail';
      heading.textContent = guest.label;
      row.className = 'guest-detail-row';
      [['name', 'Full name', 'text'], ['age', 'Age', 'number']].forEach(function (field) {
        var wrap = document.createElement('div'), label = document.createElement('label'), input = document.createElement('input');
        var id = 'booking-' + guest.key + '-' + field[0];
        wrap.className = 'fld';
        label.htmlFor = id;
        label.textContent = field[1];
        input.id = id;
        input.type = field[2];
        input.required = true;
        input.dataset.guestKey = guest.key + '-' + field[0];
        if (field[0] === 'age') {
          input.min = String(guest.min);
          input.max = String(guest.max);
          input.inputMode = 'numeric';
        } else input.autocomplete = 'name';
        input.value = values[input.dataset.guestKey] || '';
        var error = document.createElement('span');
        error.className = 'err';
        error.id = id + '-err';
        wrap.appendChild(label);
        wrap.appendChild(input);
        /* the age message sits under the whole row: the age column is too narrow for it */
        if (field[0] === 'age') {
          input.setAttribute('aria-describedby', error.id);
          ageMessage = error;
        } else wrap.appendChild(error);
        row.appendChild(wrap);
      });
      group.appendChild(heading);
      group.appendChild(row);
      group.appendChild(ageMessage);
      container.appendChild(group);
    });
  }
  /* the traveller type decides which boxes exist and what they allow */
  function fillSelect(select, from, to, selected, noun) {
    var html = '';
    for (var n = from; n <= to; n++) html += '<option value="' + n + '"' + (n === selected ? ' selected' : '') + '>' + n + ' ' + noun(n) + '</option>';
    select.innerHTML = html;
  }
  function updateGuestControls() {
    var type = TT.get(travellerType), maxTotal = type ? type.max : 6, count, childCount;
    var adultsBox = travelers.closest('.fld'), childrenBox = children ? children.closest('.fld') : null;
    var fixed = !!(type && type.fixed);
    if (fixed) {
      count = type.fixed; childCount = 0;
    } else {
      count = Math.max(1, Math.min(+travelers.value || 1, maxTotal));
      childCount = Math.max(0, Math.min(+(children ? children.value : 0) || 0, count, maxTotal - count));
    }
    fillSelect(travelers, fixed ? count : 1, fixed ? count : maxTotal, count, function (n) { return n === 1 ? 'adult' : 'adults'; });
    if (children) fillSelect(children, 0, fixed ? 0 : Math.min(count, maxTotal - count), childCount, function (n) { return n === 1 ? 'child' : 'children'; });
    adultsBox.hidden = fixed;
    if (childrenBox) childrenBox.hidden = fixed;
    $('#booking-type-note').innerHTML = TT.noteHTML(travellerType);
    var mode = count < 2 ? 'single' : ($('input[name="accommodationMode"]:checked') || {}).value || 'shared';
    var accommodationField = $('#booking-accommodation-field');
    if (accommodationField) accommodationField.hidden = count < 2;
    var rooms = mode === 'private' ? count : Math.ceil(count / 2);
    renderGuestDetails(count, childCount);
    $('#price-count').textContent = (type ? type.label + ' · ' : '') + count + (count === 1 ? ' adult' : ' adults') +
      (childCount ? ', ' + childCount + (childCount === 1 ? ' child' : ' children') : '');
    syncEndDate();
    return { adults: count, children: childCount, accommodationMode: mode, rooms: rooms, travellerType: travellerType };
  }
  function syncEndDate() {
    endDate.value = date.value ? addDays(date.value, totalNights) : '';
    $('#package-duration').textContent = duration + (date.value ? ' · ' + new Date(date.value + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '');
  }
  function clearQuote(message) {
    quoteSequence += 1;
    currentQuote = null;
    $('#price-subtotal').textContent = '—';
    renderBreakdown(null);
    $('#price-travel-line').hidden = $('#price-wellness-line').hidden = true;
    $('#gst-label').textContent = 'GST';
    $('#gst-total').textContent = '—';
    $('#price-total').textContent = '—';
    $('#price-original-total').textContent = '';
    $('#price-original-total').hidden = true;
    $('#promo-discount-line').hidden = true;
    $('#promo-discount-total').textContent = '';
    if (appliedPromoCode) promoStatus.textContent = 'Choose an available travel date to check ' + appliedPromoCode + '.';
    $('#insurance-price-line').hidden = true;
    $('#booking-quote-status').textContent = message;
    continueButton.disabled = true;
    paymentButton.disabled = true;
  }
  function displayQuote(quote, guests) {
    if (!quote || typeof quote.available !== 'boolean') throw new Error('The booking quote response is incomplete.');
    if (!quote.available) {
      clearQuote(quote.unavailableReason || 'These dates are unavailable for online booking.');
      return;
    }
    var pricing = quote.pricing;
    if (typeof quote.quoteId !== 'string' || !quote.quoteId ||
        !pricing || !Number.isFinite(pricing.packageSubtotal) || pricing.packageSubtotal < 0 ||
        !Number.isFinite(pricing.gstPercent) || pricing.gstPercent < 0 ||
        !Number.isFinite(pricing.gstAmount) || pricing.gstAmount < 0 ||
        !Number.isFinite(pricing.total) || pricing.total < 0 ||
        !/^[A-Z]{3}$/.test(pricing.currency || '') || pricing.currency !== CU.currentCurrency()) {
      throw new Error('The backend returned an incomplete or mismatched booking price.');
    }
    var promo = quote.promo || null;
    if ((appliedPromoCode && (!promo || promo.code !== appliedPromoCode)) ||
        (promo && (typeof promo.valid !== 'boolean' || promo.code !== appliedPromoCode))) {
      throw new Error('The backend did not validate the requested promo code.');
    }
    if (promo && promo.valid &&
        (!Number.isFinite(pricing.originalTotal) || pricing.originalTotal <= pricing.total ||
         !Number.isFinite(pricing.discountAmount) || pricing.discountAmount <= 0 ||
         pricing.promoCode !== promo.code)) {
      throw new Error('The backend returned an incomplete promo discount.');
    }
    currentQuote = quote;
    $('#price-subtotal').textContent = formatQuotePrice(pricing.packageSubtotal, pricing.currency);
    renderBreakdown(quote);
    /* combo: show the travel and wellness parts that make up the subtotal */
    var split = wellnessDays && Number.isFinite(pricing.travelSubtotal) && Number.isFinite(pricing.wellnessSubtotal);
    $('#price-travel-line').hidden = $('#price-wellness-line').hidden = !split;
    if (split) {
      $('#price-travel-label').textContent = tour.name + ' (' + (tour.nights + 1) + ' days)';
      $('#price-travel').textContent = formatQuotePrice(pricing.travelSubtotal, pricing.currency);
      $('#price-wellness-label').textContent = wellnessDays + '-day Ayurveda program';
      $('#price-wellness').textContent = formatQuotePrice(pricing.wellnessSubtotal, pricing.currency);
    }
    $('#gst-label').textContent = 'GST (' + pricing.gstPercent + '%)';
    $('#gst-total').textContent = formatQuotePrice(pricing.gstAmount, pricing.currency);
    $('#price-total').textContent = formatQuotePrice(pricing.total, pricing.currency);
    var promoApplied = !!(promo && promo.valid);
    $('#promo-discount-line').hidden = !promoApplied;
    $('#price-original-total').hidden = !promoApplied;
    if (promoApplied) {
      $('#promo-discount-label').textContent = 'Promo discount (' + promo.code + ')';
      $('#promo-discount-total').textContent = '−' + formatQuotePrice(pricing.discountAmount, pricing.currency);
      $('#price-original-total').textContent = formatQuotePrice(pricing.originalTotal, pricing.currency);
      promoStatus.textContent = promo.code + ' applied: ' + formatQuotePrice(pricing.discountAmount, pricing.currency) + ' off.'; setPromoTone('ok');
    } else if (promo && !promo.valid) {
      promoStatus.textContent = promo.message || ('Promo code ' + promo.code + ' is not valid.'); setPromoTone('bad');
    } else {
      promoStatus.textContent = ''; setPromoTone('');
    }
    $('#total-label').textContent = guests.insuranceMode ? 'Total including GST and insurance' : 'Total including GST';
    $('#insurance-price-line').hidden = !guests.insuranceMode;
    if (guests.insuranceMode) {
      if (!Number.isFinite(pricing.insuranceAmount) || pricing.insuranceAmount < 0) throw new Error('The backend did not return the selected insurance price.');
      $('#insurance-line-label').textContent = insurancePlans[guests.insuranceMode] || 'Travel insurance';
      $('#insurance-total').textContent = formatQuotePrice(pricing.insuranceAmount, pricing.currency);
    }
    $('#booking-quote-status').textContent = quote.demoMode
      ? 'Date-based pricing is preliminary and availability must be confirmed by our team.'
      : 'Availability and date-based pricing confirmed by the backend.';
    if (quote.demoMode) $('#booking-availability-status').textContent = 'Availability is preliminary; this request does not reserve a departure.';
    continueButton.disabled = false;
    paymentButton.disabled = !API.isAvailable('submitBookingRequest');
  }
  /* ages typed for each child so far ('' until entered); they decide the child price */
  function childAges(count) {
    var ages = [];
    for (var i = 1; i <= count; i++) { var el = document.getElementById('booking-child-' + i + '-age'); ages.push(el && el.value !== '' ? +el.value : ''); }
    return ages;
  }
  function renderBreakdown(quote) {
    var box = $('#price-breakdown'), lines = quote && quote.breakdown;
    if (!lines || !lines.length) { box.hidden = true; box.innerHTML = ''; return; }
    box.innerHTML = lines.map(function (l) {
      return '<li><span>' + l.label + '</span><b>' + (l.amount === 0 ? 'Complimentary' : formatQuotePrice(l.amount, quote.pricing.currency)) + '</b></li>';
    }).join('');
    box.hidden = false;
  }
  function updateTotal() {
    var guests = updateGuestControls();
    var insuranceMode = selectedInsurance();
    guests.insuranceMode = insuranceMode;
    var status = $('#booking-availability-status');
    var typeProblem = TT.check(travellerType, guests.adults, guests.children);
    if (typeProblem) {
      clearQuote(typeProblem + ' Your quote appears once this is set.');
      return;
    }
    if (!date.value) {
      clearQuote('Select travel dates to check availability, date-based pricing and GST.');
      status.textContent = 'Online booking requires at least ' + cutoffDays + ' days’ notice.';
      return;
    }
    if (date.value < date.min) {
      clearQuote('This departure date is within the online booking cutoff.');
      status.textContent = 'Choose a departure at least ' + cutoffDays + ' days from today.';
      return;
    }
    if (unavailableDates.indexOf(date.value) !== -1) {
      clearQuote('This departure date is unavailable.');
      status.textContent = 'Choose another departure date.';
      return;
    }
    if (!API || !API.isAvailable('getBookingRules')) {
      clearQuote('Package-specific booking rules are not configured in the backend.');
      status.textContent = 'The default online booking cutoff is ' + cutoffDays + ' days; package-specific rules and availability require backend confirmation.';
      return;
    }
    if (!API.isAvailable('quoteBooking')) {
      clearQuote('The backend date-based pricing and availability service is not configured.');
      status.textContent = 'Package-specific booking rules are loaded, but availability and pricing still require a backend quote.';
      return;
    }
    var requestId = ++quoteSequence;
    currentQuote = null;
    continueButton.disabled = true;
    paymentButton.disabled = true;
    $('#booking-quote-status').textContent = 'Checking date-based pricing, GST and availability…';
    status.textContent = 'Checking departure availability…';
    var request = {
      packageId: tour.slug,
      tier: selectedTier || 'silver',
      wellnessDays: wellnessDays,
      custom: custom,
      startDate: date.value,
      endDate: endDate.value,
      currency: CU.currentCurrency(),
      promoCode: appliedPromoCode,
      travellers: {
        adults: guests.adults,
        children: guests.children,
        childAges: childAges(guests.children),
        accommodationMode: guests.accommodationMode,
        travellerType: travellerType
      },
      insurancePlan: insuranceMode
    };
    API.quoteBooking(request).then(function (quote) {
      if (requestId !== quoteSequence) return;
      displayQuote(quote, guests);
      status.textContent = !quote.available
        ? 'This date is unavailable.'
        : (quote.demoMode ? 'Availability is preliminary; this does not reserve a departure.' : 'This date is available for online booking.');
    }).catch(function (error) {
      if (requestId !== quoteSequence) return;
      clearQuote(error.code === 'API_NOT_CONFIGURED'
        ? 'The backend date-based pricing and availability service is not configured.'
        : 'We could not confirm availability or calculate the date-based GST. Please try again later.');
      status.textContent = 'Availability could not be confirmed. Online booking is unavailable until the backend service responds.';
      console.error('Could not obtain a booking quote:', error);
    });
  }
  function loadBookingRules() {
    if (!API || !API.isAvailable('getBookingRules')) {
      $('#booking-availability-status').textContent = 'The default online booking cutoff is 5 days. Package-specific availability requires backend rules.';
      return;
    }
    API.getBookingRules({ packageId: tour.slug }).then(function (rules) {
      if (!rules || !Number.isInteger(rules.cutoffDays) || rules.cutoffDays < 0 ||
          !Array.isArray(rules.unavailableDates) ||
          rules.unavailableDates.some(function (value) { return typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value); })) {
        throw new Error('The booking rules response is invalid.');
      }
      setCutoff(rules.cutoffDays);
      unavailableDates = rules.unavailableDates;
      $('#booking-availability-status').textContent = 'Online booking requires at least ' + cutoffDays + ' days’ notice.';
      updateTotal();
    }).catch(function (error) {
      clearQuote('Could not load package-specific booking rules. Online booking is unavailable until they can be confirmed.');
      $('#booking-availability-status').textContent = 'Could not load package-specific booking rules. Please try again later.';
      console.error('Could not load booking rules:', error);
    });
  }
  function applyPromo() {
    appliedPromoCode = promoInput.value.trim().toUpperCase();
    promoInput.value = appliedPromoCode;
    promoStatus.textContent = appliedPromoCode ? 'Checking ' + appliedPromoCode + '…' : 'Promo code cleared. Checking the regular price…'; setPromoTone('');
    updateTotal();
  }
  $('#apply-promo').addEventListener('click', applyPromo);
  promoInput.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') { event.preventDefault(); applyPromo(); }
  });
  promoInput.addEventListener('input', function () {
    if (appliedPromoCode && promoInput.value.trim().toUpperCase() !== appliedPromoCode) {
      promoStatus.textContent = 'Press Apply to update the quote.'; setPromoTone('');
    }
  });
  function updateInsurancePrices() {
    $$('[data-insurance-price]').forEach(function (el) {
      el.textContent = 'Price supplied in quote';
    });
  }
  updateInsurancePrices();
  var typePicker = TT.render($('#booking-type-picker'), {
    name: 'booking-type', value: travellerType, labelledby: 'booking-type-label',
    onChange: function (key) { travellerType = key; var t = TT.get(key); if (t && !t.fixed && (+travelers.value) + (+children.value || 0) < t.min) fillSelect(travelers, 1, 6, t.min, function (n) { return n === 1 ? 'adult' : 'adults'; }); $('#booking-type-err').textContent = ''; $('#booking-form-error').hidden = true; updateTotal(); }
  });
  var presetType = TT.get(travellerType);
  if (presetType && !presetType.fixed && (+travelers.value) + (+children.value || 0) < presetType.min) fillSelect(travelers, 1, 6, presetType.min, function (n) { return n === 1 ? 'adult' : 'adults'; });
  travelers.addEventListener('change', updateTotal);
  if (children) children.addEventListener('change', updateTotal);
  $$('input[name="accommodationMode"]').forEach(function (input) { input.addEventListener('change', updateTotal); });
  date.addEventListener('change', updateTotal);
  updateTotal();
  loadBookingRules();
  document.addEventListener('luxybiz:currency-changed', updateTotal);
  document.addEventListener('luxybiz:exchange-rate-updated', updateTotal);

  /* carry the builder's choices into checkout: adults, children, insurance and the details already entered */
  if (custom && draft) {
    var c = draft.contact || {};
    if (c.name) name.value = c.name;
    if (c.email) email.value = c.email;
    if (c.phone) phone.value = c.phone;
    if (c.health) $('#booking-health-intake').value = c.health;
    var noteParts = [c.notes, c.month && c.month !== 'I am flexible' ? 'Preferred month: ' + c.month : ''].filter(Boolean);
    if (noteParts.length) $('#booking-notes').value = noteParts.join('\n');
    if ($('#insurance-yes') && draft.insurance === 'yes' && (draft.insurancePlan === 'essential' || draft.insurancePlan === 'comprehensive')) {
      $('#insurance-yes').checked = true;
      updateInsuranceChoice();
      $('#insurance-' + draft.insurancePlan).checked = true;
    }
    updateTotal();
  }
  var user = S.current();
  if (user) {
    if (!name.value) name.value = user.name;
    if (!email.value) email.value = user.email;
    if (!phone.value) phone.value = user.phone;
  }
  $('#booking-guest-list').addEventListener('change', function (e) {
    if (!/-age$/.test(e.target.id)) return;
    var message = ageError(e.target);
    $('#' + e.target.id + '-err').textContent = message;
    if (message) e.target.setAttribute('aria-invalid', 'true'); else e.target.removeAttribute('aria-invalid');
    updateTotal();
  });
  $('#booking-form').addEventListener('input', function (e) {
    if (e.target.hasAttribute('aria-invalid')) e.target.removeAttribute('aria-invalid');
    var error = document.getElementById(e.target.id + '-err');
    if (error) error.textContent = '';
    $('#booking-form-error').hidden = true;
  });
  documents.addEventListener('change', function () {
    var list = $('#booking-documents-list');
    documents.removeAttribute('aria-invalid');
    $('#booking-documents-err').textContent = '';
    $('#booking-form-error').hidden = true;
    list.innerHTML = '';
    Array.prototype.forEach.call(documents.files, function (file) {
      var item = document.createElement('li');
      item.textContent = file.name;
      list.appendChild(item);
    });
    list.hidden = !documents.files.length;
  });
  function updateDocumentSource() {
    var useExisting = $('#booking-use-existing').checked;
    var uploadNew = $('#booking-upload-new').checked;
    uploadFields.hidden = existingDocuments.length > 0 && !uploadNew;
    existingDocumentFields.hidden = !useExisting;
    $('#booking-document-choice-err').textContent = '';
    documentSource.removeAttribute('aria-invalid');
    $('#booking-documents-err').textContent = '';
    $('#booking-form-error').hidden = true;
    documents.removeAttribute('aria-invalid');
  }
  $$('input[name="documentSource"]').forEach(function (input) {
    input.addEventListener('change', updateDocumentSource);
  });
  $('#booking-existing-documents-list').addEventListener('change', function () {
    $('#booking-documents-err').textContent = '';
    $('#booking-use-existing').removeAttribute('aria-invalid');
    $('#booking-form-error').hidden = true;
  });
  date.addEventListener('change', syncEndDate);

  function showStep(step) {
    $$('[data-checkout-step]').forEach(function (panel) { panel.hidden = +panel.dataset.checkoutStep !== step; });
    $$('[data-step-indicator]').forEach(function (indicator) {
      var index = +indicator.dataset.stepIndicator;
      indicator.classList.toggle('on', index === step);
      indicator.classList.toggle('done', index < step);
      if (index === step) indicator.setAttribute('aria-current', 'step');
      else indicator.removeAttribute('aria-current');
    });
    $('#booking-form-heading').textContent = ['Traveller details', 'Health & intake', 'Insurance' /* hidden step */, demoMode ? 'Submit booking request' : 'Confirm to payment'][step - 1];
  }
  function documentError(files) {
    for (var i = 0; i < files.length; i++) {
      var file = files[i], extension = (file.name.split('.').pop() || '').toLowerCase();
      if (!S.ALLOWED[extension]) return file.name + ': use PDF, JPG, PNG or DOCX.';
      if (file.size > S.MAX_BYTES) return file.name + ': the file must be 5 MB or smaller.';
      if (!file.size) return file.name + ': the file is empty.';
    }
    return '';
  }
  function validateTravellerDetails() {
    var invalid = [];
    function setError(input, id, message) {
      $('#' + id).textContent = message;
      if (message) { input.setAttribute('aria-invalid', 'true'); invalid.push(input); }
      else input.removeAttribute('aria-invalid');
    }
    setError(date, 'booking-date-err', !date.value || date.value < date.min || unavailableDates.indexOf(date.value) !== -1
      ? 'Choose an available departure outside the online booking cutoff.' : '');
    setError(name, 'booking-name-err', !name.value.trim() ? 'Enter the lead traveller’s full name.' : '');
    var leadAge = +$('#booking-lead-age').value;
    setError($('#booking-lead-age'), 'booking-lead-age-err', !Number.isInteger(leadAge) || leadAge < 18 || leadAge > 120 ? 'Enter an adult age of 18 or above.' : '');
    var guestNow = updateGuestControls(), typeProblem = TT.check(travellerType, guestNow.adults, guestNow.children);
    $('#booking-type-err').textContent = typeProblem;
    if (typeProblem) invalid.push(travellerType ? (children && !children.closest('.fld').hidden ? travelers : typePicker.first()) : typePicker.first());
    setError(email, 'booking-email-err', !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email.value.trim()) ? 'Enter a valid email address.' : '');
    setError(phone, 'booking-phone-err', !/^[+\d][\d\s\-()]{6,}$/.test(phone.value.trim()) ? 'Enter a valid phone number.' : '');
    $$('[data-guest-key]').forEach(function (input) {
      var message = /-age$/.test(input.id)
        ? ageError(input)
        : (!input.value.trim() ? 'Enter this traveller’s full name.' : '');
      setError(input, input.id + '-err', message);
    });
    /* documents are optional: only check the files that were actually chosen */
    if (!(existingDocuments.length && $('#booking-use-existing').checked)) {
      setError(documents, 'booking-documents-err', documentError(Array.prototype.slice.call(documents.files || [])));
    }
    if (invalid.length) { invalid[0].focus(); return false; }
    if (!currentQuote || !currentQuote.available) {
      $('#booking-form-error').textContent = 'A confirmed date-based quote is required before continuing.';
      $('#booking-form-error').hidden = false;
      $('#booking-quote-status').focus();
      return false;
    }
    return true;
  }
  function updateInsuranceChoice() {
    if (!$('#insurance-yes')) return; /* INSURANCE HIDDEN (client request) */
    var yes = $('#insurance-yes').checked;
    $('#insurance-plans').hidden = !yes;
    $('#insurance-error').textContent = '';
    if (yes && !$('input[name="insurancePlan"]:checked')) $('#insurance-essential').checked = true;
    if (!yes) $$('input[name="insurancePlan"]').forEach(function (input) { input.checked = false; });
    updateTotal();
  }
  $('#checkout-to-intake').addEventListener('click', function () {
    if (validateTravellerDetails()) showStep(2);
  });
  /* INSURANCE HIDDEN (client request): step 2 now goes straight to the payment step (4). To restore insurance use showStep(3). */
  $('#checkout-to-insurance').addEventListener('click', function () {
    if (!currentQuote || !currentQuote.available) {
      $('#booking-form-error').textContent = 'A confirmed date-based quote is required before continuing.';
      $('#booking-form-error').hidden = false;
      return;
    }
    showStep(4);
  });
  var toPaymentButton = $('#checkout-to-payment'); /* only exists while the insurance step is un-commented */
  if (toPaymentButton) toPaymentButton.addEventListener('click', function () {
    if (!currentQuote || !currentQuote.available) {
      $('#booking-form-error').textContent = 'A confirmed date-based quote is required before continuing.';
      $('#booking-form-error').hidden = false;
      return;
    }
    if ($('#insurance-yes') && $('#insurance-yes').checked && !$('input[name="insurancePlan"]:checked')) {
      $('#insurance-error').textContent = 'Choose one insurance plan or select No.';
      return;
    }
    showStep(4);
  });
  $$('[data-checkout-back]').forEach(function (button) {
    button.addEventListener('click', function () { showStep(+button.dataset.checkoutBack); });
  });
  $$('input[name="insurance"]').forEach(function (input) { input.addEventListener('change', updateInsuranceChoice); });
  $$('input[name="insurancePlan"]').forEach(function (input) { input.addEventListener('change', updateTotal); });
  paymentButton.addEventListener('click', function () {
    /* Errors used to be written only into the step 1 box, so on this last step "nothing happened". Show them right here. */
    var payError = $('#booking-pay-error');
    function showPayError(text) {
      [payError, $('#booking-form-error')].forEach(function (box) { if (box) { box.textContent = text; box.hidden = false; } });
      if (payError) { try { payError.focus(); } catch (e) {} }
    }
    payError.hidden = true; $('#booking-form-error').hidden = true;
    if (!currentQuote || !API || !API.isAvailable('submitBookingRequest')) {
      showPayError('The price is not ready. Please go back to step 1, check the travel date and travellers, then try again.');
      return;
    }
    paymentButton.disabled = true;
    paymentButton.textContent = 'Please wait…';
    var guests = updateGuestControls();
    var otherTravellers = [];
    for (var adult = 2; adult <= guests.adults; adult++) {
      otherTravellers.push({
        type: 'adult',
        name: $('#booking-adult-' + adult + '-name').value.trim(),
        age: +$('#booking-adult-' + adult + '-age').value
      });
    }
    for (var child = 1; child <= guests.children; child++) {
      otherTravellers.push({
        type: 'child',
        name: $('#booking-child-' + child + '-name').value.trim(),
        age: +$('#booking-child-' + child + '-age').value
      });
    }
    var existingIds = $$('input[name="existingDocuments"]:checked').map(function (input) { return input.value; });
    var files = Array.prototype.slice.call(documents.files || []);
    API.submitBookingRequest({
      quoteId: currentQuote.quoteId,
      packageId: tour.slug,
      tier: selectedTier || 'silver',
      wellnessDays: wellnessDays,
      custom: custom,
      startDate: date.value,
      endDate: endDate.value,
      currency: currentQuote.pricing.currency,
      promoCode: currentQuote.promo && currentQuote.promo.valid ? currentQuote.promo.code : '',
      contact: { name: name.value.trim(), email: email.value.trim(), phone: phone.value.trim() },
      travellers: {
        adults: guests.adults,
        children: guests.children,
        childAges: childAges(guests.children),
        accommodationMode: guests.accommodationMode,
        travellerType: travellerType,
        details: [{ type: 'adult', lead: true, name: name.value.trim(), age: +$('#booking-lead-age').value }].concat(otherTravellers)
      },
      insurancePlan: selectedInsurance(),
      healthIssues: $$('input[name="healthIssues"]:checked').map(function (input) { return input.value; }),
      healthIntake: $('#booking-health-intake').value.trim(),
      notes: $('#booking-notes').value.trim(),
      existingDocumentIds: existingIds,
      uploadedDocuments: files
    }).then(function (response) {
      if (!response || response.accepted !== true) throw new Error('The backend did not accept the booking request.');
      var confirmation = $('#booking-confirmation-message');
      if (response.demoMode) {
        confirmation.textContent = 'Booking request ' + response.bookingId + ' was saved in this browser only. Availability was not verified and no payment was taken. ';
        var link = document.createElement('a');
        link.href = window.LuxyUrl.to('booking-details?ref=') + encodeURIComponent(response.bookingId);
        link.textContent = 'View booking request';
        confirmation.appendChild(link);
      } else if (response.paymentUrl) {
        confirmation.textContent = 'Booking ' + response.bookingId + ' saved. Taking you to the secure payment page…';
        $('#booking-confirmation').hidden = false;
        form.hidden = true;
        window.location.href = response.paymentUrl;
        return;
      } else {
        confirmation.textContent = 'Your booking ' + response.bookingId + ' is received. Final confirmation is subject to availability verification by our team. ' +
          (response.paymentMessage || 'We will email you the next steps.') + ' ';
        var viewLink = document.createElement('a');
        viewLink.href = window.LuxyUrl.to('booking-details?ref=') + encodeURIComponent(response.bookingId);
        viewLink.textContent = 'View booking';
        confirmation.appendChild(viewLink);
      }
      $('#booking-confirmation').hidden = false;
      form.hidden = true;
    }).catch(function (error) {
      paymentButton.disabled = false;
      paymentButton.textContent = 'Confirm to payment';
      var firstField = error && error.errors ? Object.keys(error.errors)[0] : null;
      var text = error.code === 'DEMO_SIGN_IN_REQUIRED'
        ? 'Sign in to save your booking request.'
        : (error.code && /^(quote_|price_|unavail|rejected)/i.test(error.code) ? error.message
          : (firstField && error.errors[firstField] && error.errors[firstField][0]) || 'We could not submit your booking request. Please try again later.');
      if (/^quote_(expired|invalid)/i.test(error.code || '') || /^price_/i.test(error.code || '')) text += ' Go back to step 1 and change the date or travellers once to refresh the price.';
      showPayError(text);
      console.error('Could not submit booking request:', error);
    });
  });
  form.addEventListener('submit', function (event) { event.preventDefault(); });
})();