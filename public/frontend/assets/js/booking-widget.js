/* =========================================================
   Booking widget logic for the sticky "Book this journey" card.
   Same behaviour as the travel package page (js/tour-detail.js): travel date, "Who is travelling?"
   (Single / Couple / Family / Group, required), availability check through the backend adapter, and a Book button
   that only opens booking once a confirmed date and a traveller type are chosen.
   Used by wellness-package and combo-package. The markup uses the same ids as tour-detail:
   #b-date #b-err #b-type #b-type-label #b-type-err #availability-status #bookbtn #bmsg
   ========================================================= */
(function (w) {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };

  /* cfg: { packageId, nights, wellnessDays?, tierName?, getTier(): 'silver'|'gold'|'platinum', supportLabel, bookHref(state) }
     returns { recheck() }: call it when the tier changes so the quote uses the new tier. */
  function init(cfg) {
    var CU = w.LuxyCurrency, API = w.LuxyApi, TT = w.LuxyTravellerType;
    var bookbtn = $('#bookbtn'), date = $('#b-date'), berr = $('#b-err'), bmsg = $('#bmsg');
    var availability = $('#availability-status'), typeErr = $('#b-type-err'), quoteEl = $('#b-quote'), pending = false;
    var TYPE_ADULTS = { single: 1, couple: 2, family: 3, group: 3 };   /* adults used for the price shown here; exact counts are set on the next page */
    var travellerType = '', cutoffDays = 5, unavailableDates = [], rulesLoaded = false, rulesUnavailable = false, quoteSequence = 0, currentAvailability = null;

    function isoDate(v) { return v.getFullYear() + '-' + ('0' + (v.getMonth() + 1)).slice(-2) + '-' + ('0' + v.getDate()).slice(-2); }
    function addDays(iso, days) { var v = new Date(iso + 'T00:00:00'); v.setDate(v.getDate() + days); return isoDate(v); }
    function setDateCutoff(days) {
      if (!Number.isInteger(days) || days < 0) throw new Error('Booking rules returned an invalid cutoff.');
      cutoffDays = days;
      date.min = addDays(isoDate(new Date()), cutoffDays);
      if (date.value && date.value < date.min) date.value = '';
    }
    setDateCutoff(cutoffDays);

    /* The button is always clickable: when something is missing, a clear warning appears under the field instead. */
    bookbtn.disabled = false;
    function syncBookButton() { if (travellerType) typeErr.textContent = ''; }
    function money(amount, code) {
      try { return new Intl.NumberFormat(undefined, { style: 'currency', currency: code, maximumFractionDigits: code === 'INR' || code === 'JPY' ? 0 : 2 }).format(amount); }
      catch (e) { return code + ' ' + Math.round(amount).toLocaleString(); }
    }
    function hideQuote() { if (quoteEl) { quoteEl.hidden = true; quoteEl.textContent = ''; } }
    function showQuote(quote) {
      if (!quoteEl) return;
      var type = TT.get(travellerType), n = TYPE_ADULTS[travellerType] || 1;
      quoteEl.textContent = '';
      var head = document.createElement('span');
      head.textContent = (type && !type.fixed ? 'From ' : '') + money(quote.pricing.total, quote.pricing.currency);
      head.className = 'bq-total';
      var line = document.createElement('small');
      var gst = quote.pricing.gstPercent ? ' incl. ' + quote.pricing.gstPercent + '% GST' : '';
      line.textContent = (type ? type.label + ': ' + n + ' adult' + (n > 1 ? 's' : '') : '') + gst + (quote.season ? ' · ' + quote.season + ' season' : '') +
        (type && !type.fixed ? '. Final price follows the adults and children you add on the next page.' : '.');
      quoteEl.appendChild(head); quoteEl.appendChild(line); quoteEl.hidden = false;
    }
    TT.render($('#b-type'), { name: 'b-type', labelledby: 'b-type-label', onChange: function (key) {
      travellerType = key; typeErr.textContent = '';
      if (date.value && rulesLoaded) checkDateAvailability();
    } });

    function showBookingSupport() {
      bmsg.textContent = 'To request this package while online booking is unavailable, ';
      var link = document.createElement('a');
      var body = 'Package: ' + cfg.supportLabel + (cfg.tierName ? '\nTier: ' + cfg.tierName() : '') + '\nTravel date: ' + (date.value || 'Not selected');
      link.href = 'mailto:support@luxybiz.com?subject=' + encodeURIComponent('Booking request: ' + cfg.supportLabel) + '&body=' + encodeURIComponent(body);
      link.textContent = 'contact LuxyBiz support';
      bmsg.appendChild(link);
      bmsg.hidden = false;
    }
    function clearAvailability(message, showSupport) {
      quoteSequence += 1; currentAvailability = null; pending = false; hideQuote(); typeErr.textContent = '';
      availability.textContent = message;
      if (showSupport) showBookingSupport();
    }
    function checkDateAvailability() {
      var requestId = ++quoteSequence;
      currentAvailability = null; pending = false; hideQuote(); typeErr.textContent = ''; bmsg.hidden = true; berr.textContent = '';
      date.removeAttribute('aria-invalid');
      if (rulesUnavailable) { availability.textContent = 'Package-specific booking rules are unavailable. Online booking cannot be confirmed.'; showBookingSupport(); return; }
      if (!rulesLoaded) { availability.textContent = 'Package-specific booking rules are still loading.'; return; }
      if (!date.value) { availability.textContent = 'Online booking requires at least ' + cutoffDays + ' days’ notice. Select a date to check availability.'; return; }
      if (date.value < date.min || unavailableDates.indexOf(date.value) !== -1) {
        availability.textContent = date.value < date.min ? 'Choose a departure at least ' + cutoffDays + ' days from today.' : 'This departure date is unavailable. Choose another date.';
        return;
      }
      if (!API || !API.isAvailable('quoteBooking')) { availability.textContent = 'Date availability and seasonal pricing require a configured backend quote.'; showBookingSupport(); return; }
      availability.textContent = 'Checking date availability and price…'; pending = true;
      API.quoteBooking({
        packageId: cfg.packageId,
        tier: cfg.getTier(),
        wellnessDays: cfg.wellnessDays || 0,
        startDate: date.value,
        endDate: addDays(date.value, cfg.nights),
        currency: CU.currentCurrency(),
        travellers: { adults: TYPE_ADULTS[travellerType] || 1, children: 0, accommodationMode: 'shared', travellerType: travellerType || null },
        insurancePlan: null
      }).then(function (quote) {
        if (requestId !== quoteSequence) return;
        pending = false;
        if (!quote || typeof quote.available !== 'boolean') throw new Error('The availability quote is incomplete.');
        if (!quote.available) {
          berr.textContent = quote.unavailableReason || 'This date is unavailable. Choose another date.';
          availability.textContent = quote.unavailableReason || 'This date is unavailable. Choose another date.'; return;
        }
        if (typeof quote.quoteId !== 'string' || !quote.quoteId || !quote.pricing ||
            !/^[A-Z]{3}$/.test(quote.pricing.currency || '') || quote.pricing.currency !== CU.currentCurrency() ||
            !Number.isFinite(quote.pricing.packageSubtotal) || quote.pricing.packageSubtotal < 0 ||
            !Number.isFinite(quote.pricing.gstPercent) || quote.pricing.gstPercent < 0 ||
            !Number.isFinite(quote.pricing.gstAmount) || quote.pricing.gstAmount < 0 ||
            !Number.isFinite(quote.pricing.total) || quote.pricing.total < 0) {
          throw new Error('The backend returned an incomplete availability quote.');
        }
        currentAvailability = { date: date.value, quoteId: quote.quoteId };
        syncBookButton();
        if (quoteEl) {
          if (travellerType) showQuote(quote);
          else { quoteEl.textContent = 'Choose who is travelling to see the total price for this date.'; quoteEl.hidden = false; }
        }
        availability.textContent = quote.demoMode
          ? 'Availability is preliminary; this does not reserve a departure.'
          : 'This date is available. Final pricing and availability will be re-confirmed at checkout.';
      }).catch(function (error) {
        if (requestId !== quoteSequence) return;
        pending = false;
        availability.textContent = 'Availability could not be confirmed. Online booking is unavailable until the backend responds.';
        showBookingSupport();
        console.error('Could not confirm package availability:', error);
      });
    }
    date.addEventListener('change', checkDateAvailability);

    if (!API || !API.isAvailable('getBookingRules')) {
      rulesUnavailable = true;
      clearAvailability('Package-specific booking rules are not configured in the backend.', true);
    } else {
      API.getBookingRules({ packageId: cfg.packageId }).then(function (rules) {
        if (!rules || !Number.isInteger(rules.cutoffDays) || rules.cutoffDays < 0 || !Array.isArray(rules.unavailableDates) ||
            rules.unavailableDates.some(function (v) { return typeof v !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(v); })) {
          throw new Error('The booking rules response is invalid.');
        }
        setDateCutoff(rules.cutoffDays);
        unavailableDates = rules.unavailableDates;
        rulesLoaded = true; rulesUnavailable = false;
        checkDateAvailability();
      }).catch(function (error) {
        rulesUnavailable = true;
        clearAvailability('Could not load package-specific booking rules. Online booking is unavailable.', true);
        console.error('Could not load package rules:', error);
      });
    }

    bookbtn.addEventListener('click', function () {
      berr.textContent = ''; typeErr.textContent = ''; date.removeAttribute('aria-invalid');
      if (!date.value) { berr.textContent = 'Please choose your travel date.'; date.setAttribute('aria-invalid', 'true'); date.focus(); return; }
      if (date.value < date.min) {
        berr.textContent = 'Choose a departure at least ' + cutoffDays + ' days from today.';
        date.setAttribute('aria-invalid', 'true'); date.focus(); return;
      }
      if (!travellerType) { typeErr.textContent = 'Please choose who is travelling.'; var first = $('#b-type input'); if (first) first.focus(); return; }
      if (pending) { berr.textContent = 'Still checking this date, please try again in a moment.'; return; }
      if (!currentAvailability || currentAvailability.date !== date.value) {
        berr.textContent = availability.textContent || 'This date is not available. Choose another date.';
        date.setAttribute('aria-invalid', 'true'); date.focus(); return;
      }
      location.href = cfg.bookHref({ date: date.value, traveller: travellerType, tier: cfg.getTier(), currency: document.documentElement.getAttribute('data-cur') || 'usd' });
    });

    /* the mobile booking bar hides where it would cover the widget, the enquiry CTA or the footer */
    var mbar = $('#mbar');
    if (mbar && 'IntersectionObserver' in w) {
      var seen = {};
      var io = new IntersectionObserver(function (es) { es.forEach(function (en) { seen[en.target.id] = en.isIntersecting; }); mbar.classList.toggle('off', !!(seen.book || seen.contact)); }, { threshold: .15 });
      ['book', 'contact'].forEach(function (id) { var el = document.getElementById(id); if (el) io.observe(el); });
    }
    return { recheck: function () { if (date.value && rulesLoaded) checkDateAvailability(); } };
  }
  w.LuxyBookingWidget = { init: init };
})(window);
