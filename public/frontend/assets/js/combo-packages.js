/* Travel + Wellness Combos listing. Cards come from js/luxy-combos.js, so a new combo appears here with no change to this file.
   Same card and the same "Trip length" filter as the Travel Packages page (js/travel-packages.js); Explore Package opens the combo page. */
(function () {
  'use strict';
  var X = window.LuxyCombos, CU = window.LuxyCurrency, C = window.LuxyCatalog;
  var $ = function (s) { return document.querySelector(s); };
  var PAGE = 12;                                       /* cards shown at a time */
  var grid = $('#cp-grid'), count = $('#cp-count'), empty = $('#cp-empty'), more = $('#cp-more');
  var pills = $('#cp-pills'), days = '', limit = PAGE;
  if (!grid || !X) return;

  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function plural(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
  function money(usd) {
    var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
    return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
  }

  /* ---- one record per combo: only derived values ---- */
  var items = X.list.filter(function (c) { return !C.inCategory || C.inCategory(c); }).map(function (c) { return { c: c, days: c.days, plus: !!c.plus }; });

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
    var c = i.c, plus = c.plus ? '+' : '';
    return '<article class="jc tp-card" data-id="' + esc(c.id) + '">' +
      '<div class="arch zoom"><img src="' + esc(c.img) + '" alt="' + esc(c.alt) + '" loading="lazy" decoding="async">' +
      '<div class="tp-badges"><span class="tp-badge">' + esc(c.label) + '</span></div></div>' +
      '<h3>' + esc(c.name) + '</h3><p class="d">' + esc(c.short) + '</p>' +
      '<div class="jmeta"><span class="nights">' + c.days + plus + ' days / ' + c.nights + plus + ' nights</span>' +
      '<span class="tp-price">Starting from<b>' + esc(money(X.tierUsd(c))) + '</b></span></div>' +
      '<a class="btn solid tp-btn" href="' + X.href(c) + '" aria-label="Explore package: ' + esc(c.name) + '">Explore Package</a></article>';
  }

  function render() {
    var list = items.filter(matches), shown = list.slice(0, limit);
    grid.innerHTML = shown.map(card).join('');
    grid.hidden = !list.length;
    empty.hidden = list.length > 0;
    more.hidden = list.length <= limit;
    if (list.length > limit) $('#cp-more-btn').textContent = 'Show more packages (' + (list.length - limit) + ' more)';
    buildPills();
    count.textContent = !items.length ? 'No combo packages are available right now.'
      : days === '' ? 'Showing all ' + plural(items.length, 'combo package')
      : 'Showing ' + list.length + ' of ' + plural(items.length, 'combo package') + ' · ' + dayLabel(days);
  }

  function setDays(d) { days = d; limit = PAGE; render(); }

  pills.addEventListener('click', function (e) {
    var b = e.target.closest('[data-days]'); if (!b) return;
    var v = b.dataset.days === '' ? '' : +b.dataset.days;
    setDays(v === days ? '' : v);
    var again = pills.querySelector('[data-days="' + days + '"]'); if (again) again.focus();
  });
  $('[data-reset]').addEventListener('click', function () { setDays(''); var f = pills.querySelector('.tp-pill'); if (f) f.focus(); });
  $('#cp-more-btn').addEventListener('click', function () {
    var before = grid.children.length; limit += PAGE; render();
    var first = grid.children[before]; if (first) first.querySelector('.tp-btn').focus({ preventScroll: false });
  });
  /* prices follow the visitor's currency */
  document.addEventListener('luxybiz:currency-changed', render);
  document.addEventListener('luxybiz:exchange-rate-updated', render);
  if (C && C.exchangeRateReady) C.exchangeRateReady.then(render);
  render();
})();
