/* =========================================================
   LuxyBackendApi (LIVE) + customer session. Replaces luxy-demo-api.js on booking, booking-details and cancel pages.
   - Prices, GST, cut-off and refunds always come from the server (/api/site/...). Nothing is calculated here.
   - Signed-in customer and their bookings are printed by the server into window.LUXY_ME / window.LUXY_MY_BOOKINGS
     (partials/footer-scripts.blade.php); this file makes LuxyStore (used by portal.js and auth.js) read them.
   Owner: Asha (bookings, payments, cancellations).
   ========================================================= */
(function (w) {
  'use strict';
  var BASE = (w.LUXY_API_BASE || '/api/site').replace(/\/$/, '');
  var EMAIL_KEY = 'luxy.live.email';
  var DAY = 864e5;

  function ssGet(k) { try { return w.sessionStorage.getItem(k) || ''; } catch (e) { return ''; } }
  function ssSet(k, v) { try { w.sessionStorage.setItem(k, v); } catch (e) { /* private mode */ } }

  function request(method, path, body, extra) {
    var opts = { method: method, headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' };
    if (extra) for (var k in extra) opts[k] = extra[k];
    if (body !== undefined) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    return w.fetch(BASE + path, opts).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (res.ok) return data;
        if ((res.status === 422 || res.status === 409) && data && (data.accepted === false || data.ok === false)) return data;
        var err = new Error(data && data.message || ('The server answered HTTP ' + res.status));
        err.status = res.status; err.code = res.status === 404 ? 'NOT_FOUND' : res.status === 429 ? 'TOO_MANY_REQUESTS' : 'HTTP_' + res.status;
        err.errors = data && data.errors; err.data = data;
        throw err;
      });
    });
  }

  var ME = w.LUXY_ME || null;
  var MINE = Array.isArray(w.LUXY_MY_BOOKINGS) ? w.LUXY_MY_BOOKINGS : [];

  /* Booking details and cancellation need the reference AND the lead traveller's email. */
  function emailFor() {
    var e = (ME && ME.email) || ssGet(EMAIL_KEY);
    if (!e) e = (w.prompt('Enter the email address used for this booking') || '').trim();
    if (e) ssSet(EMAIL_KEY, e);
    if (!e) { var err = new Error('The booking email is needed.'); err.code = 'EMAIL_REQUIRED'; throw err; }
    return e;
  }
  function withEmail(req) { return { bookingReference: req.bookingReference, email: emailFor() }; }

  function notSold(msg) {
    return { available: false, quoteId: null, unavailableReason: msg || 'This package cannot be booked online yet.', cutoffDays: 5,
      pricing: { currency: 'INR', packageSubtotal: 0, gstPercent: 0, gstAmount: 0, total: 0 }, accommodation: { mode: 'shared', rooms: 0, label: '' } };
  }

  var api = {
    liveMode: true,

    getBookingRules: function (req) {
      return request('GET', '/packages/' + encodeURIComponent(req.packageId) + '/booking-rules').catch(function (e) {
        if (e.status === 404) return { cutoffDays: 5, unavailableDates: [] };
        throw e;
      });
    },

    quoteBooking: function (req) {
      if (req.custom || Number(req.wellnessDays || 0) > 0) return Promise.resolve(notSold('Custom and wellness-combo journeys are arranged by our team. Please contact us to book.'));
      var t = req.travellers || {};
      return request('POST', '/quote', {
        packageId: req.packageId, tier: req.tier || 'silver', startDate: req.startDate, endDate: req.endDate || null,
        currency: req.currency || 'INR', promoCode: req.promoCode || '',
        travellers: { adults: t.adults, children: t.children || 0, childAges: (t.childAges || []).filter(function (a) { return a !== '' && a !== null; }),
                      accommodationMode: t.accommodationMode || 'shared', travellerType: t.travellerType || null }
      }).catch(function (e) {
        if (e.status === 404 || e.status === 422) return notSold(e.status === 404 ? 'This package is not available online yet.' : (e.message || 'Please check the details.'));
        throw e;
      });
    },

    /* Saves the booking, then asks for the Razorpay payment page. The answer carries paymentUrl (go there) or paymentMessage (why not). */
    submitBookingRequest: function (req) {
      var contact = req.contact || {};
      return request('POST', '/bookings', {
        quoteId: req.quoteId, contact: contact,
        travellers: { details: ((req.travellers || {}).details || []).map(function (d) { return { type: d.type, name: d.name }; }) },
        notes: req.notes || '', healthIntake: req.healthIntake || '', healthIssues: (req.healthIssues || []).map(Number).filter(Boolean)
      }).then(function (r) {
        if (!r || !r.accepted) { var err = new Error(r && r.message || 'The booking was not accepted.'); err.code = (r && r.reason) || 'REJECTED'; throw err; }
        ssSet(EMAIL_KEY, contact.email || '');
        return request('POST', '/bookings/pay', { bookingReference: r.bookingId, email: contact.email }).then(function (p) {
          r.paymentUrl = p && p.url || ''; return r;
        }, function (e) {
          r.paymentUrl = ''; r.paymentMessage = (e.data && e.data.message) || 'Online payment is not available right now. Our team will send you a payment link.'; return r;
        });
      });
    },

    getBookingDetails: function (req) { return request('POST', '/bookings/details', withEmail(req)); },
    getCancellationQuote: function (req) { return request('POST', '/bookings/cancellation-quote', withEmail(req)); },
    requestCancellation: function (req) {
      var body = withEmail(req); body.quoteId = req.quoteId; body.reason = req.reason || '';
      return request('POST', '/bookings/cancel', body).then(function (r) {
        if (r && r.accepted === false) { var err = new Error(r.message || 'The cancellation was not accepted.'); err.code = r.reason || 'REJECTED'; throw err; }
        return r;
      });
    },

    getExchangeRates: function () { return request('GET', '/exchange-rates'); },
    saveCountryCurrencyPreference: function (req) {
      return request('POST', '/currency-preference', { country: req.country || null, currency: req.currency }).then(function (r) {
        if (!r || r.saved !== true) throw new Error('The preference was not saved.');
        return r;
      });
    }
  };
  w.LuxyBackendApi = api;

  /* ---------- the page text the demo provider used to change ---------- */
  document.documentElement.setAttribute('data-booking-mode', 'live');

  /* ---------- LuxyStore: real customer session and bookings (replaces the browser-only demo store for these parts) ---------- */
  var S = w.LuxyStore;
  if (S) {
    function d(iso) { var p = String(iso || '').split('-'); return p.length === 3 ? new Date(+p[0], +p[1] - 1, +p[2]) : S.midnight(); }
    var USD_INR = (w.LUXY_DB && w.LUXY_DB.usdInr) || 83;
    function catalogFor(slug) { var ps = (w.LUXY_DB && w.LUXY_DB.packages) || []; for (var i = 0; i < ps.length; i++) if (ps[i].slug === slug) return ps[i]; return null; }

    function view(m) {
      var cat = catalogFor(m.tourSlug) || {};
      var nights = (m.package && m.package.nights) || 0;
      var start = d(m.dates && m.dates.start), end = m.dates && m.dates.end ? d(m.dates.end) : new Date(+start + nights * DAY), today = S.midnight();
      var code = m.bookingStatusCode, cx = m.cancellation, cancel = null;
      if (cx) cancel = { status: cx.status === 'pending' ? 'pending_review' : (cx.status === 'rejected' ? 'declined' : 'approved'), requested: cx.requested || m.created };
      var cancelled = code === 'cancelled' || (cancel && cancel.status === 'approved');
      var past = +end < +today, label, tone;
      if (cancel && cancel.status === 'pending_review') { label = 'Cancellation pending review'; tone = 'warn'; }
      else if (cancelled) { label = 'Cancelled'; tone = 'bad'; }
      else if (code === 'rejected') { label = 'Not available'; tone = 'bad'; }
      else if (code === 'completed' || (past && code === 'confirmed')) { label = 'Completed'; tone = 'ok'; }
      else if (code === 'confirmed') { label = 'Confirmed'; tone = 'ok'; }
      else { label = m.bookingStatus || 'Pending confirmation'; tone = 'warn'; }
      var paid = m.payment && m.payment.status === 'paid';
      var total = (m.pricing && m.pricing.total) || 0;
      return {
        ref: m.reference, raw: m, slug: m.tourSlug, tier: '', tierName: m.tierName || '', start: start, end: end, startISO: m.dates && m.dates.start,
        tour: { name: m.package.name, nights: nights, days: [], usd: total / USD_INR, inr: total, image: cat.card || cat.hero || '' },
        travelers: (m.travellers && (m.travellers.adults + (m.travellers.children || 0))) || 1, children: (m.travellers && m.travellers.children) || 0,
        travellerDetails: (m.travellers && m.travellers.details) || [], accommodationMode: 'shared', rooms: (m.accommodation && m.accommodation.rooms) || 1,
        info: 'Your planner will confirm pick-up and travel details once your booking is confirmed.', contact: ME ? { name: ME.name, email: ME.email, phone: ME.phone } : null,
        created: m.created || new Date().toISOString(), currency: (m.pricing && m.pricing.currency) || 'INR', pricing: null,
        label: label, tone: tone, payLabel: paid ? 'Paid' : (m.payment && m.payment.status === 'partial' ? 'Part paid' : 'Payment pending'), payTone: paid ? 'ok' : 'warn',
        cancel: cancel, past: past, totalUSD: total / USD_INR, totalINR: total,
        bucket: cancelled ? 'cancelled' : (past ? 'past' : 'upcoming'),
        canCancel: !past && !cancelled && !cancel && ['rejected', 'completed', 'cancellation_requested', 'refund_processing'].indexOf(code) < 0
      };
    }
    function all() { return MINE.map(view).sort(function (a, b) { return +b.start - +a.start; }); }

    function savedPref() { try { return JSON.parse(w.localStorage.getItem('luxy.currencyPreference') || 'null') || {}; } catch (e) { return {}; } }
    S.current = function () { var pf = savedPref(); return ME ? { id: ME.id, name: ME.name, email: ME.email, phone: ME.phone || '', country: pf.country || 'IN', currency: pf.currency || 'INR', created: '' } : null; };
    S.updateCurrencyPreference = function () {};
    S.bookings = all;
    S.booking = function (ref) { return all().filter(function (b) { return b.ref === ref; })[0] || null; };
    S.nextJourney = function () { return all().filter(function (b) { return b.bucket === 'upcoming'; }).sort(function (a, b) { return +a.start - +b.start; })[0] || null; };
    S.login = function (email, pw) {
      return request('POST', '/auth/login', { email: email, password: pw }).then(function (r) { if (r.ok) ME = r.user; return { ok: !!r.ok, user: r.user }; }, function () { return { ok: false }; });
    };
    S.register = function (dd) {
      return request('POST', '/auth/register', { name: dd.name, email: dd.email, phone: dd.phone || '', password: dd.password }).then(function (r) { if (r.ok) ME = r.user; return { ok: !!r.ok, code: r.code, user: r.user }; }, function () { return { ok: false }; });
    };
    S.logout = function () { ME = null; MINE = []; try { return request('POST', '/auth/logout', {}, { keepalive: true }); } catch (e) { return Promise.resolve(); } };
    S.requestReset = function (email) { return request('POST', '/auth/forgot', { email: email }).then(function () { return { ok: true }; }, function () { return { ok: true }; }); };

    /* ----- account: details, password (server) ----- */
    S.updateProfile = function (dd) {
      return request('POST', '/account/profile', { name: dd.name, phone: dd.phone || '' }).then(function (r) {
        if (r && r.ok && r.user) ME = r.user;
        return { ok: !!(r && r.ok) };
      }, function (e) { var er = new Error(e.message || 'not saved'); er.errors = e.errors; throw er; });
    };
    S.changePassword = function (cur, next) {
      return request('POST', '/account/password', { current: cur, password: next }).then(function (r) { return { ok: !!(r && r.ok) }; }, function () { return { ok: false }; });
    };

    /* ----- documents: the customer's own bookings' documents (server) ----- */
    var DOCS = Array.isArray(w.LUXY_MY_DOCS) ? w.LUXY_MY_DOCS : [];
    function did(id) { return String(id).replace(/^d/, ''); }
    S.ALLOWED = { pdf: 'PDF', jpg: 'JPG', jpeg: 'JPG', png: 'PNG' };   // the server accepts only these
    S.docs = function () { return DOCS.slice().sort(function (a, b) { return b.uploaded < a.uploaded ? -1 : 1; }); };
    function upload(file, opts) {
      opts = opts || {};
      var ext = (file.name.split('.').pop() || '').toLowerCase();
      if (['pdf', 'jpg', 'jpeg', 'png'].indexOf(ext) < 0) return Promise.reject({ code: 'type' });
      if (file.size > S.MAX_BYTES) return Promise.reject({ code: 'size' });
      if (!file.size) return Promise.reject({ code: 'empty' });
      if (!opts.bookingRef) return Promise.reject({ code: 'perm', message: 'Choose one of your bookings to attach the document to.' });
      var fd = new FormData(); fd.append('file', file); fd.append('bookingReference', opts.bookingRef);
      return w.fetch(BASE + '/documents', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (opts.onProgress) opts.onProgress(1);
          if (!res.ok || !data.ok) { var m = data.message || (data.errors && data.errors.file && data.errors.file[0]) || 'The file could not be saved.'; var e = { code: 'perm', message: m }; throw e; }
          DOCS.push(data.document); return data.document;
        });
      });
    }
    S.addDoc = upload;
    S.replaceDoc = function (id, file, opts) {
      var old = DOCS.filter(function (x) { return x.id === id; })[0];
      if (!old || old.source !== 'You') return Promise.reject({ code: 'perm' });
      return upload(file, { bookingRef: old.bookingRef, onProgress: opts && opts.onProgress }).then(function (nd) { return S.deleteDoc(id).then(function () { return nd; }); });
    };
    S.deleteDoc = function (id) {
      return request('DELETE', '/documents/' + did(id)).then(function () { DOCS = DOCS.filter(function (x) { return x.id !== id; }); return { ok: true }; }, function () { return { ok: false }; });
    };
    S.docBlob = function (id) {
      return w.fetch(BASE + '/documents/' + did(id) + '/file?view=1', { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.blob() : null; }, function () { return null; });
    };
    S.peekReset = function () { return null; };   /* the link comes by email now */
    S.resetPassword = function (token, pw) {
      var q = new URLSearchParams(w.location.search);
      return request('POST', '/auth/reset', { email: q.get('email') || '', token: token || q.get('token') || '', password: pw }).then(function (r) { return { ok: !!r.ok }; }, function () { return { ok: false }; });
    };
  }

  function restoreCopy() {
    var f = document.getElementById('booking-documents-help'); if (f) f.textContent = 'PDF, JPG, PNG or DOCX, up to 5 MB each.';
    var h = document.getElementById('booking-health-intake-help'); if (h) h.textContent = 'Share anything our team should know (diet, mobility, allergies). It is used only to plan your trip.';
    var p = document.querySelector('[data-checkout-step="4"] .payment-note'); if (p) p.textContent = 'You will be taken to Razorpay\'s secure page to pay. Final confirmation is subject to availability verification by our team. Airfare is not included.';
    var ps = document.getElementById('promo-status'); if (ps && /LUXY10/.test(ps.textContent)) ps.textContent = '';
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', restoreCopy, { once: true }); else restoreCopy();
})(window);
