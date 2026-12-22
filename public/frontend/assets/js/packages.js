/* Packages landing page: fills the card details from the shared catalog (js/luxy-catalog.js),
   so counts and "from" prices can never drift from the real package data. */
(function () {
  'use strict';
  var C = window.LuxyCatalog, CU = window.LuxyCurrency;
  var travel = document.querySelector('[data-pkg-meta="travel"]');
  var combos = document.querySelector('[data-pkg-meta="combos"]');
  if (!C || !C.order || !C.order.length) return;

  function render() {
    var tours = C.order.map(C.get).filter(Boolean);
    var n = tours.length;
    var from = Math.min.apply(null, tours.map(function (t) { return C.priceForTier(t, 'silver').usd; }));
    /* show a price only when the daily exchange rate is available (formatUSD answers "... rate unavailable" otherwise) */
    var shown = CU && CU.formatUSD && isFinite(from) ? CU.formatUSD(from) : '';
    var price = shown && !/unavailable/i.test(shown) ? ' · from ' + shown : '';
    if (travel) travel.textContent = n + (n === 1 ? ' journey' : ' journeys') + ' across Kerala' + price;
    if (combos) combos.textContent = 'Any of our ' + n + ' journeys, with a 3 to 14+ day programme';
  }
  render();
  if (C.exchangeRateReady) C.exchangeRateReady.then(render);
  document.addEventListener('luxybiz:currency-changed', render);
  document.addEventListener('luxybiz:exchange-rate-updated', render);
})();
