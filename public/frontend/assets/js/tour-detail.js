/* =========================================================
   Tour Details (wireframe P05). Reads ?package=<slug> and renders that package from LuxyCatalog.
   Booking availability and seasonal quotes require the configured backend adapter.
   ========================================================= */
document.documentElement.className += ' js';
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); }, $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var clamp = function (v, a, b) { return Math.max(a, Math.min(b, v)); };
  var rm = matchMedia('(prefers-reduced-motion:reduce)'), root = document.documentElement;
  var S = window.LuxyStore, CAT = window.LuxyCatalog;
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var CU = window.LuxyCurrency;

  /* ---- which package? ---- */
  var slug = window.LuxyUrl.params().get('package') || CAT.order[0] || '';
  var t = CAT.get(slug);
  if (CAT.db && t && !t.db) t = null;
  if (t && t.db && t.type !== 'travel') {
    location.replace(window.LuxyUrl.to(t.type === 'wellness' ? 'wellness-package?package=' + encodeURIComponent(t.slug) : 'combo-package?combo=' + encodeURIComponent(t.slug)));
    return;
  }
  if (!t) { $('#top').hidden = true; $('#tdmain').hidden = true; $('#notfound').hidden = false; document.title = 'Package not found | LuxyBiz'; $('#mbar').hidden = true; return; }
  var tier = (window.LuxyUrl.params().get('tier') || '').toLowerCase();
  var tierNames = CAT.tierNames || { silver: 'Silver Comfort', gold: 'Gold Premium', platinum: 'Platinum Signature' };
  var selectedTier = Object.prototype.hasOwnProperty.call(tierNames, tier) ? tierNames[tier] : '';
  var picked = t.db ? t.tiers.filter(function (x) { return x.key === (tier || 'silver'); })[0] : null;
  if (picked) {
    if (selectedTier) selectedTier = picked.name;
    t.days = picked.days; t.include = picked.include; t.exclude = picked.exclude;
  }
  var price;
  function renderPackagePrices() {
    price = CAT.priceForTier(t, selectedTier ? tier : 'silver', $('#b-date').value);
    $('#pp-price').textContent = CU.formatUSD(price.usd);
    [$('#b-price'), $('#mb-price')].forEach(function (element) {
      element.textContent = CU.formatUSD(price.usd);
    });
  }
  renderPackagePrices();
  $('#b-date').addEventListener('change', renderPackagePrices);
  CAT.exchangeRateReady.then(renderPackagePrices);
  document.addEventListener('luxybiz:currency-changed', renderPackagePrices);
  document.addEventListener('luxybiz:exchange-rate-updated', renderPackagePrices);

  /* ---- render ---- */
  document.title = t.name + ' | LuxyBiz Tours & Wellness';
  $('meta[name=description]').setAttribute('content', t.short + ' Private, paced for you.');
  $('#hero-img').src = t.hero; $('#hero-img').alt = t.heroAlt;
  $('#crumb').textContent = t.name; $('#h1').textContent = t.name + (selectedTier ? ' - ' + selectedTier : ''); $('#m-dest').textContent = t.dest;
  var days = t.days_count || t.nights + 1, dur = days + ' days / ' + t.nights + ' nights';
  $('#m-dur').textContent = dur; $('#m-senior').hidden = !t.senior; $('#b-senior').hidden = !t.senior;
  $('#ov-lead').textContent = t.lead;
  $('#ov-body').innerHTML = t.overview.map(function (p) { return '<p class="body">' + esc(p) + '</p>'; }).join('');
  $('#glance').innerHTML = [['Duration', dur]].concat(t.glance).map(function (g) { return '<div><dt>' + esc(g[0]) + '</dt><dd>' + esc(g[1]) + '</dd></div>'; }).join('');

  $('#gal').innerHTML = t.gallery.map(function (g, i) {
    return '<button type="button" data-full="' + esc(g.src.replace(/w=\d+&h=\d+/, 'w=1600&h=1100')) + '" data-alt="' + esc(g.alt) + '" data-cap="' + esc(g.cap) + '" aria-label="Open photo ' + (i + 1) + ': ' + esc(g.cap) + '"><img src="' + esc(g.src) + '" alt="' + esc(g.alt) + '" loading="lazy" decoding="async"><span class="cap">' + esc(g.cap) + '</span></button>';
  }).join('');

  $('#itin').innerHTML = t.days.map(function (d, i) {
    return '<li><span class="dn" aria-hidden="true">' + ('0' + (i + 1)).slice(-2) + '</span><h3 class="ih"><b>Day ' + (i + 1) + ': ' + esc(d.t) + '</b><em>' + esc(d.s) + '</em></h3></li>';
  }).join('');

  var chk = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>', crs = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  $('#inc').innerHTML = t.include.map(function (x) { return '<li>' + chk + '<span>' + esc(x) + '</span></li>'; }).join('');
  $('#exc').innerHTML = t.exclude.map(function (x) { return '<li>' + crs + '<span>' + esc(x) + '</span></li>'; }).join('');

  $('#know').innerHTML = t.know.map(function (k) { return '<li><h3>' + esc(k[0]) + '</h3><p>' + esc(k[1]) + '</p></li>'; }).join('');

  $('#bk-h').textContent = t.name; $('#b-dur').textContent = dur;
  $('#f-pkg').value = t.slug;
  $('#f-msg').placeholder = "I'm interested in " + t.name + ". Who is travelling, what pace suits you, anything you'd love to do.";
  var intMap = { Highlands: 'The Highlands', Backwaters: 'The Backwaters', Coast: 'The Coast', Wellness: 'A wellness stay', Culture: 'Heritage and culture' };
  $('#f-int').value = intMap[t.region] || 'Not sure yet';

  function photoKey(src) {
    var unsplashId = String(src).match(/photo-\d+-[a-z0-9]+/i);
    return unsplashId ? unsplashId[0].toLowerCase() : String(src).split('?')[0].toLowerCase();
  }
  var usedPhotos = {};
  [t.hero].concat(t.gallery.map(function (shot) { return shot.src; })).forEach(function (src) { usedPhotos[photoKey(src)] = true; });
  var rel = CAT.related(t.slug, 6).filter(function (tour) {
    var key = photoKey(tour.card);
    if (!CAT.db && usedPhotos[key]) return false;
    usedPhotos[key] = true;
    return true;
  }).slice(0, 3);
  $('#relgrid').innerHTML = rel.map(function (r) {
    return '<article class="jc"><div class="arch zoom rv"><img src="' + esc(r.card) + '" alt="' + esc(r.heroAlt) + '" loading="lazy" decoding="async"></div><h3>' + esc(r.name) + '</h3><p class="d">' + esc(r.dest) + '</p>' +
      '<div class="jmeta"><span class="nights">' + (r.nights + 1) + ' days / ' + r.nights + ' nights</span><a class="tlink" href="' + window.LuxyUrl.to('package-tiers?package=' + r.slug) + '">View Details</a></div></article>';
  }).join('');
  $('#related').hidden = rel.length < 2;                      /* hidden if fewer than 2 matches */

  /* ---- itinerary ---- */
  var itin = $('#itin'), items = $$('li', itin).filter(function (li) { return li.parentNode === itin; });

  /* ---- gallery lightbox ---- */
  var lb = $('#lb'), shots = $$('#gal button'), cur = 0;
  function show(i) { cur = (i + shots.length) % shots.length; var s = shots[cur]; $('#lb-img').src = s.dataset.full; $('#lb-img').alt = s.dataset.alt; $('#lb-cap').textContent = s.dataset.cap + '  (' + (cur + 1) + ' of ' + shots.length + ')'; }
  shots.forEach(function (s, i) { s.addEventListener('click', function () { if (!lb.showModal) { window.open(s.dataset.full, '_blank'); return; } show(i); lb.showModal(); }); });
  $('#lb-x').addEventListener('click', function () { lb.close(); });
  $('#lb-p').addEventListener('click', function () { show(cur - 1); });
  $('#lb-n').addEventListener('click', function () { show(cur + 1); });
  lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb-in')) lb.close(); });
  lb.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });

  /* ---- booking widget: only continue when backend rules and availability are confirmed ---- */
  var bookbtn = $('#bookbtn'), date = $('#b-date'), berr = $('#b-err'), bmsg = $('#bmsg');
  var availability = $('#availability-status'), API = window.LuxyApi;
  /* who is travelling (Single / Couple / Family / Group): compulsory before the booking page */
  var TT = window.LuxyTravellerType, typeErr = $('#b-type-err'), travellerType = '';
  /* The button is always clickable: when something is missing, a clear warning appears under the field instead. */
  var quoteEl = $('#b-quote'), pending = false;
  var TYPE_ADULTS = { single: 1, couple: 2, family: 3, group: 3 };   /* adults used for the price shown here; exact counts are set on the next page */
  function syncBookButton() { if (travellerType) typeErr.textContent = ''; }
  function money(amount, code) {
    try { return new Intl.NumberFormat(undefined, { style: 'currency', currency: code, maximumFractionDigits: code === 'INR' || code === 'JPY' ? 0 : 2 }).format(amount); }
    catch (e) { return code + ' ' + Math.round(amount).toLocaleString(); }
  }
  function hideQuote() { quoteEl.hidden = true; quoteEl.textContent = ''; }
  function showQuote(quote) {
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
    if (date.value && rulesLoaded) checkDateAvailability(); else syncBookButton();
  } });
  var cutoffDays = 5, unavailableDates = [], rulesLoaded = false, rulesUnavailable = false, quoteSequence = 0, currentAvailability = null;
  function isoDate(value) {
    return value.getFullYear() + '-' + ('0' + (value.getMonth() + 1)).slice(-2) + '-' + ('0' + value.getDate()).slice(-2);
  }
  function addDays(iso, days) {
    var value = new Date(iso + 'T00:00:00');
    value.setDate(value.getDate() + days);
    return isoDate(value);
  }
  function setDateCutoff(days) {
    if (!Number.isInteger(days) || days < 0) throw new Error('Booking rules returned an invalid cutoff.');
    cutoffDays = days;
    date.min = addDays(isoDate(new Date()), cutoffDays);
    if (date.value && date.value < date.min) date.value = '';
  }
  setDateCutoff(cutoffDays);
  function showBookingSupport() {
    bmsg.textContent = 'To request this package while online booking is unavailable, ';
    var link = document.createElement('a');
    var body = 'Package: ' + t.name + '\nTier: ' + (selectedTier || tierNames.silver) + '\nTravel date: ' + (date.value || 'Not selected');
    link.href = 'mailto:support@luxybiz.com?subject=' + encodeURIComponent('Booking request: ' + t.name) + '&body=' + encodeURIComponent(body);
    link.textContent = 'contact LuxyBiz support';
    bmsg.appendChild(link);
    bmsg.hidden = false;
  }
  function clearAvailability(message, showSupport) {
    quoteSequence += 1;
    currentAvailability = null;
    typeErr.textContent = '';
    availability.textContent = message;
    if (showSupport) showBookingSupport();
  }
  function checkDateAvailability() {
    var requestId = ++quoteSequence;
    currentAvailability = null; pending = false; hideQuote();
    typeErr.textContent = '';
    bmsg.hidden = true;
    berr.textContent = '';
    date.removeAttribute('aria-invalid');
    if (rulesUnavailable) {
      availability.textContent = 'Package-specific booking rules are unavailable. Online booking cannot be confirmed.';
      showBookingSupport();
      return;
    }
    if (!rulesLoaded) {
      availability.textContent = 'Package-specific booking rules are still loading.';
      return;
    }
    if (!date.value) {
      availability.textContent = 'Online booking requires at least ' + cutoffDays + ' days’ notice. Select a date to check availability.';
      return;
    }
    if (date.value < date.min || unavailableDates.indexOf(date.value) !== -1) {
      availability.textContent = date.value < date.min
        ? 'Choose a departure at least ' + cutoffDays + ' days from today.'
        : 'This departure date is unavailable. Choose another date.';
      return;
    }
    if (!API || !API.isAvailable('quoteBooking')) {
      availability.textContent = 'Date availability and seasonal pricing require a configured backend quote.';
      showBookingSupport();
      return;
    }
    availability.textContent = 'Checking date availability and price…'; pending = true;
    API.quoteBooking({
      packageId: t.slug,
      tier: tier || 'silver',
      startDate: date.value,
      endDate: addDays(date.value, t.nights),
      currency: CU.currentCurrency(),
      travellers: { adults: TYPE_ADULTS[travellerType] || 1, children: 0, accommodationMode: 'shared', travellerType: travellerType || null },
      insurancePlan: null
    }).then(function (quote) {
      if (requestId !== quoteSequence) return;
      pending = false;
      if (!quote || typeof quote.available !== 'boolean') throw new Error('The availability quote is incomplete.');
      if (!quote.available) {
        berr.textContent = quote.unavailableReason || 'This date is unavailable. Choose another date.';
        availability.textContent = quote.unavailableReason || 'This date is unavailable. Choose another date.';
        return;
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
      if (travellerType) showQuote(quote);
      else { quoteEl.textContent = 'Choose who is travelling to see the total price for this date.'; quoteEl.hidden = false; }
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
  document.addEventListener('luxybiz:currency-changed', function () { if (date.value && rulesLoaded) checkDateAvailability(); });
  if (!API || !API.isAvailable('getBookingRules')) {
    rulesUnavailable = true;
    clearAvailability('Package-specific booking rules are not configured in the backend.', true);
  } else {
    API.getBookingRules({ packageId: t.slug }).then(function (rules) {
      if (!rules || !Number.isInteger(rules.cutoffDays) || rules.cutoffDays < 0 ||
          !Array.isArray(rules.unavailableDates) ||
          rules.unavailableDates.some(function (value) { return typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value); })) {
        throw new Error('The booking rules response is invalid.');
      }
      setDateCutoff(rules.cutoffDays);
      unavailableDates = rules.unavailableDates;
      rulesLoaded = true;
      rulesUnavailable = false;
      checkDateAvailability();
    }).catch(function (error) {
      rulesUnavailable = true;
      clearAvailability('Could not load package-specific booking rules. Online booking is unavailable.', true);
      console.error('Could not load package rules:', error);
    });
  }
  bookbtn.addEventListener('click', function () {
    berr.textContent = ''; typeErr.textContent = ''; date.removeAttribute('aria-invalid');
    if (!date.value) {
      berr.textContent = 'Please choose your travel date.';
      date.setAttribute('aria-invalid', 'true'); date.focus(); return;
    }
    if (date.value < date.min) {
      berr.textContent = 'Choose a departure at least ' + cutoffDays + ' days from today.';
      date.setAttribute('aria-invalid', 'true'); date.focus(); return;
    }
    if (!travellerType) { typeErr.textContent = 'Please choose who is travelling.'; $('#b-type input').focus(); return; }
    if (pending) { berr.textContent = 'Still checking this date, please try again in a moment.'; return; }
    if (!currentAvailability || currentAvailability.date !== date.value) {
      berr.textContent = availability.textContent || 'This date is not available. Choose another date.';
      date.setAttribute('aria-invalid', 'true'); date.focus(); return;
    }
    location.href = window.LuxyUrl.to('booking?package=' + encodeURIComponent(t.slug) + '&date=' + encodeURIComponent(date.value) + '&currency=' + encodeURIComponent(root.getAttribute('data-cur') || 'usd') + (selectedTier ? '&tier=' + encodeURIComponent(tier) : '') + '&traveller=' + encodeURIComponent(travellerType));
  });

  /* ---- enquiry form (front-end only, same as home) ---- */
  if (S.current()) { var u = S.current(); $('#f-name').value = u.name; $('#f-mail').value = u.email; }
  $('#enq').addEventListener('submit', function (e) {
    e.preventDefault();
    var n = $('#f-name'), m = $('#f-mail'), p = $('#f-phone'), ok = true;
    function bad(el, id, msg) { $('#' + id).textContent = msg; el.setAttribute('aria-invalid', 'true'); ok = false; }
    function good(el, id) { $('#' + id).textContent = ''; el.removeAttribute('aria-invalid'); }
    good(n, 'e-name'); good(m, 'e-mail'); good(p, 'e-phone');
    if (!n.value.trim()) bad(n, 'e-name', 'Please enter your name.');
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m.value.trim())) bad(m, 'e-mail', 'Please enter a valid email address.');
    if (p.value.trim() && !/^[0-9][0-9\s-]{5,14}$/.test(p.value.trim())) bad(p, 'e-phone', 'Please enter a valid phone number.');
    var msg = $('#ok');
    if (!ok) { msg.hidden = true; (n.hasAttribute('aria-invalid') ? n : m.hasAttribute('aria-invalid') ? m : p).focus(); return; }
    msg.textContent = 'Thank you, ' + n.value.trim().split(' ')[0] + '. Your enquiry is ready. Once the form is connected to your backend, it will reach your planner.';
    msg.hidden = false;
  });

  /* ---- scroll engine ---- */
  var heroImg = $('#heroimg'), hero = $('#top'), frames = $$('.arch,.frame'), rvs = $$('.rv'), fxs = $$('.fx');
  var subLinks = $$('#subnav a'), secs = subLinks.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
  var tick = false;
  function frame() {
    tick = false;
    var y = scrollY, vh = innerHeight;
    root.classList.toggle('hdr-off', false);
    if (!rm.matches && y < hero.offsetHeight) heroImg.style.transform = 'translate3d(0,' + (y * .16).toFixed(1) + 'px,0)';
    if (!rm.matches) frames.concat(shots).forEach(function (f) {
      var r = f.getBoundingClientRect(); if (r.bottom < -50 || r.top > vh + 50) return;
      var im = f.querySelector('img'); if (!im) return;
      im.style.transform = 'translate3d(0,' + (((r.top + r.height / 2 - vh / 2) / vh) * -r.height * .1).toFixed(1) + 'px,0)';
    });
    var ir = itin.getBoundingClientRect(), ip = clamp((vh * .6 - ir.top) / ir.height, 0, 1);
    itin.style.setProperty('--fp', rm.matches ? 1 : ip.toFixed(3));
    items.forEach(function (li) { var r = li.getBoundingClientRect(); li.classList.toggle('act', rm.matches || r.top < vh * .6); });
    rvs = rvs.filter(function (e) { var q = e.getBoundingClientRect(); if (q.top < vh * .92 && q.bottom > 0) { e.classList.add('in'); return false; } return true; });
    fxs = fxs.filter(function (e) { var q = e.getBoundingClientRect(); if (q.top < vh * .9 && q.bottom > 0) { e.classList.add('in'); return false; } return true; });
    var active = 0; secs.forEach(function (s, i) { if (s && s.getBoundingClientRect().top < vh * .35) active = i; });
    subLinks.forEach(function (a, i) { if (i === active) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
  }
  addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(frame); } }, { passive: true });
  addEventListener('resize', function () { requestAnimationFrame(frame); });
  frame();

  /* ---- the mobile booking bar hides where it would cover the widget, form or footer ---- */
  var mbar = $('#mbar');
  if ('IntersectionObserver' in window) {
    var seen = {};
    var io = new IntersectionObserver(function (es) { es.forEach(function (en) { seen[en.target.id] = en.isIntersecting; }); mbar.classList.toggle('off', !!(seen.book || seen.plan || seen.contact)); }, { threshold: .15 });
    ['plan', 'contact', 'book'].forEach(function (id) { io.observe(document.getElementById(id)); });
  }
})();
