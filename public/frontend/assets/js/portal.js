/* =========================================================
   LuxyBiz customer portal: one script for every portal page.
   The page is chosen by <body data-page="...">.
   All data comes from LuxyStore (luxy-store.js). Nothing here touches storage directly.
   ========================================================= */
(function () {
  'use strict';
  var S = window.LuxyStore;
  var CU = window.LuxyCurrency;
  var API = window.LuxyApi;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var DAY = 864e5;
  var CHECK = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  var INFO = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg>';

  /* ---------- helpers ---------- */
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(d, o) { return d.toLocaleDateString('en-GB', o || { day: 'numeric', month: 'short', year: 'numeric' }); }
  function range(b) {
    var s = b.start, e = b.end;
    if (+s === +e) return fmt(s);
    var same = s.getMonth() === e.getMonth() && s.getFullYear() === e.getFullYear();
    return (same ? fmt(s, { day: 'numeric' }) : fmt(s, { day: 'numeric', month: 'short' })) + ' to ' + fmt(e);
  }
  function chip(tone, label) { return '<span class="st ' + tone + '">' + (tone === 'ok' ? CHECK : '') + esc(label) + '</span>'; }
  function price(n) { return CU.formatUSD(n); }
  function ago(iso) {
    var d = Math.round((S.midnight() - S.midnight(new Date(iso))) / DAY);
    if (d <= 0) return 'Today'; if (d === 1) return 'Yesterday'; if (d < 14) return d + ' days ago';
    return fmt(new Date(iso));
  }
  function size(n) { return n < 1024 * 1024 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB'; }
  function qs(k) { return new URLSearchParams(location.search).get(k); }
  function notice(type, html) {
    var box = $('#notice'); if (!box) return;
    box.innerHTML = html ? '<div class="banner ' + (type || '') + '" role="' + (type === 'err' ? 'alert' : 'status') + '">' + (type === 'err' ? INFO : CHECK) + '<div>' + html + '</div></div>' : '';
    if (html) box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
  function ask(o) {
    return new Promise(function (res) {
      if (!window.HTMLDialogElement) { res({ ok: confirm(o.title + '\n\n' + o.body), value: '' }); return; }
      var d = document.createElement('dialog'); d.className = 'dlg';
      d.setAttribute('aria-labelledby', 'dlg-h');
      d.innerHTML = '<form method="dialog"><h2 id="dlg-h">' + esc(o.title) + '</h2><p>' + esc(o.body) + '</p>' +
        (o.field ? '<label class="help" for="dlg-f">' + esc(o.field) + '</label><textarea id="dlg-f" maxlength="500"></textarea>' : '') +
        '<div class="row"><button class="btn" value="cancel" type="submit">' + esc(o.cancel || 'Cancel') + '</button><button class="btn ' + (o.danger ? 'danger' : 'solid') + '" value="ok" type="submit">' + esc(o.ok || 'OK') + '</button></div></form>';
      document.body.appendChild(d);
      d.addEventListener('close', function () { var t = d.querySelector('textarea'); res({ ok: d.returnValue === 'ok', value: t ? t.value : '' }); d.remove(); });
      d.showModal(); $('button[value=cancel]', d).focus();
    });
  }
  function download(id, name) {
    S.docBlob(id).then(function (b) {
      if (!b) { notice('err', 'That file could not be found on this device.'); return; }
      var a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = name; document.body.appendChild(a); a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 600);
    });
  }

  /* ---------- shell: sidebar and log out ---------- */
  var user = S.current();
  if (!user) { if (document.body.hasAttribute('data-gate')) return; location.replace('auth?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search) + '#login'); return; }
  function shell() {
    user = S.current();
    var first = user.name.split(' ')[0];
    $('#who-name').textContent = user.name; $('#who-mail').textContent = user.email; $('#av').textContent = first.charAt(0).toUpperCase();
    $$('[data-logout]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); S.logout(); location.href = 'auth#login'; }); });
  }
  shell();

  /* ---------- DASHBOARD (P12) ---------- */
  function dashboard() {
    $('#first').textContent = user.name.split(' ')[0];
    var j = S.nextJourney();
    var all = S.bookings(), docs = S.docs();
    $('#q-b').textContent = all.length + (all.length === 1 ? ' booking' : ' bookings');
    $('#q-d').textContent = docs.length + (docs.length === 1 ? ' document' : ' documents');
    if ($('#q-c')) { var open = S.customRequests().filter(function (r) { return r.status === 'quote_requested'; }).length; $('#q-c').textContent = open ? open + (open === 1 ? ' open request' : ' open requests') : 'Build your own route'; }

    if (j) {
      $('#jny').hidden = false; $('#jny-empty').hidden = true;
      $('#jny-img').src = j.tour.image; $('#jny-img').alt = j.tour.name;
      $('#j-tour').textContent = j.tour.name + (j.tierName ? ' · ' + j.tierName : ''); $('#j-dates').textContent = range(j);
      $('#j-len').textContent = (j.tour.nights + 1) + ' days / ' + j.tour.nights + ' nights';
      $('#j-chips').innerHTML = chip(j.tone, j.label) + chip(j.payTone, j.payLabel) + '<span class="ref">Ref <b>' + esc(j.ref) + '</b></span>';
      var left = Math.round((j.start - S.midnight()) / DAY), n = $('#j-days'), u = $('#j-unit');
      if (left > 0) { n.textContent = left; u.textContent = left === 1 ? 'day to go' : 'days to go'; } else { n.textContent = 'Now'; u.textContent = 'Your journey is under way'; }
      var total = Math.max(1, Math.round((j.start - S.midnight(new Date(j.created))) / DAY)), pct = Math.max(2, Math.min(100, 100 - left / total * 100));
      requestAnimationFrame(function () { $('#j-bar').style.width = pct.toFixed(0) + '%'; });
      $('#j-book').href = 'booking-details?ref=' + j.ref + '#documents';
      $('#q-itin').href = 'booking-details?ref=' + j.ref;
      $('#q-i').textContent = j.tour.days.length ? j.tour.days.length + ' days planned' : 'Shared after confirmation';
      $('#subline').textContent = 'Here is what is coming up on your Kerala journey.';
    } else {
      $('#jny').hidden = true; $('#jny-empty').hidden = false;
      $('#q-itin').href = 'my-bookings'; $('#q-i').textContent = 'No journey yet';
      $('#subline').textContent = 'Nothing is booked yet. When you are ready, your next trip starts here.';
    }

    $('#s-loading').hidden = true; $('#s-ready').hidden = false; $('#main').setAttribute('aria-busy', 'false');
  }

  /* ---------- MY BOOKINGS (P13) ---------- */
  function bookings() {
    var all = S.bookings(), f = 'all', q = '';
    var body = $('#rows'), tbl = $('#tbl'), empty = $('#none'), nomatch = $('#nomatch');
    $('#sk').hidden = true; $('#bar').hidden = false;
    var counts = { all: all.length, upcoming: 0, past: 0, cancelled: 0 };
    all.forEach(function (b) { counts[b.bucket]++; });
    $$('.seg button').forEach(function (b) { $('i', b).textContent = counts[b.dataset.f]; b.addEventListener('click', function () { f = b.dataset.f; page = 1; draw(); }); });
    $('#q').addEventListener('input', function (e) { q = e.target.value.trim().toLowerCase(); page = 1; draw(); });
    $('#clear').addEventListener('click', function () { f = 'all'; q = ''; page = 1; $('#q').value = ''; draw(); $('#q').focus(); });
    /* 5 bookings a page by default (the customer can pick 10 or 20) */
    var page = 1, size = 5, pager = $('#pager'), sizeSel = $('#page-size');
    function goTo(n) { page = n; draw(); var t = $('#tbl'); if (t && t.scrollIntoView) t.scrollIntoView({ block: 'nearest' }); }
    if (sizeSel) sizeSel.addEventListener('change', function () { size = +sizeSel.value || 5; page = 1; draw(); });
    function drawPager(total) {
      if (!pager) return;
      var pages = Math.max(1, Math.ceil(total / size));
      pager.hidden = total <= 5;   /* nothing to page through until there are more than 5 bookings */
      if (pager.hidden) return;
      var html = '<button type="button" class="btn sm" data-p="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>&larr; Previous</button>';
      for (var i = 1; i <= pages; i++) html += '<button type="button" class="btn sm pg' + (i === page ? ' solid' : '') + '" data-p="' + i + '"' + (i === page ? ' aria-current="page"' : '') + ' aria-label="Page ' + i + '">' + i + '</button>';
      html += '<button type="button" class="btn sm" data-p="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>Next &rarr;</button>';
      $('#pager-btns').innerHTML = html;
    }
    if (pager) pager.addEventListener('click', function (e) { var b = e.target.closest('button[data-p]'); if (b && !b.disabled) goTo(+b.dataset.p); });
    function draw() {
      $$('.seg button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.f === f); });
      if (!all.length) { tbl.hidden = true; $('#bar').hidden = true; $('#result-count').textContent = ''; empty.hidden = false; nomatch.hidden = true; return; }
      var rows = all.filter(function (b) { return (f === 'all' || b.bucket === f) && (!q || (b.ref + ' ' + b.tour.name).toLowerCase().indexOf(q) > -1); });
      tbl.hidden = !rows.length; nomatch.hidden = !!rows.length;
      var total = rows.length, pages = Math.max(1, Math.ceil(total / size));
      if (page > pages) page = pages;
      rows = rows.slice((page - 1) * size, page * size);
      body.innerHTML = rows.map(function (b) {
        return '<tr><td data-label="Reference" class="rf">' + esc(b.ref) + '</td>' +
          '<td data-label="Tour" class="tn">' + esc(b.tour.name) + '<small>' + (b.tierName ? esc(b.tierName) + ' tier · ' : '') + (b.tour.nights + 1) + ' days, ' + b.travelers + ' travellers</small></td>' +
          '<td data-label="Travel date">' + fmt(b.start) + '</td>' +
          '<td data-label="Booking status">' + chip(b.tone, b.label) + '</td>' +
          '<td data-label="Payment status">' + chip(b.payTone, b.payLabel) + '</td>' +
          '<td class="acts-c"><a class="btn sm" href="booking-details?ref=' + encodeURIComponent(b.ref) + '">View details</a></td></tr>';
      }).join('');
      $('#result-count').textContent = total ? 'Showing ' + ((page - 1) * size + 1) + '-' + ((page - 1) * size + rows.length) + ' of ' + total + (total === 1 ? ' booking' : ' bookings') : '';
      drawPager(total);
    }
    draw();
  }

  /* ---------- BOOKING DETAILS + ITINERARY (P14) ---------- */
  function renderBackendDetail(data) {
    var root = $('#detail');
    if (!data || typeof data.reference !== 'string' || !data.reference ||
        !data.package || !data.dates || !data.travellers || !Number.isInteger(data.travellers.adults) || data.travellers.adults < 1 ||
        !Number.isInteger(data.travellers.children) || data.travellers.children < 0 || !data.accommodation ||
        !data.pricing || !/^[A-Z]{3}$/.test(data.pricing.currency || '') ||
        !Number.isFinite(data.pricing.packageSubtotal) || data.pricing.packageSubtotal < 0 ||
        !Number.isFinite(data.pricing.gstPercent) || data.pricing.gstPercent < 0 ||
        !Number.isFinite(data.pricing.gstAmount) || data.pricing.gstAmount < 0 ||
        !Number.isFinite(data.pricing.total) || data.pricing.total < 0) {
      throw new Error('The backend booking details response is incomplete.');
    }
    var ref = String(data.reference || '');
    var currency = data.pricing.currency;
    var money = function (value) { return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(value); };
    var dateText = function (value) {
      var d = new Date(value);
      return Number.isNaN(d.getTime()) ? 'Not provided' : fmt(d, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    };
    var documents = Array.isArray(data.documents) && data.documents.length
      ? '<ul>' + data.documents.filter(function (d) { return d && typeof d === 'object'; }).map(function (d) { return '<li>' + esc(d.name || 'Travel document') + (d.type ? ' · ' + esc(d.type) : '') + '</li>'; }).join('') + '</ul>'
      : '<p class="muted">No travel documents are attached to this booking.</p>';
    var discountRow = Number.isFinite(data.pricing.discountAmount) && data.pricing.discountAmount > 0
      ? '<div class="price-row"><span>Promo discount' + (data.pricing.promoCode ? ' (' + esc(data.pricing.promoCode) + ')' : '') + '</span><span>−' + money(data.pricing.discountAmount) + '</span></div>'
      : '';
    var totalMarkup = Number.isFinite(data.pricing.originalTotal) && data.pricing.originalTotal > data.pricing.total
      ? '<del aria-label="Original total">' + money(data.pricing.originalTotal) + '</del> ' + money(data.pricing.total)
      : money(data.pricing.total);
    var travellerDetails = Array.isArray(data.travellers.details) && data.travellers.details.length
      ? '<ul>' + data.travellers.details.filter(function (traveller) { return traveller && typeof traveller === 'object'; }).map(function (traveller) {
        return '<li>' + esc(traveller.type || 'Traveller') + ': ' + esc(traveller.name || 'Name not provided') +
          (Number.isInteger(traveller.age) ? ' (' + traveller.age + ')' : '') + '</li>';
      }).join('') + '</ul>'
      : '<p class="muted">Individual traveller details are not available.</p>';
    root.innerHTML =
      '<div class="dhead"><a class="crumb" href="my-bookings">&larr; My Bookings</a>' +
      '<h1>' + esc(ref) + ' &middot; ' + esc(data.package.name || 'Travel package') + (data.tierName ? ' · ' + esc(data.tierName) : '') + '</h1>' +
      '<p class="when"><span>' + dateText(data.dates.start) + ' to ' + dateText(data.dates.end) + '</span>' +
      (data.package.days ? '<span class="dot" aria-hidden="true"></span><span>' + esc(String(data.package.days)) + ' days / ' + esc(String(data.package.nights || 0)) + ' nights</span>' : '') + '</p></div>' +
      '<div class="two"><div class="vstack">' +
        '<section class="card" aria-labelledby="ti-h"><h2 id="ti-h">Travel information</h2><dl class="kv">' +
          '<div><dt>Booking status</dt><dd>' + esc(data.bookingStatus || 'Not provided') + '</dd></div>' +
          '<div><dt>Adults</dt><dd>' + esc(String(data.travellers.adults)) + '</dd></div>' +
          '<div><dt>Children</dt><dd>' + esc(String(data.travellers.children || 0)) + '</dd></div>' +
          '<div><dt>Traveller details</dt><dd>' + travellerDetails + '</dd></div>' +
          '<div><dt>Accommodation</dt><dd>' + esc(data.accommodation.label || 'Not provided') + (Number.isInteger(data.accommodation.rooms) ? ' · ' + data.accommodation.rooms + (data.accommodation.rooms === 1 ? ' room' : ' rooms') : '') + '</dd></div>' +
          (data.season && data.season.name ? '<div><dt>Season</dt><dd>' + esc(data.season.name) + '</dd></div>' : '') +
          '<div><dt>Payment status</dt><dd>' + esc(data.payment && data.payment.status || 'Not provided') + '</dd></div>' +
          (data.payment && data.payment.method ? '<div><dt>Payment method</dt><dd>' + esc(data.payment.method) + '</dd></div>' : '') +
        '</dl></section>' +
        (Array.isArray(data.route) && data.route.length ? '<section class="card" aria-labelledby="rt-h"><h2 id="rt-h">Your route</h2><ol>' + data.route.map(function (r) {
          return '<li><b>Day ' + esc(String(r.day)) + ':</b> ' + esc(r.destination) + (r.experiences && r.experiences.length ? ' <span class="muted">(' + r.experiences.map(esc).join(', ') + ')</span>' : '') + '</li>';
        }).join('') + '</ol></section>' : '') +
        '<section class="card" aria-labelledby="dc-h"><h2 id="dc-h">Travel documents</h2>' + documents +
          '<p><a class="tlink" href="documents">View all documents</a></p></section>' +
      '</div><div class="vstack">' +
        '<section class="card" aria-labelledby="pr-h"><h2 id="pr-h">Bundled package price</h2>' +
          (Number.isFinite(data.pricing.travelSubtotal) && Number.isFinite(data.pricing.wellnessSubtotal)
            ? '<div class="price-row"><span>Travel package</span><span>' + money(data.pricing.travelSubtotal) + '</span></div>' +
              '<div class="price-row"><span>Ayurveda program</span><span>' + money(data.pricing.wellnessSubtotal) + '</span></div>' : '') +
          '<div class="price-row"><span>Package subtotal</span><span>' + money(data.pricing.packageSubtotal) + '</span></div>' +
          '<div class="price-row"><span>GST (' + esc(String(data.pricing.gstPercent)) + '%)</span><span>' + money(data.pricing.gstAmount) + '</span></div>' +
          discountRow +
          '<div class="price-row tot"><span>Total (' + esc(currency) + ')</span><span>' + totalMarkup + '</span></div>' +
          '<p class="muted">Accommodation and services are bundled; hotel names and separate room rates are not displayed.</p></section>' +
        '<section class="card" aria-labelledby="cx-h"><h2 id="cx-h">Need to change something?</h2>' +
          '<a class="btn danger sm" href="cancel-booking?ref=' + encodeURIComponent(ref) + '">Request cancellation quote</a></section>' +
      '</div></div>';
  }

  function detail() {
    var ref = qs('ref'), root = $('#detail');
    if (!ref) { root.innerHTML = '<div class="card empty-in"><b>We could not find that booking</b><a class="btn solid" href="my-bookings">Back to My Bookings</a></div>'; return; }
    if (API && API.isAvailable('getBookingDetails')) {
      root.innerHTML = '<div class="card" role="status">Loading booking details…</div>';
      API.getBookingDetails({ bookingReference: ref }).then(function (data) {
        renderBackendDetail(data);
      }).catch(function (error) {
        root.innerHTML = '<div class="card empty-in"><b>We could not load this booking</b><p>Booking details are unavailable from the backend right now. Please try again later.</p><a class="btn solid" href="my-bookings">Back to My Bookings</a></div>';
        console.error('Could not load booking details:', error);
      });
      return;
    }
    var b = S.booking(ref);
    if (!b) { root.innerHTML = '<div class="card empty-in"><b>We could not find that booking</b>It may belong to another account, or the link may be wrong.<br><a class="btn solid" href="my-bookings">Back to My Bookings</a></div>'; return; }
    document.title = b.ref + ' ' + b.tour.name + ' | LuxyBiz';
    var docs = S.docs().filter(function (d) { return d.bookingRef === b.ref; });
    var days = b.tour.days;
    var itin = days.length ? '<ol class="acc" id="acc">' + days.map(function (d, i) {
      return '<li><h3><span class="dn">' + (i + 1) + '</span><span class="at"><b>Day ' + (i + 1) + ': ' + esc(d.t) + '</b><em>' + esc(d.s) + '</em></span></h3></li>';
    }).join('') + '</ol>' : '<p class="muted">Your planner will share the day-by-day plan once your booking is confirmed.</p>';
    var cancelBox;
    if (b.cancel) {
      var cs = b.cancel.status, lab = cs === 'approved' ? ['ok', 'Cancellation approved'] : cs === 'declined' ? ['bad', 'Cancellation declined'] : ['warn', 'Cancellation pending review'];
      cancelBox = '<p>' + chip(lab[0], lab[1]) + '</p><p class="muted">Requested ' + fmt(new Date(b.cancel.requested)) + '.' + (cs === 'pending_review' ? ' Our team will review it and get in touch.' : '') + '</p><a class="tlink" href="cancel-booking?ref=' + encodeURIComponent(b.ref) + '">View request</a>';
    }
    else if (b.canCancel) cancelBox = '<a class="btn danger sm" href="cancel-booking?ref=' + encodeURIComponent(b.ref) + '">Request cancellation</a><p class="help" style="margin:10px 0 0">Where applicable. This sends a request for review.</p>';
    else cancelBox = '<p class="muted" style="margin:0">' + (b.bucket === 'cancelled' ? 'This booking has been cancelled.' : 'This journey has finished, so it can no longer be cancelled.') + '</p>';
    root.innerHTML =
      '<div class="dhead"><a class="crumb" href="my-bookings">&larr; My Bookings</a>' +
      '<h1>' + esc(b.ref) + ' &middot; ' + esc(b.tour.name) + (b.tierName ? ' · ' + esc(b.tierName) : '') + '</h1>' +
      '<p class="when"><span>' + range(b) + '</span><span class="dot" aria-hidden="true"></span><span>' + (b.tour.nights + 1) + ' days / ' + b.tour.nights + ' nights</span></p>' +
      '<div class="chips">' + chip(b.tone, b.label) + chip(b.payTone, b.payLabel) + '</div></div>' +
      '<div class="two"><div class="vstack">' +
        '<section class="card" aria-labelledby="it-h"><div class="chead"><h2 id="it-h" style="margin:0">Itinerary</h2>' + '</div>' + itin + '</section>' +
        '<section class="card" aria-labelledby="ti-h"><h2 id="ti-h">Travel information</h2><dl class="kv">' +
          '<div><dt>Dates</dt><dd>' + fmt(b.start, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + ' to ' + fmt(b.end, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + '</dd></div>' +
          '<div><dt>Adults</dt><dd>' + b.travelers + '</dd></div>' +
          (b.contact ? '<div><dt>Lead traveller</dt><dd>' + esc(b.contact.name) + '<br>' + esc(b.contact.email) + '<br>' + esc(b.contact.phone) + '</dd></div>' +
            (b.contact.notes ? '<div><dt>Special details</dt><dd>' + esc(b.contact.notes) + '</dd></div>' : '') : '') +
          '<div><dt>Details</dt><dd>' + esc(b.info) + '</dd></div>' +
          '<div><dt>Booked on</dt><dd>' + fmt(new Date(b.created)) + '</dd></div></dl></section>' +
      '</div><div class="vstack">' +
        '<section class="card" id="documents" aria-labelledby="dc-h"><div class="chead"><h2 id="dc-h" style="margin:0">Documents</h2></div>' +
          (docs.length ? docs.slice(0, 4).map(function (d) { return '<div class="dl"><span class="qi"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-doc"/></svg></span><span class="nm">' + esc(d.name) + '<small>' + d.type + ', ' + size(d.size) + '</small></span><button class="btn sm" type="button" data-dl="' + d.id + '" aria-label="Download ' + esc(d.name) + '">Download</button></div>'; }).join('') : '<p class="muted">No documents for this booking yet.</p>') +
          '<p style="margin:14px 0 0"><a class="tlink" href="documents">View all documents</a></p></section>' +
        '<section class="card" aria-labelledby="pr-h"><h2 id="pr-h">Price</h2>' +
          (b.tierName ? '<div class="price-row"><span>Tier</span><span>' + esc(b.tierName) + '</span></div>' : '') +
          '<div class="price-row"><span>Travellers</span><span>' + b.travelers + '</span></div>' +
          '<div class="price-row tot"><span>Package total</span><span>' + price(b.totalUSD) + '</span></div></section>' +
        '<section class="card" aria-labelledby="cx-h"><h2 id="cx-h">Need to change something?</h2>' + cancelBox + '</section>' +
      '</div></div>';
    $$('[data-dl]', root).forEach(function (btn) { btn.addEventListener('click', function () { var d = docs.filter(function (x) { return x.id === btn.dataset.dl; })[0]; download(d.id, d.name); }); });
    if (location.hash === '#documents') setTimeout(function () { $('#documents').scrollIntoView({ behavior: 'smooth' }); }, 200);
  }

  /* ---------- DOCUMENT VAULT (P15): 1 Select file, 2 Review (type / size), 3 Upload progress, 4 Success / Failure ---------- */
  function documents() {
    var drop = $('#drop'), input = $('#file'), prog = $('#prog'), sel = $('#attach'), review = $('#review'), picked = [];
    S.bookings().forEach(function (b) { var o = document.createElement('option'); o.value = b.ref; o.textContent = b.ref + ' - ' + b.tour.name; sel.appendChild(o); });
    if (!sel.options.length) { var none = document.createElement('option'); none.value = ''; none.textContent = 'Make a booking first'; sel.appendChild(none); sel.disabled = true; input.disabled = true; }
    var ERR = { type: 'File type not allowed. Use PDF, JPG or PNG.', size: 'File is over the 5 MB limit.', empty: 'File is empty.', read: 'We could not read this file.', perm: 'This document cannot be changed.' };
    function step(n) { $$('#steps4 li').forEach(function (li, i) { li.classList.toggle('on', i + 1 === n); li.classList.toggle('done', i + 1 < n); li.setAttribute('aria-current', i + 1 === n ? 'step' : 'false'); }); }
    function check(f) {
      var ext = (f.name.split('.').pop() || '').toLowerCase();
      if (!S.ALLOWED[ext]) return 'type'; if (f.size > S.MAX_BYTES) return 'size'; if (!f.size) return 'empty'; return '';
    }
    function type(f) { return S.ALLOWED[(f.name.split('.').pop() || '').toLowerCase()] || 'Other'; }
    function drawReview() {
      review.hidden = !picked.length;
      $('#rv-list').innerHTML = picked.map(function (p, i) {
        return '<li><span class="nm">' + esc(p.f.name) + '<small>' + type(p.f) + ' &middot; ' + size(p.f.size) + '</small></span>' +
          (p.err ? '<span class="st bad">' + esc(ERR[p.err]) + '</span>' : '<span class="st ok">' + CHECK + 'Ready</span>') +
          '<button class="link" type="button" data-rm="' + i + '" aria-label="Remove ' + esc(p.f.name) + ' from the list">Remove</button></li>';
      }).join('');
      var okCount = picked.filter(function (p) { return !p.err; }).length;
      $('#up-go').disabled = !okCount; $('#up-go').textContent = okCount > 1 ? 'Upload ' + okCount + ' files' : 'Upload';
      step(picked.length ? 2 : 1);
    }
    function select(files) {
      notice('', ''); picked = [].slice.call(files).map(function (f) { return { f: f, err: check(f) }; });
      drawReview(); if (picked.length) $('#up-go').focus({ preventScroll: true });
    }
    $('#rv-list').addEventListener('click', function (e) { var r = e.target.closest('[data-rm]'); if (r) { picked.splice(+r.dataset.rm, 1); drawReview(); } });
    $('#up-cancel').addEventListener('click', function () { picked = []; input.value = ''; drawReview(); });
    $('#up-go').addEventListener('click', function () {
      var queue = picked.filter(function (p) { return !p.err; }).map(function (p) { return p.f; }), ok = 0, bad = [];
      review.hidden = true; step(3); $('#up-go').disabled = true;
      (function next() {
        var f = queue.shift();
        if (!f) {
          prog.hidden = true; input.value = ''; picked = []; list(); shell(); step(4);
          if (ok) notice('', '<b>Upload successful.</b> ' + (ok === 1 ? 'Your file is in your vault.' : ok + ' files are in your vault.'));
          if (bad.length) notice('err', '<b>Upload failed.</b><br>' + bad.map(function (b) { return esc(b.n) + ': ' + esc(b.m); }).join('<br>'));
          return;
        }
        prog.hidden = false; $('#pn-name').textContent = f.name; $('#pn-pct').textContent = '0%'; $('#pb').style.width = '0%';
        S.addDoc(f, { bookingRef: sel.value, onProgress: function (p) { $('#pb').style.width = Math.round(p * 100) + '%'; $('#pn-pct').textContent = Math.round(p * 100) + '%'; } })
          .then(function () { ok++; next(); })
          .catch(function (e) { bad.push({ n: f.name, m: (e && e.message) || ERR[(e && e.code)] || ERR.read }); next(); });
      })();
    });
    function list() {
      var docs = S.docs(), body = $('#drows');
      $('#dtable').hidden = !docs.length; $('#dnone').hidden = !!docs.length;
      body.innerHTML = docs.map(function (d) {
        var viewable = d.type === 'PDF' || d.type === 'JPG' || d.type === 'PNG', own = d.source === 'You';
        return '<tr><td data-label="Type">' + d.type + '</td>' +
          '<td data-label="File name" class="tn">' + esc(d.name) + '<small>' + (d.bookingRef ? esc(d.bookingRef) + ' &middot; ' : '') + (own ? 'Uploaded by you' : 'From LuxyBiz') + ' &middot; ' + size(d.size) + '</small></td>' +
          '<td data-label="Uploaded">' + fmt(new Date(d.uploaded)) + '</td>' +
          '<td class="acts-c">' + (viewable ? '<button class="btn sm" type="button" data-view="' + d.id + '" aria-label="View ' + esc(d.name) + '">View</button>' : '') +
          '<button class="btn sm" type="button" data-dl="' + d.id + '" aria-label="Download ' + esc(d.name) + '">Download</button>' +
          (own ? '<button class="btn sm" type="button" data-rep="' + d.id + '" aria-label="Replace ' + esc(d.name) + '">Replace</button><button class="btn sm danger" type="button" data-rm="' + d.id + '" aria-label="Remove ' + esc(d.name) + '">Remove</button>' : '') + '</td></tr>';
      }).join('');
    }
    $('#drows').addEventListener('click', function (e) {
      var dl = e.target.closest('[data-dl]'), vw = e.target.closest('[data-view]'), rp = e.target.closest('[data-rep]'), rm = e.target.closest('[data-rm]');
      var find = function (id) { return S.docs().filter(function (x) { return x.id === id; })[0]; };
      if (dl) { var d = find(dl.dataset.dl); download(d.id, d.name); }
      if (vw) {
        var doc = find(vw.dataset.view), win = window.open('', '_blank');
        S.docBlob(doc.id).then(function (b) { if (!b) { if (win) win.close(); notice('err', 'That file could not be found on this device.'); return; } var u = URL.createObjectURL(b); if (win) win.location = u; else download(doc.id, doc.name); setTimeout(function () { URL.revokeObjectURL(u); }, 60000); });
      }
      if (rp) {
        var target = find(rp.dataset.rep), fi = document.createElement('input'); fi.type = 'file'; fi.accept = '.pdf,.jpg,.jpeg,.png';
        fi.addEventListener('change', function () {
          if (!fi.files[0]) return; notice('', '');
          S.replaceDoc(target.id, fi.files[0]).then(function () { list(); notice('', '<b>Replaced.</b> ' + esc(fi.files[0].name) + ' is now in your vault.'); })
            .catch(function (er) { notice('err', esc(fi.files[0].name) + ': ' + esc((er && er.message) || ERR[er && er.code] || ERR.read)); });
        });
        fi.click();
      }
      if (rm) {
        var gone = find(rm.dataset.rm);
        ask({ title: 'Remove this document?', body: gone.name + ' will be removed from your vault. This cannot be undone.', ok: 'Remove', cancel: 'Keep it', danger: true }).then(function (r) {
          if (r.ok) S.deleteDoc(gone.id).then(function () { list(); notice('', 'Removed ' + esc(gone.name) + '.'); });
        });
      }
    });
    input.addEventListener('change', function () { if (input.files.length) select(input.files); });
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) select(e.dataTransfer.files); });
    step(1); list();
  }

  /* ---------- CANCELLATION (P16) ---------- */
  function cancel() {
    var ref = qs('ref'), b = ref && S.booking(ref), root = $('#cancel');
    if (!ref) { root.innerHTML = '<div class="card empty-in"><b>We could not find that booking</b><a class="btn solid" href="my-bookings">Back to My Bookings</a></div>'; return; }
    if (!b && (!API || !API.isAvailable('getCancellationQuote'))) {
      root.innerHTML = '<div class="card empty-in"><b>We could not find that booking</b><p>This booking is not stored in this browser, and the backend cancellation service is not configured.</p><a class="btn solid" href="my-bookings">Back to My Bookings</a></div>';
      return;
    }
    var quote = null, quoteError = '', submission = null;
    function bookingSummary() {
      var source = quote && quote.booking;
      var title = b ? b.tour.name : (source && source.packageName || 'Travel package');
      var dates = b ? range(b) : (source && source.startDate && source.endDate
        ? fmt(new Date(source.startDate)) + ' to ' + fmt(new Date(source.endDate))
        : 'Dates available in the backend booking record');
      return { title: title, dates: dates };
    }
    function amount(value, currency) {
      return Number.isFinite(value) && typeof currency === 'string'
        ? new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(value)
        : 'Not provided by backend';
    }
    function draw() {
      var quoteMarkup = '';
      if (quote) {
        var eligibility = !quote.eligible ? 'Not eligible to request cancellation'
          : (API && API.isAvailable('requestCancellation')
            ? (quote.demoMode ? 'Eligible to save a local cancellation request' : 'Eligible to submit a cancellation request')
            : 'Eligible by policy, but request submission is not configured');
        quoteMarkup = '<p><b>Eligibility:</b> ' + eligibility +
          (quote.eligibilityReason ? ' — ' + esc(quote.eligibilityReason) : '') + '</p><dl class="kv">' +
          '<div><dt>Cancellation fee</dt><dd>' + amount(quote.fee.amount, quote.fee.currency) + ' (' + esc(String(quote.fee.percent)) + '%)</dd></div>' +
          '<div><dt>Estimated refund</dt><dd>' + amount(quote.refund.amount, quote.refund.currency) + '</dd></div>' +
          '<div><dt>Payment method</dt><dd>' + esc(quote.paymentMethod || 'Not provided by backend') + '</dd></div>' +
          '<div><dt>Refund status</dt><dd>' + esc(quote.refundStatus || 'Not provided by backend') + '</dd></div>' +
          '<div><dt>Refund processing time</dt><dd>' + esc(quote.processingTime) + '</dd></div>' +
          (quote.affectedTravellers ? '<div><dt>Affected travellers</dt><dd>' + esc(String(quote.affectedTravellers)) + '</dd></div>' : '') +
          (quote.singleRoomAdjustment ? '<div><dt>Single-room adjustment</dt><dd>' + esc(String(quote.singleRoomAdjustment)) + '</dd></div>' : '') +
          '</dl>';
      } else {
        quoteMarkup = '<p class="muted" role="status">' + esc(quoteError || 'Checking cancellation eligibility and refund details…') + '</p>';
      }
      var statusMarkup = submission
        ? '<div class="banner ok" role="status">' + INFO + '<div>' + (submission.demoMode ? 'Cancellation request saved in this browser only. No cancellation or refund was processed.' : 'Cancellation request submitted to the backend.') +
          (submission.requestId ? ' Reference: ' + esc(String(submission.requestId)) + '.' : '') +
          (submission.status ? ' Status: ' + esc(String(submission.status)) + '.' : '') + '</div></div>'
        : '';
      var canRequest = !!(quote && quote.eligible && !submission && API && API.isAvailable('requestCancellation'));
      var booking = bookingSummary();
      root.innerHTML =
        '<a class="crumb" href="booking-details?ref=' + encodeURIComponent(ref) + '">&larr; Back to booking</a>' +
        '<h1 style="font-size:clamp(1.8rem,3.2vw,2.6rem);margin-bottom:8px">Cancel booking ' + esc(ref) + '</h1>' +
        '<p class="when" style="margin-bottom:22px"><span>' + esc(booking.title) + '</span><span class="dot" aria-hidden="true"></span><span>' + esc(booking.dates) + '</span></p>' +
        '<div class="two">' +
          '<section class="card" aria-labelledby="po-h"><h2 id="po-h">Cancellation policy</h2>' +
            '<ul class="muted"><li>More than 30 days before departure: 10% fee / 90% refund</li>' +
            '<li>15–30 days: 25% fee / 75% refund</li><li>3–14 days: 50% fee / 50% refund</li>' +
            '<li>48–72 hours: 75% fee / 25% refund</li><li>Less than 48 hours, after departure or no-show: 100% fee / no refund</li></ul>' +
            '<p class="muted">' + (quote && quote.demoMode
              ? 'This estimate is preliminary; no cancellation or refund is processed. Final eligibility and amounts must come from the backend.'
              : 'Final eligibility, amount, payment method and any group or room adjustments are determined by the backend quote. Refunds usually take 7–10 business days after approval.') + '</p>' +
            '<h3 style="margin:22px 0 6px">Eligibility and refund quote</h3>' + quoteMarkup + '</section>' +
          '<section class="card" aria-labelledby="rq-h"><h2 id="rq-h">Request</h2>' + statusMarkup +
            '<div class="fld"><label for="reason">Reason for cancelling <span class="help">(optional)</span></label><textarea id="reason" maxlength="500" rows="4"' + (canRequest ? '' : ' disabled') + '></textarea></div>' +
            '<button class="btn danger" type="button" id="req" style="margin-top:14px"' + (canRequest ? '' : ' disabled') + '>Submit cancellation request</button>' +
            '<p class="muted" id="cancel-request-error" role="alert"></p></section>' +
        '</div>';
      var req = $('#req');
      if (!req || req.disabled) return;
      req.addEventListener('click', function () {
        if (!API || !API.isAvailable('requestCancellation') || !quote || !quote.quoteId) return;
        req.disabled = true;
        API.requestCancellation({ bookingReference: ref, quoteId: quote.quoteId, reason: $('#reason').value.trim() }).then(function (response) {
          if (!response || response.accepted !== true) throw new Error('The backend did not accept the cancellation request.');
          submission = response;
          draw();
          notice('', response.demoMode
            ? 'Cancellation request for <b>' + esc(ref) + '</b> was saved in this browser only.'
            : 'Your cancellation request for <b>' + esc(ref) + '</b> has been submitted.');
        }).catch(function (error) {
          req.disabled = false;
          $('#cancel-request-error').textContent = 'We could not submit the cancellation request. Please try again later.';
          console.error('Could not submit cancellation request:', error);
        });
      });
    }
    if (!API || !API.isAvailable('getCancellationQuote')) {
      quoteError = 'The backend cancellation and refund service is not configured. No eligibility or refund amount can be confirmed.';
      draw();
      return;
    }
    draw();
    API.getCancellationQuote({ bookingReference: b.ref }).then(function (result) {
      if (!result || typeof result.eligible !== 'boolean' || typeof result.quoteId !== 'string' || !result.quoteId ||
          !result.fee || !Number.isFinite(result.fee.amount) || !Number.isFinite(result.fee.percent) ||
          !/^[A-Z]{3}$/.test(result.fee.currency || '') ||
          !result.refund || !Number.isFinite(result.refund.amount) || !/^[A-Z]{3}$/.test(result.refund.currency || '') ||
          typeof result.paymentMethod !== 'string' || typeof result.refundStatus !== 'string' ||
          typeof result.processingTime !== 'string') {
        throw new Error('The backend returned an incomplete cancellation quote.');
      }
      quote = result;
      draw();
    }).catch(function (error) {
      quoteError = 'We could not retrieve cancellation eligibility or refund details. Please try again later.';
      draw();
      console.error('Could not obtain a cancellation quote:', error);
    });
  }

  /* ---------- ACCOUNT ---------- */
  function account() {
    function fill() {
      user = S.current();
      $('#a-name').value = user.name; $('#a-mail').value = user.email; $('#a-phone').value = user.phone;
      $('#a-country').value = user.country; $('#a-currency').textContent = user.currency;
      shell();
    }
    fill();
    function setErr(i, id, m) { $('#' + id).textContent = m || ''; if (m) i.setAttribute('aria-invalid', 'true'); else i.removeAttribute('aria-invalid'); return !m; }
    $$('form input').forEach(function (i) { i.addEventListener('input', function () { i.removeAttribute('aria-invalid'); var e = $('#' + i.id + '-e'); if (e) e.textContent = ''; }); });
    $('#f-prof').addEventListener('submit', function (e) {
      e.preventDefault(); var n = $('#a-name'), p = $('#a-phone');
      var ok = setErr(n, 'a-name-e', !n.value.trim() ? 'Enter your full name.' : '');
      ok = setErr(p, 'a-phone-e', p.value.trim() && !/^[+\d][\d\s\-()]{6,}$/.test(p.value.trim()) ? 'Enter a valid phone number, or leave it blank.' : '') && ok;
      if (!ok) return;
      var country = $('#a-country').value, currency = CU.currencyForCountry(country);
      var btn = $('button[type=submit]', e.target);
      btn.disabled = true;
      var savePreference = API && API.isAvailable('saveCountryCurrencyPreference')
        ? API.saveCountryCurrencyPreference({ country: country, currency: currency })
        : Promise.resolve();
      savePreference.then(function (response) {
        if (response && response.saved === false) throw new Error('The backend did not save the country preference.');
        return Promise.resolve(S.updateProfile({ name: n.value, phone: p.value, country: country, currency: currency })).then(function (r) {
          if (r && r.ok === false) throw new Error('Your details could not be saved.');
        });
      }).then(function () {
        CU.setCountry(country, false);
        fill();
        notice('', 'Your details have been saved.');
      }).catch(function (error) {
        notice('err', 'Your details could not be saved. Please check them and try again.');
        console.error('Could not save country and currency preference:', error);
      }).then(function () { btn.disabled = false; });
    });
    $('#f-pass').addEventListener('submit', function (e) {
      e.preventDefault(); var c = $('#p-cur'), n = $('#p-new'), n2 = $('#p-new2');
      var ok = setErr(c, 'p-cur-e', !c.value ? 'Enter your current password.' : '');
      ok = setErr(n, 'p-new-e', n.value.length < 8 ? 'Use at least 8 characters.' : (n.value === c.value ? 'Choose a password you have not used here before.' : '')) && ok;
      ok = setErr(n2, 'p-new2-e', n2.value !== n.value ? 'The passwords do not match.' : '') && ok;
      if (!ok) return;
      var btn = $('button[type=submit]', e.target); btn.disabled = true;
      S.changePassword(c.value, n.value).then(function (r) {
        btn.disabled = false;
        if (!r.ok) { setErr(c, 'p-cur-e', 'That is not your current password.'); c.focus(); return; }
        e.target.reset(); notice('', 'Your password has been changed.');
      });
    });
    $$('[data-toggle]').forEach(function (b) { b.addEventListener('click', function () { var i = document.getElementById(b.dataset.toggle), s = i.type === 'password'; i.type = s ? 'text' : 'password'; b.textContent = s ? 'Hide' : 'Show'; b.setAttribute('aria-label', s ? 'Hide password' : 'Show password'); }); });
  }

  /* ---------- go ---------- */
  var pages = { dashboard: dashboard, bookings: bookings, detail: detail, documents: documents, cancel: cancel, account: account };
  var activePricePage = null;
  S.ready.then(function () {
    activePricePage = pages[document.body.dataset.page] || null;
    if (activePricePage) activePricePage();
    shell();
  });
  document.addEventListener('luxybiz:exchange-rate-updated', function (event) {
    if (event.detail.rate !== null && activePricePage && ['dashboard', 'detail'].indexOf(document.body.dataset.page) > -1) {
      activePricePage();
    }
  });
  document.addEventListener('luxybiz:currency-changed', function () {
    if (activePricePage && document.body.dataset.page === 'detail') activePricePage();
    if (document.body.dataset.page === 'account' && S.current()) {
      $('#a-currency').textContent = CU.currencyForCountry($('#a-country').value);
    }
  });
})();