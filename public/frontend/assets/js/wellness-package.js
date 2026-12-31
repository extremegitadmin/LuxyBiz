/* Wellness package detail. Reads ?package=<id> and renders from js/luxy-wellness.js (the tier chooser is disabled).
   Booking reuses what already exists: Ayurveda programs go to booking (the same form as every package), and the catalog
   Wellness Retreat goes to its existing booking page (tour-detail). */
(function () {
  'use strict';
  var W = window.LuxyWellness, CU = window.LuxyCurrency, C = window.LuxyCatalog;
  var $ = function (s) { return document.querySelector(s); };
  var params = window.LuxyUrl.params();
  var p = W.get(params.get('package') || '');
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function money(usd) {
    var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
    return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
  }
  if (!p) {
    $('#wd-body').hidden = true; $('#wd-hero').hidden = true; $('#wd-missing').hidden = false;
    document.title = 'Package not found | LuxyBiz'; return;
  }
  /* TIERS DISABLED (client request): the Silver / Gold / Platinum chooser is commented out below.
     One base price is shown and the booking form keeps working with the base ('silver') rate.
  var keys = ['silver', 'gold', 'platinum'];
  var tier = keys.indexOf((params.get('tier') || '').toLowerCase()) > -1 ? params.get('tier').toLowerCase() : 'silver'; */
  var tier = 'silver';
  var plus = p.plus ? '+' : '';
  var dur = p.days + plus + ' days / ' + p.nights + plus + ' nights';

  document.title = p.name + ' | LuxyBiz Tours & Wellness';
  $('meta[name=description]').setAttribute('content', p.short);
  $('#wd-img').src = p.hero || p.img; $('#wd-img').alt = p.alt;
  $('#wd-kicker').textContent = p.label;
  $('#wd-h1').textContent = p.name;
  $('#wd-lead').textContent = p.lead;
  $('#wd-meta').innerHTML = ['Duration: ' + dur, 'Focus: ' + p.focus, 'Kerala'].map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('');
  $('#wd-overview').innerHTML = p.overview.map(function (t) { return '<p class="body">' + esc(t) + '</p>'; }).join('');
  var glance = [['Duration', dur], ['Focus', p.focus], ['Location', p.dest], ['Travelling as', 'Private, for your party only']];
  /* Admin packages: show every key fact entered. Demo packages: only the labels that fit this page. */
  if (p.glance) p.glance.forEach(function (g) {
    var show = p.source === 'db' ? !/^(Duration|Focus|Location|Travelling as)$/i.test(g[0]) : /^(Starts and ends|Best months|Pace|Where you stay)$/.test(g[0]);
    if (show) glance.push(g);
  });
  $('#wd-glance').innerHTML = glance.map(function (g) { return '<div><dt>' + esc(g[0]) + '</dt><dd>' + esc(g[1]) + '</dd></div>'; }).join('');
  $('#wd-treat').innerHTML = p.treatments.map(function (t) { return '<li><b>' + esc(t[0]) + '</b><span>' + esc(t[1]) + '</span></li>'; }).join('');
  $('#wd-note').textContent = p.note;
  var chk = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  $('#wd-inc').innerHTML = p.inclusions.map(function (x) { return '<li>' + chk + '<span>' + esc(x) + '</span></li>'; }).join('');
  var crs = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  var excluded = p.exclude || [];
  $('#wd-exc-wrap').hidden = !excluded.length;
  $('#wd-exc').innerHTML = excluded.map(function (x) { return '<li>' + crs + '<span>' + esc(x) + '</span></li>'; }).join('');
  $('#b-dur').textContent = dur + (p.plus ? ' (extend by the day)' : '');
  $('#bk-h').textContent = p.name;

  /* TIERS DISABLED: tier cards and their click handler
  function tierCards() {
    $('#wd-tiers').innerHTML = keys.map(function (k) {
      var a = p.accom[k], on = k === tier;
      return '<article class="tier-card tier-' + k + (on ? ' is-selected' : '') + '">' +
        '<p class="tier-label">Package tier</p><h3>' + esc(a[0]) + '</h3><p>' + esc(a[1]) + '</p>' +
        '<p class="tier-price"><b>' + esc(money(W.tierUsd(p, k))) + '</b><span>price per traveller</span></p>' +
        '<button class="btn' + (on ? ' solid' : '') + '" type="button" role="radio" aria-checked="' + on + '" data-tier="' + k + '">' + (on ? 'Selected: ' : 'Select ') + esc(a[0]) + '</button></article>';
    }).join('');
  }
  $('#wd-tiers').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tier]'); if (!b) return;
    tier = b.dataset.tier; update(); if (widget) widget.recheck();
    var again = document.querySelector('#wd-tiers [data-tier="' + tier + '"]'); if (again) again.focus();
  }); */
  var widget = null;
  function update() {
    var price = (p.plus ? 'From ' : '') + money(C.priceForTier(p.tourLike, 'silver', $('#b-date').value).usd);
    /* $('#b-tier').textContent = p.accom[tier][0] + ' tier';  (tiers disabled) */
    $('#b-price').textContent = price;
    $('#mb-price').textContent = price;
  }
  update();
  $('#b-date').addEventListener('change', update);

  /* ---- You may also like: the three closest other wellness packages by length (hidden if fewer than 2) ---- */
  var rel = W.list.filter(function (o) { return o.id !== p.id; })
    .sort(function (a, b) { return Math.abs(a.days - p.days) - Math.abs(b.days - p.days); }).slice(0, 3);
  function relCards() {
    $('#relgrid').innerHTML = rel.map(function (r) {
      var plus = r.plus ? '+' : '';
      return '<article class="jc"><div class="arch zoom"><img src="' + esc(r.img) + '" alt="' + esc(r.alt) + '" loading="lazy" decoding="async"></div>' +
        '<h3>' + esc(r.name) + '</h3><p class="d">' + esc(r.short) + '</p>' +
        '<div class="jmeta"><span class="nights">' + r.days + plus + ' days / ' + r.nights + plus + ' nights</span>' +
        '<a class="tlink" href="' + W.detailHref(r) + '" aria-label="View details: ' + esc(r.name) + '">View Details</a></div></article>';
    }).join('');
  }
  relCards();
  $('#related').hidden = rel.length < 2;
  /* sticky booking widget: travel date + Who is travelling + availability, same as the travel package page */
  widget = window.LuxyBookingWidget.init({
    packageId: p.id || p.slug, nights: p.nights, supportLabel: p.name,
    getTier: function () { return tier; },
    bookHref: function (s) {
      return window.LuxyUrl.to('booking?package=' + encodeURIComponent(p.id) + '&date=' + encodeURIComponent(s.date) + '&currency=' + encodeURIComponent(s.currency) +
        /* '&tier=' + encodeURIComponent(s.tier) +  (tiers disabled) */ '&traveller=' + encodeURIComponent(s.traveller));
    }
  });
  document.addEventListener('luxybiz:currency-changed', update);
  document.addEventListener('luxybiz:exchange-rate-updated', update);
  if (C && C.exchangeRateReady) C.exchangeRateReady.then(update);
})();
