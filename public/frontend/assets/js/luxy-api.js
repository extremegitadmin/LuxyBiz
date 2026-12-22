(function (w) {
  'use strict';
  var SERVICE_TIMEOUT_MS = 15000;

  function unavailable(name) {
    var error = new Error('The backend service "' + name + '" is not configured.');
    error.code = 'API_NOT_CONFIGURED';
    return error;
  }

  function call(name, payload) {
    var provider = w.LuxyBackendApi;
    if (!provider || typeof provider[name] !== 'function') {
      return Promise.reject(unavailable(name));
    }
    var timer;
    var request = Promise.resolve().then(function () {
      return provider[name](payload);
    });
    var timeout = new Promise(function (resolve, reject) {
      timer = w.setTimeout(function () {
        var error = new Error('The backend service "' + name + '" did not respond within ' + (SERVICE_TIMEOUT_MS / 1000) + ' seconds.');
        error.code = 'API_TIMEOUT';
        reject(error);
      }, SERVICE_TIMEOUT_MS);
    });
    return Promise.race([request, timeout]).then(function (result) {
      w.clearTimeout(timer);
      return result;
    }, function (error) {
      w.clearTimeout(timer);
      throw error;
    });
  }

  /**
   * Frontend adapter contract. The backend team supplies window.LuxyBackendApi
   * before this script. These methods deliberately contain no assumed URLs.
   *
   * getBookingRules response: { cutoffDays, unavailableDates }
   *
   * quoteBooking request:
   * { packageId, tier, startDate, endDate, currency, promoCode?,
   *   travellers: { adults, children, accommodationMode }, insurancePlan }
   *
   * Response:
   * { quoteId, available, unavailableReason?, cutoffDays, season?,
   *   promo?: { code, valid, message? },
   *   pricing: { currency, packageSubtotal, gstPercent, gstAmount, total,
   *     insuranceAmount?, originalTotal?, discountAmount?, discountPercent?,
   *     promoCode? },
   *   accommodation: { mode, rooms, label } }
   *
   * Pricing and GST must be date-specific. Total includes selected insurance
   * when insurancePlan is present. Validate promo codes server-side. For an
   * accepted code, return the original total and discount fields. LUXY10 gives
   * 10% off the quoted total.
   *
   * submitBookingRequest includes the quoteId, accepted promoCode (if any),
   * selected dates/tier, traveller details, document IDs and uploadedDocuments
   * (File[]). The provider must revalidate the code and quote, securely transmit
   * files, and return { accepted, bookingId? } only after accepting the request.
   *
   * getBookingDetails response:
   * { reference, package: { name, days, nights }, tierName,
   *   dates: { start, end }, bookingStatus,
   *   travellers: { adults, children, details?: [{ type, name, age }] },
   *   accommodation: { label, rooms }, season: { name },
   *   pricing: { currency, packageSubtotal, gstPercent, gstAmount, total,
   *     originalTotal?, discountAmount?, discountPercent?, promoCode? },
   *   payment: { method, status }, documents?: [{ name, type, size }] }
   *
   * getCancellationQuote response:
   * { quoteId, eligible, fee: { amount, currency, percent }, refund: { amount, currency },
   *   paymentMethod, refundStatus, processingTime, affectedTravellers?,
   *   singleRoomAdjustment?, booking?: { packageName, startDate, endDate } }
   * requestCancellation returns { accepted, requestId?, status? }.
   * getCountryCurrencyPreference returns { country, currency }.
   * saveCountryCurrencyPreference resolves only after persistence succeeds.
   * detectCountryCurrency (optional) returns { country, currency? }: the visitor's ISO 3166-1 alpha-2 country,
   * resolved server-side from their IP. Used only when the visitor has not chosen a currency; the site
   * applies it only for INR, USD, GBP or EUR countries.
   */
  w.LuxyApi = {
    isAvailable: function (name) {
      var provider = w.LuxyBackendApi;
      return !!provider && typeof provider[name] === 'function';
    },
    getBookingRules: function (request) { return call('getBookingRules', request); },
    quoteBooking: function (request) { return call('quoteBooking', request); },
    submitBookingRequest: function (request) { return call('submitBookingRequest', request); },
    getBookingDetails: function (request) { return call('getBookingDetails', request); },
    getCancellationQuote: function (request) { return call('getCancellationQuote', request); },
    requestCancellation: function (request) { return call('requestCancellation', request); },
    getCountryCurrencyPreference: function (request) { return call('getCountryCurrencyPreference', request); },
    saveCountryCurrencyPreference: function (request) { return call('saveCountryCurrencyPreference', request); },
    detectCountryCurrency: function (request) { return call('detectCountryCurrency', request); },
    getExchangeRates: function (request) { return call('getExchangeRates', request); }
  };
})(window);