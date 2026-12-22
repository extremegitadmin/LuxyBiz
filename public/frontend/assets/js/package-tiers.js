(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var params = new URLSearchParams(location.search);
  var slug = params.get('package');
  var tour = slug && window.LuxyCatalog ? window.LuxyCatalog.get(slug) : null;
  var root = document.documentElement;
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
  document.title = tour.name + ' - Choose your tier | LuxyBiz';
  $('#tier-name').textContent = tour.name;
  $('#tier-summary').textContent = tour.short;
  $('#tier-hero').src = tour.hero;
  $('#tier-hero').alt = tour.heroAlt;
  $('#tier-back').href = 'travel-packages';
  renderTierPrices();
  document.querySelectorAll('[data-tier]').forEach(function (link) {
    link.href = 'tour-detail?package=' + encodeURIComponent(tour.slug) + '&tier=' + encodeURIComponent(link.dataset.tier);
  });
})();
