// TIERS DISABLED (client request): the combo Silver / Gold / Platinum tier chooser is commented out.
// Nothing loads this file any more (wellness-tiers / combo-tiers now redirect to the package page).
// The original code is kept below; remove the leading "// " to restore it.
//
// /* Combo tier chooser (Silver / Gold / Platinum), the combo twin of wellness-tiers.js.
//    Reads ?combo=<id> from js/luxy-combos.js, shows the three tiers with the combined-journey price per traveller,
//    and sends the chosen tier on to combo-package?combo=<id>&tier=<tier>. */
// (function () {
//   'use strict';
//   var $ = function (s, c) { return (c || document).querySelector(s); };
//   var params = new URLSearchParams(location.search);
//   var X = window.LuxyCombos, CU = window.LuxyCurrency;
//   var c = X ? X.get(params.get('combo') || '') : null;
//   function money(usd) {
//     var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
//     return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
//   }
//   function renderTierPrices() {
//     if (!c) return;
//     document.querySelectorAll('[data-tier-price]').forEach(function (el) {
//       el.textContent = (c.plus ? 'From ' : '') + money(X.tierUsd(c, el.dataset.tierPrice));
//     });
//   }
//   document.addEventListener('luxybiz:currency-changed', renderTierPrices);
//   document.addEventListener('luxybiz:exchange-rate-updated', renderTierPrices);
//   if (!c) {
//     $('#tier-grid').hidden = true;
//     $('#tier-notfound').hidden = false;
//     $('#tier-name').textContent = 'Package not found';
//     document.title = 'Package not found | LuxyBiz';
//     return;
//   }
//   document.title = c.name + ' - Choose your tier | LuxyBiz';
//   $('#tier-name').textContent = c.name;
//   $('#tier-summary').textContent = c.short;
//   $('#tier-hero').src = c.hero || c.img;
//   $('#tier-hero').alt = c.alt;
//   renderTierPrices();
//   document.querySelectorAll('[data-tier]').forEach(function (link) {
//     link.href = X.detailHref(c, link.dataset.tier);
//   });
// })();
