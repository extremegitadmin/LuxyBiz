/* Combo package detail. Reads ?combo=<id> and renders from js/luxy-combos.js (the tier chooser is disabled).
   The sticky booking widget is the same as the travel and wellness package pages (js/booking-widget.js).
   Booking opens the standard form: booking?package=<travel package>&wellness=<days>&tier=&date=&traveller= */
(function () {
  'use strict';
  var X = window.LuxyCombos, CU = window.LuxyCurrency, C = window.LuxyCatalog;
  var $ = function (s) { return document.querySelector(s); };
  var params = new URLSearchParams(location.search);
  var c = X ? X.get(params.get('combo') || '') : null;
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function money(usd) {
    var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
    return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
  }
  if (!c) {
    $('#wd-body').hidden = true; $('#wd-hero').hidden = true; $('#wd-missing').hidden = false; $('#mbar').hidden = true;
    document.title = 'Package not found | LuxyBiz'; return;
  }
  /* TIERS DISABLED (client request): the Silver / Gold / Platinum chooser is commented out below.
     One base price is shown and the booking form keeps working with the base ('silver') rate.
  var keys = ['silver', 'gold', 'platinum'];
  var tier = keys.indexOf((params.get('tier') || '').toLowerCase()) > -1 ? params.get('tier').toLowerCase() : 'silver'; */
  var tier = 'silver';
  var plus = c.plus ? '+' : '';
  var dur = c.days + plus + ' days / ' + c.nights + plus + ' nights';
  var wd = c.db ? '' : c.wellnessDays + plus + '-day Ayurveda programme';

  document.title = c.name + ' | LuxyBiz Tours & Wellness';
  $('meta[name=description]').setAttribute('content', c.short);
  $('#wd-img').src = c.hero || c.img; $('#wd-img').alt = c.alt;
  $('#wd-kicker').textContent = c.label;
  $('#wd-h1').textContent = c.name;
  $('#wd-lead').textContent = c.lead;
  $('#wd-meta').innerHTML = ['Duration: ' + dur, c.db ? c.label : c.travelDays + ' days travel + ' + wd, 'Kerala'].map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('');
  $('#wd-overview').innerHTML = c.overview.map(function (t) { return '<p class="body">' + esc(t) + '</p>'; }).join('');
  var glance = [['Duration', dur], ['Location', c.dest], ['Travelling as', 'Private, for your party only']];
  if (!c.db) glance.splice(1, 0, ['Travel part', c.travel.name + ' (' + c.travelDays + ' days)'], ['Wellness part', wd]);
  $('#wd-glance').innerHTML = glance.map(function (g) { return '<div><dt>' + esc(g[0]) + '</dt><dd>' + esc(g[1]) + '</dd></div>'; }).join('');
  $('#cb-travel').innerHTML = c.travel.days.map(function (d, i) {
    return '<li><b>Day ' + (i + 1) + ': ' + esc(d.t) + '</b><span>' + esc(d.s) + '</span></li>';
  }).join('');
  $('#wd-treat').innerHTML = c.program.treatments.map(function (t) { return '<li><b>' + esc(t[0]) + '</b><span>' + esc(t[1]) + '</span></li>'; }).join('');
  $('#wd-note').textContent = c.note;
  var chk = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  $('#wd-inc').innerHTML = c.inclusions.map(function (x) { return '<li>' + chk + '<span>' + esc(x) + '</span></li>'; }).join('');
  var crs = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  var excluded = c.exclude || [];
  $('#wd-exc-wrap').hidden = !excluded.length;
  $('#wd-exc').innerHTML = excluded.map(function (x) { return '<li>' + crs + '<span>' + esc(x) + '</span></li>'; }).join('');
  $('#b-dur').textContent = dur + (c.plus ? ' (Ayurveda part can be extended by the day)' : '');
  $('#bk-h').textContent = c.name;

  /* TIERS DISABLED: tier cards and their click handler
  function tierCards() {
    $('#wd-tiers').innerHTML = keys.map(function (k) {
      var a = X.tiers[k], on = k === tier;
      return '<article class="tier-card tier-' + k + (on ? ' is-selected' : '') + '">' +
        '<p class="tier-label">Package tier</p><h3>' + esc(a[0]) + '</h3><p>' + esc(a[1]) + '</p>' +
        '<p class="tier-price"><b>' + esc((c.plus ? 'From ' : '') + money(X.tierUsd(c, k))) + '</b><span>price per traveller</span></p>' +
        '<button class="btn' + (on ? ' solid' : '') + '" type="button" role="radio" aria-checked="' + on + '" data-tier="' + k + '">' + (on ? 'Selected: ' : 'Select ') + esc(a[0]) + '</button></article>';
    }).join('');
  }
  $('#wd-tiers').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tier]'); if (!b) return;
    tier = b.dataset.tier; update(); if (widget) widget.recheck();
    var again = document.querySelector('#wd-tiers [data-tier="' + tier + '"]'); if (again) again.focus();
    if (history.replaceState) history.replaceState(null, '', '?combo=' + encodeURIComponent(c.id) + '&tier=' + tier);
  }); */
  var widget = null;
  function update() {
    var price = (c.plus ? 'From ' : '') + money(X.tierUsd(c));
    /* $('#b-tier').textContent = X.tiers[tier][0] + ' tier';  (tiers disabled) */
    $('#b-price').textContent = price;
    $('#mb-price').textContent = price;
  }
  update();

  /* ---- You may also like: other combos, ones sharing this travel package first, then the closest in length (hidden if fewer than 2) ---- */
  var rel = X.list.filter(function (o) { return o.id !== c.id; })
    .sort(function (a, b) {
      var sa = a.travel.slug === c.travel.slug ? 0 : 1, sb = b.travel.slug === c.travel.slug ? 0 : 1;
      return sa - sb || Math.abs(a.days - c.days) - Math.abs(b.days - c.days);
    }).slice(0, 3);
  function relCards() {
    $('#relgrid').innerHTML = rel.map(function (r) {
      var plus = r.plus ? '+' : '';
      return '<article class="jc"><div class="arch zoom"><img src="' + esc(r.img) + '" alt="' + esc(r.alt) + '" loading="lazy" decoding="async"></div>' +
        '<h3>' + esc(r.name) + '</h3><p class="d">' + esc(r.short) + '</p>' +
        '<div class="jmeta"><span class="nights">' + r.days + plus + ' days / ' + r.nights + plus + ' nights</span>' +
        '<a class="tlink" href="' + X.detailHref(r) + '" aria-label="View details: ' + esc(r.name) + '">View Details</a></div></article>';
    }).join('');
  }
  relCards();
  $('#related').hidden = rel.length < 2;
  /* sticky booking widget: travel date + Who is travelling + availability, same as the travel package page */
  widget = window.LuxyBookingWidget.init({
    packageId: c.travel.slug, nights: c.nights, wellnessDays: c.wellnessDays || 0, supportLabel: c.name,
    getTier: function () { return tier; },
    bookHref: function (s) {
      return 'booking?package=' + encodeURIComponent(c.travel.slug) + (c.db ? '' : '&wellness=' + c.wellnessDays + '&combo=' + encodeURIComponent(c.id)) +
        '&date=' + encodeURIComponent(s.date) + '&currency=' + encodeURIComponent(s.currency) +
        /* '&tier=' + encodeURIComponent(s.tier) +  (tiers disabled) */ '&traveller=' + encodeURIComponent(s.traveller);
    }
  });
  document.addEventListener('luxybiz:currency-changed', update);
  document.addEventListener('luxybiz:exchange-rate-updated', update);
  if (C && C.exchangeRateReady) C.exchangeRateReady.then(update);
})();
