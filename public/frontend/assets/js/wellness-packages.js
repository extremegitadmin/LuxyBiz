/* Wellness Packages listing. Cards come from js/luxy-wellness.js, so a new package appears here with no change to this file.
   The "Trip length" filter works exactly like the Travel Packages page (js/travel-packages.js): one pill per trip length found
   in the data, a result count, an empty state with a reset button, and "Show more" for long lists. */
(function () {
  'use strict';
  var W = window.LuxyWellness, CU = window.LuxyCurrency, C = window.LuxyCatalog;
  var $ = function (s) { return document.querySelector(s); };
  var PAGE = 12;                                       /* cards shown at a time */
  var grid = $('#wp-grid'), count = $('#wp-count'), day = $('#day'), empty = $('#wp-empty'), more = $('#wp-more');
  var pills = $('#wp-pills'), days = '', limit = PAGE;
  if (!grid || !W) return;

  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function plural(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
  function money(usd) {
    var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
    return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
  }

  /* ---- one record per package: only derived values ---- */
  var items = W.list.filter(function (p) { return !C.inCategory || C.inCategory(p); }).map(function (p) { return { p: p, days: p.days, plus: !!p.plus }; });

  /* ---- days filter: one pill per trip length found in the data, plus "All" ---- */
  var dayList = items.map(function (i) { return i.days; }).filter(function (v, i, a) { return a.indexOf(v) === i; }).sort(function (a, b) { return a - b; });
  function countFor(d) { return d === '' ? items.length : items.filter(function (i) { return i.days === d; }).length; }
  function dayLabel(d) { return plural(d, 'day').replace(/^(\d+)/, function (m) { return m + (items.some(function (i) { return i.days === d && i.plus; }) ? '+' : ''); }); }
  function buildPills() {
    pills.innerHTML = [''].concat(dayList).map(function (d) {
      return '<button class="tp-pill" type="button" data-days="' + d + '" aria-pressed="' + (d === days) + '">' +
        (d === '' ? 'All' : dayLabel(d)) + '<small>' + countFor(d) + '</small></button>';
    }).join('');
  }
  function matches(i) { return days === '' || i.days === days; }

  function card(i) {
    var p = i.p, plus = p.plus ? '+' : '';
    return '<article class="jc tp-card" data-id="' + esc(p.id) + '">' +
      '<div class="arch zoom"><img src="' + esc(p.img) + '" alt="' + esc(p.alt) + '" loading="lazy" decoding="async">' +
      '<div class="tp-badges"><span class="tp-badge">' + esc(p.label) + '</span></div></div>' +
      '<h3>' + esc(p.name) + '</h3><p class="d">' + esc(p.short) + '</p>' +
      '<div class="jmeta"><span class="nights">' + p.days + plus + ' days / ' + p.nights + plus + ' nights</span>' +
      '<span class="tp-price">Starting from<b>' + esc(money(W.tierUsd(p))) + '</b></span></div>' +
      '<a class="btn solid tp-btn" href="' + W.detailHref(p) + '" aria-label="Explore package: ' + esc(p.name) + '">Explore Package</a></article>';
  }

  function render() {
    var list = items.filter(matches), shown = list.slice(0, limit);
    grid.innerHTML = shown.map(card).join('');
    grid.hidden = !list.length;
    empty.hidden = list.length > 0;
    more.hidden = list.length <= limit;
    if (list.length > limit) $('#wp-more-btn').textContent = 'Show more packages (' + (list.length - limit) + ' more)';
    buildPills();
    count.textContent = !items.length ? 'No wellness packages are available right now.'
      : days === '' ? 'Showing all ' + plural(items.length, 'wellness package')
      : 'Showing ' + list.length + ' of ' + plural(items.length, 'wellness package') + ' · ' + dayLabel(days);
  }

  function setDays(d) { days = d; limit = PAGE; render(); }

  pills.addEventListener('click', function (e) {
    var b = e.target.closest('[data-days]'); if (!b) return;
    var v = b.dataset.days === '' ? '' : +b.dataset.days;
    setDays(v === days ? '' : v);
    var again = pills.querySelector('[data-days="' + days + '"]'); if (again) again.focus();
  });
  $('[data-reset]').addEventListener('click', function () { setDays(''); var f = pills.querySelector('.tp-pill'); if (f) f.focus(); });
  $('#wp-more-btn').addEventListener('click', function () {
    var before = grid.children.length; limit += PAGE; render();
    var first = grid.children[before]; if (first) first.querySelector('.tp-btn').focus({ preventScroll: false });
  });

  if (day) day.innerHTML = W.sampleDay.map(function (d) { return '<li><time>' + esc(d[0]) + '</time><h3>' + esc(d[1]) + '</h3><p>' + esc(d[2]) + '</p></li>'; }).join('');
  /* prices follow the visitor's currency */
  document.addEventListener('luxybiz:currency-changed', render);
  document.addEventListener('luxybiz:exchange-rate-updated', render);
  if (C && C.exchangeRateReady) C.exchangeRateReady.then(render);
  render();
})();
