/* Travel Packages page. Every card and every filter option is built from js/luxy-catalog.js,
   so adding a package to the catalog adds it here (cards, filters, counts) with no change to this file. */
(function () {
  'use strict';
  var C = window.LuxyCatalog, CU = window.LuxyCurrency;
  var $ = function (s) { return document.querySelector(s); };
  var PAGE = 12;                                       /* cards shown at a time */
  var grid = $('#tp-grid'), count = $('#tp-count'), empty = $('#tp-empty'), more = $('#tp-more');
  var pills = $('#tp-pills'), days = '', limit = PAGE;

  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
  function plural(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
  /* price in the visitor's currency; falls back to USD while the daily exchange rate is unavailable */
  function money(usd) {
    var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
    return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
  }

  /* ---- one record per catalog package: only derived values, nothing copied by hand ---- */
  var items = (C && C.order ? C.order : []).map(function (slug) { return C.get(slug); }).filter(Boolean).filter(function (t) { return !C.inCategory || C.inCategory(t); }).map(function (t) {
    return { t: t, nights: t.nights, days: t.days_count || t.nights + 1, cat: t.cats.split(' ')[0], price: C.priceForTier(t, 'silver').usd };
  });

  /* ---- days filter: one pill per trip length found in the catalog, plus "All" ---- */
  var dayList = items.map(function (i) { return i.days; }).filter(function (v, i, a) { return a.indexOf(v) === i; }).sort(function (a, b) { return a - b; });
  function countFor(d) { return d === '' ? items.length : items.filter(function (i) { return i.days === d; }).length; }
  function buildPills() {
    pills.innerHTML = [''].concat(dayList).map(function (d) {
      return '<button class="tp-pill" type="button" data-days="' + d + '" aria-pressed="' + (d === days) + '">' +
        (d === '' ? 'All' : plural(d, 'day')) + '<small>' + countFor(d) + '</small></button>';
    }).join('');
  }
  function matches(i) { return days === '' || i.days === days; }

  function card(i) {
    var t = i.t;
    return '<article class="jc tp-card" data-slug="' + esc(t.slug) + '">' +
      '<div class="arch zoom"><img src="' + esc(t.card) + '" alt="' + esc(t.heroAlt || t.name) + '" loading="lazy" decoding="async">' +
      '<div class="tp-badges"><span class="tp-badge">' + esc(t.badge || cap(i.cat)) + '</span></div></div>' +
      '<h3>' + esc(t.name) + '</h3><p class="d">' + esc(t.short) + '</p>' +
      '<div class="jmeta"><span class="nights">' + plural(i.days, 'day') + ' / ' + plural(i.nights, 'night') + '</span>' +
      '<span class="tp-price">Starting from<b>' + esc(money(i.price)) + '</b></span></div>' +
      '<a class="btn solid tp-btn" href="' + window.LuxyUrl.to((t.db && !t.tiers.length ? 'tour-detail' : 'package-tiers') + '?package=' + encodeURIComponent(t.slug)) + '\" aria-label="Explore package: ' + esc(t.name) + '">Explore Package</a>' +
    '</article>';
  }

  function render() {
    var list = items.filter(matches), shown = list.slice(0, limit);
    grid.innerHTML = shown.map(card).join('');
    grid.hidden = !list.length;
    empty.hidden = list.length > 0;
    more.hidden = list.length <= limit;
    if (list.length > limit) $('#tp-more-btn').textContent = 'Show more packages (' + (list.length - limit) + ' more)';
    buildPills();
    count.textContent = !items.length ? 'No travel packages are available right now.'
      : days === '' ? 'Showing all ' + plural(items.length, 'package')
      : 'Showing ' + list.length + ' of ' + plural(items.length, 'package') + ' · ' + plural(days, 'day');
  }

  function setDays(d) { days = d; limit = PAGE; render(); }

  pills.addEventListener('click', function (e) {
    var b = e.target.closest('[data-days]'); if (!b) return;
    var v = b.dataset.days === '' ? '' : +b.dataset.days;
    setDays(v === days ? '' : v);
    var again = pills.querySelector('[data-days="' + days + '"]'); if (again) again.focus();
  });
  $('[data-reset]').addEventListener('click', function () { setDays(''); var f = pills.querySelector('.tp-pill'); if (f) f.focus(); });
  $('#tp-more-btn').addEventListener('click', function () {
    var before = grid.children.length; limit += PAGE; render();
    var first = grid.children[before]; if (first) first.querySelector('.tp-btn').focus({ preventScroll: false });
  });
  /* prices follow the visitor's currency */
  document.addEventListener('luxybiz:currency-changed', render);
  document.addEventListener('luxybiz:exchange-rate-updated', render);
  if (C && C.exchangeRateReady) C.exchangeRateReady.then(render);
  render();
})();
