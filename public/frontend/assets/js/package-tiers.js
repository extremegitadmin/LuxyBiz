(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var params = window.LuxyUrl.params();
  var slug = params.get('package');
  var tour = slug && window.LuxyCatalog ? window.LuxyCatalog.get(slug) : null;
  var root = document.documentElement;
  if (tour && window.LuxyCatalog.db && !tour.db) tour = null;   /* only published admin packages */
  var CU = window.LuxyCurrency;
  function renderTierPrices() {
    if (!tour) return;
    document.querySelectorAll('[data-tier-price]').forEach(function (price) {
      var tierPrice = window.LuxyCatalog.priceForTier(tour, price.dataset.tierPrice);
      price.textContent = CU.formatUSD(tierPrice.usd);
    });
  }
  document.addEventListener('luxybiz:currency-changed', renderTierPrices);
  document.addEventListener('luxybiz:exchange-rate-updated', renderTierPrices);
  if (!tour) {
    $('#tier-grid').hidden = true;
    $('#tier-notfound').hidden = false;
    $('#tier-name').textContent = 'Package not found';
    document.title = 'Package not found | LuxyBiz';
    return;
  }
  if (tour.db) {
    if (!tour.tiers.length) { location.replace(window.LuxyUrl.to('tour-detail?package=' + encodeURIComponent(tour.slug))); return; }
    document.querySelectorAll('.tier-card').forEach(function (card, i) {
      var data = tour.tiers[i];
      if (!data) { card.hidden = true; return; }
      card.querySelector('.tier-label').textContent = data.name;
      card.querySelector('h3').textContent = data.name;
      if (data.description) card.querySelector('h3 + p').textContent = data.description;
      var points = data.highlights.length ? data.highlights : data.include.slice(0, 3);
      var list = card.querySelector('ul');
      list.textContent = '';
      points.forEach(function (text) { list.appendChild(document.createElement('li')).textContent = text; });
      card.querySelector('[data-tier]').textContent = 'Choose ' + data.name;
    });
  }
  document.title = tour.name + ' - Choose your tier | LuxyBiz';
  $('#tier-name').textContent = tour.name;
  $('#tier-summary').textContent = tour.short;
  $('#tier-hero').src = tour.hero;
  $('#tier-hero').alt = tour.heroAlt;
  $('#tier-back').href = window.LuxyUrl.to('travel-packages');
  renderTierPrices();
  document.querySelectorAll('[data-tier]').forEach(function (link) {
    link.href = window.LuxyUrl.to('tour-detail?package=' + encodeURIComponent(tour.slug) + '&tier=' + encodeURIComponent(link.dataset.tier));
  });
})();
