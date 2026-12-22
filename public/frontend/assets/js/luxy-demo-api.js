(function (w) {
  'use strict';
  if (w.LuxyBackendApi || w.LUXY_ENABLE_DEMO_API === false) return;

  var S = w.LuxyStore, CAT = w.LuxyCatalog;
  var SERVICE_CUTOFF_DAYS = 5, GST_PERCENT = 5;
  var quotes = {}, cancellationQuotes = {};

  function ready(callback) {
    if (!S) return Promise.reject(new Error('The local booking store is not available.'));
    return Promise.resolve(S.ready).then(callback);
  }
  function newId(prefix) {
    return prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9);
  }
  function round(value, currency) {
    var digits = currency === 'JPY' ? 0 : 2;
    var factor = Math.pow(10, digits);
    return Math.round(value * factor) / factor;
  }
  function convertUSD(value, currency) {
    var CU = w.LuxyCurrency;
    var converted = CU && CU.convertUSD(value, currency);
    if (!Number.isFinite(converted)) throw new Error('The exchange rate for ' + currency + ' is unavailable.');
    return round(converted, currency);
  }
  function seasonFor(date) {
    var month = new Date(date + 'T00:00:00').getMonth();
    if ([10, 11, 0, 1].indexOf(month) !== -1) return { name: 'Peak season', multiplier: 1.1 };
    if ([5, 6, 7].indexOf(month) !== -1) return { name: 'Monsoon season', multiplier: 0.9 };
    return { name: 'Shoulder season', multiplier: 1 };
  }
  function validateDate(date) {
    if (typeof date !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(date)) return false;
    var parsed = new Date(date + 'T00:00:00');
    return parsed.toString() !== 'Invalid Date' &&
      parsed.getFullYear() === Number(date.slice(0, 4)) &&
      parsed.getMonth() + 1 === Number(date.slice(5, 7)) &&
      parsed.getDate() === Number(date.slice(8, 10));
  }
  /* the customizable package's route: 1-6 days, exactly one known destination per day, no repeats */
  function validCustom(c) {
    var days = Number(c.days);
    if (!Number.isInteger(days) || days < 1 || days > (CAT.MAX_CUSTOM_DAYS || 6) || !Array.isArray(c.picks) || c.picks.length < days) {
      throw new Error('The custom route is incomplete.');
    }
    var picks = c.picks.slice(0, days), seen = {};
    picks.forEach(function (ids) {
      if (!Array.isArray(ids) || ids.length !== 1 || !CAT.destination(ids[0]) || seen[ids[0]]) throw new Error('Choose one destination for each day of the custom route.');
      seen[ids[0]] = true;
    });
    return { days: days, picks: picks, details: c.details || {} };
  }
  function quote(request) {
    return ready(function () {
      var custom = request.custom ? validCustom(request.custom) : null;
      var tour = custom ? { slug: 'custom-journey', name: 'Custom Kerala journey', nights: custom.days - 1 } : CAT.get(request.packageId);
      if (!tour) throw new Error('The selected package does not exist.');
      if (!validateDate(request.startDate)) throw new Error('Choose a valid travel date.');
      var minDate = S.addDays(S.iso(new Date()), SERVICE_CUTOFF_DAYS);
      if (request.startDate < minDate) {
        return { demoMode: true, quoteId: newId('DEMO-Q'), available: false, unavailableReason: 'Choose a departure at least 5 days from today.' };
      }
      var guests = request.travellers || {};
      var adults = Number(guests.adults), children = Number(guests.children || 0);
      if (!Number.isInteger(adults) || adults < 1 || adults > 6 ||
          !Number.isInteger(children) || children < 0 || children > adults) {
        throw new Error('The quote requires 1–6 adults and no more than one child per adult.');
      }
      var tier = ['silver', 'gold', 'platinum'].indexOf(request.tier) === -1 ? 'silver' : request.tier;
      var currencyApi = w.LuxyCurrency;
      var currency = String(request.currency || (currencyApi && currencyApi.currentCurrency()) || '').toUpperCase();
      if (!/^[A-Z]{3}$/.test(currency)) throw new Error('Choose a supported currency before requesting a quote.');
      var seasonal = seasonFor(request.startDate);
      var wellnessDays = Number(request.wellnessDays || 0);
      var combo = null;
      if (wellnessDays) {
        combo = CAT.comboEstimate(tour, tier, wellnessDays);
        if (!combo) throw new Error('The selected Ayurveda program length is not available.');
      }
      var base = custom ? { usd: CAT.customPerGuestUsd(tier, custom.picks, custom.details) }
        : combo ? { usd: combo.usd } : CAT.priceForTier(tour, tier);
      var ttype = guests.travellerType || (children ? 'family' : 'group');
      var ages = Array.isArray(guests.childAges) ? guests.childAges.slice(0, children) : [];
      while (ages.length < children) ages.push('');
      var units = CAT.travellerUnits(ttype, adults, ages);
      var unitUSD = base.usd * seasonal.multiplier;
      var subtotalUSD = unitUSD * units.effectiveUnits;
      var cnt = units.counts, breakdown = [];
      breakdown.push({ label: cnt.adults + (cnt.adults === 1 ? ' adult' : ' adults') + ' × full price', amount: null, usd: unitUSD * cnt.adults });
      if (cnt.full + cnt.unknown) breakdown.push({ label: (cnt.full + cnt.unknown) + (cnt.full + cnt.unknown === 1 ? ' child' : ' children') + (cnt.unknown ? ' (age not entered yet)' : '') + ' × full price', amount: null, usd: unitUSD * (cnt.full + cnt.unknown) });
      if (cnt.discount) breakdown.push({ label: cnt.discount + (cnt.discount === 1 ? ' child' : ' children') + ' aged 6–12 × 70% (30% off)', amount: null, usd: unitUSD * cnt.discount * units.unitDiscount });
      if (cnt.free) breakdown.push({ label: cnt.free + (cnt.free === 1 ? ' child' : ' children') + ' under 6 (hotel charges may apply)', amount: null, usd: 0 });
      if (units.groupPct) breakdown.push({ label: 'Group discount (' + units.groupPct + '%)', amount: null, usd: -unitUSD * units.units * units.groupPct / 100 });
      var gstUSD = subtotalUSD * GST_PERCENT / 100;
      var insurancePlan = request.insurancePlan || null;
      var insuranceUSD = 0;
      if (insurancePlan) {
        var insurancePerGuest = insurancePlan === 'essential' ? 20 : insurancePlan === 'comprehensive' ? 35 : null;
        if (insurancePerGuest === null) throw new Error('The selected insurance plan is invalid.');
        insuranceUSD = insurancePerGuest * (adults + children);
      }
      var pricing = {
        currency: currency,
        packageSubtotal: convertUSD(subtotalUSD, currency),
        travelSubtotal: combo ? convertUSD(combo.travelUsd * adults * seasonal.multiplier, currency) : undefined,
        wellnessSubtotal: combo ? convertUSD(combo.wellnessUsd * adults * seasonal.multiplier, currency) : undefined,
        gstPercent: GST_PERCENT,
        gstAmount: convertUSD(gstUSD, currency),
        insuranceAmount: convertUSD(insuranceUSD, currency)
      };
      pricing.total = round(pricing.packageSubtotal + pricing.gstAmount + pricing.insuranceAmount, currency);

      var promoCode = String(request.promoCode || '').trim().toUpperCase();
      var promo = null;
      if (promoCode) {
        if (promoCode === 'LUXY10') {
          pricing.originalTotal = pricing.total;
          pricing.discountPercent = 10;
          pricing.discountAmount = round(pricing.originalTotal * pricing.discountPercent / 100, currency);
          pricing.promoCode = promoCode;
          pricing.total = round(pricing.originalTotal - pricing.discountAmount, currency);
          promo = { code: promoCode, valid: true };
        } else {
          promo = { code: promoCode, valid: false, message: 'This promo code is not valid.' };
        }
      }

      var mode = guests.accommodationMode || 'shared';
      var rooms = mode === 'private' ? adults : Math.ceil(adults / 2);
      var result = {
        demoMode: true,
        quoteId: newId('DEMO-Q'),
        available: true,
        breakdown: breakdown.map(function (l) { return { label: l.label, amount: l.usd === 0 ? 0 : convertUSD(l.usd, currency) }; }),
        season: { name: seasonal.name },
        promo: promo,
        pricing: pricing,
        accommodation: {
          mode: mode,
          rooms: rooms,
          label: mode === 'private' ? 'Separate Private Rooms' : (adults === 1 ? 'Single traveller' : 'Shared Accommodation')
        }
      };
      quotes[result.quoteId] = {
        request: request,
        packageId: tour.slug,
        tier: tier,
        wellnessDays: wellnessDays,
        custom: custom,
        perGuestUsd: base.usd,
        priceUnits: units.effectiveUnits,
        startDate: request.startDate,
        pricing: pricing,
        promo: promo,
        season: seasonal.name,
        accommodation: result.accommodation
      };
      return result;
    });
  }
  function demoPricing(booking) {
    if (booking.raw.demoPricing) return booking.raw.demoPricing;
    var subtotal = booking.totalUSD;
    return {
      currency: 'USD',
      packageSubtotal: subtotal,
      gstPercent: GST_PERCENT,
      gstAmount: round(subtotal * GST_PERCENT / 100, 'USD'),
      total: round(subtotal * (1 + GST_PERCENT / 100), 'USD')
    };
  }
  function bookingByReference(reference) {
    var booking = S.booking(reference);
    if (!booking) throw new Error('The booking was not found in this browser.');
    return booking;
  }
  function bookingDetails(booking) {
    var raw = booking.raw, pricing = demoPricing(booking);
    var documents = S.docs().filter(function (doc) { return doc.bookingRef === booking.ref; });
    return {
      reference: booking.ref,
      package: { name: booking.tour.name, days: booking.tour.nights + 1, nights: booking.tour.nights },
      tierName: booking.tierName || 'Silver Comfort',
      dates: { start: booking.startISO, end: S.iso(booking.end) },
      bookingStatus: booking.label,
      travellers: {
        adults: booking.travelers,
        children: booking.children || 0,
        details: booking.travellerDetails || []
      },
      accommodation: {
        label: raw.accommodationMode === 'private' ? 'Separate Private Rooms'
          : (raw.accommodationMode === 'single' ? 'Single traveller' : 'Shared Accommodation'),
        rooms: booking.rooms
      },
      season: { name: raw.demoSeason || 'Standard season' },
      pricing: pricing,
      route: raw.custom ? raw.custom.picks.map(function (ids, i) {
        var d = CAT.destination(ids[0]), det = raw.custom.details && raw.custom.details[ids[0]];
        return { day: i + 1, destination: d ? d.name : ids[0], experiences: det && det.places || [] };
      }) : null,
      payment: { method: 'No payment was taken', status: booking.payLabel },
      documents: documents.map(function (doc) { return { name: doc.name, type: doc.type, size: doc.size }; })
    };
  }
  function cancellationRate(hours) {
    if (hours > 30 * 24) return 10;
    if (hours > 14 * 24) return 25;
    if (hours > 72) return 50;
    if (hours >= 48) return 75;
    return 100;
  }
  function applyBookingNotes() {
    if (!document.body) return;
    var fileHelp = document.getElementById('booking-documents-help');
    if (fileHelp) fileHelp.textContent = 'Selected files are not uploaded or saved. Do not choose real travel documents.';
    var healthHelp = document.getElementById('booking-health-intake-help');
    if (healthHelp) healthHelp.textContent = 'This information is not saved. Do not enter sensitive health information.';
    var paymentNote = document.querySelector('[data-checkout-step="4"] .payment-note');
    if (paymentNote) paymentNote.textContent = 'This request is saved only in this browser. No booking confirmation or payment is processed.';
  }

  w.LuxyBackendApi = {
    demoMode: true,
    getBookingRules: function () {
      return ready(function () { return { demoMode: true, cutoffDays: SERVICE_CUTOFF_DAYS, unavailableDates: [] }; });
    },
    quoteBooking: quote,
    submitBookingRequest: function (request) {
      return ready(function () {
        var quoted = quotes[request.quoteId];
        var quotedGuests = quoted && quoted.request.travellers || {};
        var requestedGuests = request.travellers || {};
        var quotedPromoCode = quoted && quoted.promo && quoted.promo.valid ? quoted.promo.code : '';
        var customOK = !quoted || JSON.stringify(quoted.custom || null) === JSON.stringify(request.custom ? validCustom(request.custom) : null);
        if (!quoted || !customOK || quoted.packageId !== request.packageId || quoted.startDate !== request.startDate ||
            quoted.tier !== request.tier || quoted.pricing.currency !== request.currency ||
            quotedPromoCode !== String(request.promoCode || '') ||
            Number(request.wellnessDays || 0) !== quoted.wellnessDays ||
            request.endDate !== S.iso(S.addDays(request.startDate, (quoted.custom ? quoted.custom.days - 1 : CAT.get(request.packageId).nights) + quoted.wellnessDays)) ||
            Number(quotedGuests.adults) !== Number(requestedGuests.adults) ||
            Number(quotedGuests.children || 0) !== Number(requestedGuests.children || 0) ||
            (quotedGuests.accommodationMode || 'shared') !== (requestedGuests.accommodationMode || 'shared') ||
            (quoted.request.insurancePlan || null) !== (request.insurancePlan || null)) {
          throw new Error('The booking does not match the confirmed quote. Recheck availability and pricing.');
        }
        if (!S.current()) {
          var authError = new Error('Sign in to save your booking.');
          authError.code = 'DEMO_SIGN_IN_REQUIRED';
          throw authError;
        }
        var details = request.travellers || {};
        var lead = details.details && details.details[0] || {};
        var created = S.createBooking(request.packageId, request.startDate, details.adults, {
          name: request.contact && request.contact.name || lead.name || '',
          email: request.contact && request.contact.email || '',
          phone: request.contact && request.contact.phone || '',
          notes: request.notes || ''
        }, request.tier, {
          children: details.children,
          travellerDetails: details.details || [],
          accommodationMode: details.accommodationMode,
          rooms: quoted.accommodation.rooms,
          currency: request.currency,
          pricing: quoted.pricing,
          season: quoted.season,
          insurancePlan: request.insurancePlan,
          wellnessDays: quoted.wellnessDays,
          custom: quoted.custom ? { days: quoted.custom.days, picks: quoted.custom.picks, details: quoted.custom.details, perGuestUsd: quoted.perGuestUsd } : null,
          existingDocumentIds: request.existingDocumentIds || []
        });
        if (!created) throw new Error('The booking could not be saved in this browser.');
        return { accepted: true, bookingId: created.ref, demoMode: true };
      });
    },
    getBookingDetails: function (request) {
      return ready(function () { return bookingDetails(bookingByReference(request.bookingReference)); });
    },
    getCancellationQuote: function (request) {
      return ready(function () {
        var booking = bookingByReference(request.bookingReference);
        var pricing = demoPricing(booking);
        var hours = (booking.start.getTime() - Date.now()) / 3600000;
        var percent = cancellationRate(hours);
        var quoteId = newId('DEMO-C');
        cancellationQuotes[quoteId] = booking.ref;
        return {
          demoMode: true,
          quoteId: quoteId,
          eligible: booking.canCancel,
          eligibilityReason: booking.canCancel ? ''
            : (booking.cancel && booking.cancel.status === 'pending_review'
              ? 'A cancellation request is already pending review.'
              : 'This booking is already cancelled or has ended.'),
          fee: { amount: round(pricing.total * percent / 100, pricing.currency), currency: pricing.currency, percent: percent },
          refund: { amount: round(pricing.total * (100 - percent) / 100, pricing.currency), currency: pricing.currency },
          paymentMethod: 'No payment method is connected',
          refundStatus: 'No refund is processed',
          processingTime: '7–10 business days after approval',
          affectedTravellers: (booking.travelers + (booking.children || 0)) + ' travellers',
          singleRoomAdjustment: booking.accommodationMode === 'private' ? 'Not calculated' : 'Not applicable',
          booking: { packageName: booking.tour.name, startDate: booking.startISO, endDate: S.iso(booking.end) },
          requestStatus: booking.cancel ? booking.cancel.status : null
        };
      });
    },
    requestCancellation: function (request) {
      return ready(function () {
        if (cancellationQuotes[request.quoteId] !== request.bookingReference) {
          throw new Error('The cancellation request does not match its quote.');
        }
        var result = S.requestCancellation(request.bookingReference, request.reason);
        if (!result.ok) throw new Error('This booking cannot be cancelled.');
        return { accepted: true, requestId: newId('DEMO-CXL'), status: 'pending_review', demoMode: true };
      });
    },
    getCountryCurrencyPreference: function () {
      return ready(function () {
        var user = S.current();
        if (!user) throw new Error('There is no signed-in account.');
        return { country: user.country, currency: user.currency };
      });
    },
    saveCountryCurrencyPreference: function (request) {
      return ready(function () {
        var result = S.updateCurrencyPreference(request.country, request.currency);
        if (!result.ok) throw new Error('The country and currency preference could not be saved.');
        return { saved: true, demoMode: true };
      });
    }
  };
  document.documentElement.setAttribute('data-booking-mode', 'demo');
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', applyBookingNotes, { once: true });
  else applyBookingNotes();
})(window);