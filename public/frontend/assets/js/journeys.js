/* Journeys page: one listing of every existing journey. Nothing is duplicated here.
   - Travel packages come from LuxyCatalog and open the existing package page (package-tiers).
   - Wellness programs and the Wellness Retreat come from LuxyWellness and open the existing wellness package page.
   - Travel + Wellness opens the existing combo selector page.
   Filters, counts and cards are derived from that data, so new packages appear automatically. */
(function () {
  'use strict';
  var C = window.LuxyCatalog, W = window.LuxyWellness;
  var grid = document.getElementById('jr-grid'), chipsEl = document.getElementById('jr-chips'), count = document.getElementById('jr-count');
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

  var CATS = [
    ['all', 'All journeys'], ['highlands', 'Highlands'], ['coast', 'Coast'], ['backwaters', 'Backwaters'],
    ['culture', 'Cultural Experiences'], ['wellness', 'Wellness & Ayurveda'], ['combo', 'Travel + Wellness']
  ];
  var LABEL = {}; CATS.forEach(function (c) { LABEL[c[0]] = c[1]; });

  var items = [];
  /* travel packages (the catalog's wellness retreat is listed once, from the wellness data) */
  (C.order || []).map(function (s) { return C.get(s); }).forEach(function (t) {
    if (!t || t.cats.split(' ').indexOf('wellness') > -1) return;
    items.push({ cats: t.cats.split(' '), img: t.card, alt: t.heroAlt || t.name, name: t.name, short: t.short,
      dur: (t.nights + 1) + ' days / ' + t.nights + ' nights', href: window.LuxyUrl.to('package-tiers?package=' + encodeURIComponent(t.slug)) });
  });
  /* Ayurveda programs + retreat */
  (W ? W.list : []).forEach(function (p) {
    var plus = p.plus ? '+' : '';
    items.push({ cats: ['wellness'], img: p.img, alt: p.alt, name: p.name, short: p.short,
      dur: p.days + plus + ' days / ' + p.nights + plus + ' nights', href: W.href(p) });
  });
  /* Travel + Wellness: the existing combo selector */
  items.push({ cats: ['combo'], img: 'frontend/assets/images/wellness.webp', alt: 'Yoga on a deck overlooking a lake', name: 'Travel + Wellness Combo', short: 'Pair any Kerala journey with a 3 to 14+ day Ayurveda program and see one bundled estimate.',
    dur: 'Travel days + 3 to 14 Ayurveda days', href: 'travel-wellness-combos' });

  var current = 'all';
  var q = new URLSearchParams(location.search).get('category');
  if (q && LABEL[q]) current = q;

  function nOf(key) { return key === 'all' ? items.length : items.filter(function (i) { return i.cats.indexOf(key) > -1; }).length; }
  function chips() {
    chipsEl.innerHTML = CATS.filter(function (c) { return nOf(c[0]) > 0; }).map(function (c) {
      return '<button class="chip" type="button" data-f="' + c[0] + '" aria-pressed="' + (c[0] === current) + '">' + esc(c[1]) + ' <small>' + nOf(c[0]) + '</small></button>';
    }).join('');
  }
  function card(i) {
    var shown = [current !== 'all' && i.cats.indexOf(current) > -1 ? current : i.cats[0]];
    return '<article class="jc tp-card">' +
      '<div class="arch zoom"><img src="' + esc(i.img) + '" alt="' + esc(i.alt) + '" loading="lazy" decoding="async">' +
      '<div class="tp-badges">' + shown.map(function (c) { return '<span class="tp-badge">' + esc(LABEL[c]) + '</span>'; }).join('') + '</div></div>' +
      '<h3>' + esc(i.name) + '</h3><p class="d">' + esc(i.short) + '</p>' +
      '<div class="jmeta"><span class="nights">' + esc(i.dur) + '</span></div>' +
      '<a class="btn solid tp-btn" href="' + esc(i.href) + '" aria-label="Explore journey: ' + esc(i.name) + '">Explore Journey</a></article>';
  }
  function render() {
    var list = items.filter(function (i) { return current === 'all' || i.cats.indexOf(current) > -1; });
    grid.innerHTML = list.map(card).join('');
    count.textContent = current === 'all' ? 'Showing all ' + list.length + ' journeys' : 'Showing ' + list.length + (list.length === 1 ? ' journey' : ' journeys') + ' in ' + LABEL[current];
    [].forEach.call(chipsEl.children, function (b) { b.setAttribute('aria-pressed', b.dataset.f === current); });
  }
  chipsEl.addEventListener('click', function (e) {
    var b = e.target.closest('[data-f]'); if (!b) return;
    current = b.dataset.f; render();
    if (history.replaceState) history.replaceState(null, '', current === 'all' ? location.pathname : '?category=' + current);
  });
  chips(); render();
})();
