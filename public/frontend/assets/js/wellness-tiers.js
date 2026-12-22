// TIERS DISABLED (client request): the wellness Silver / Gold / Platinum tier chooser is commented out.
// Nothing loads this file any more (wellness-tiers / combo-tiers now redirect to the package page).
// The original code is kept below; remove the leading "// " to restore it.
//
// /* Wellness tier chooser (Silver / Gold / Platinum), the wellness twin of package-tiers.js.
//    Reads ?package=<id> from js/luxy-wellness.js, shows the three tiers with prices, and sends the
//    chosen tier on to the wellness package page (wellness-package?package=<id>&tier=<tier>). */
// (function () {
//   'use strict';
//   var $ = function (s, c) { return (c || document).querySelector(s); };
//   var params = new URLSearchParams(location.search);
//   var W = window.LuxyWellness, CU = window.LuxyCurrency;
//   var p = W ? W.get(params.get('package') || '') : null;
//   function money(usd) {
//     var s = CU && CU.formatUSD ? CU.formatUSD(usd) : '';
//     return s && !/unavailable/i.test(s) ? s : '$' + Math.round(usd).toLocaleString('en-US');
//   }
//   function renderTierPrices() {
//     if (!p) return;
//     document.querySelectorAll('[data-tier-price]').forEach(function (el) {
//       el.textContent = (p.plus ? 'From ' : '') + money(W.tierUsd(p, el.dataset.tierPrice));
//     });
//   }
//   document.addEventListener('luxybiz:currency-changed', renderTierPrices);
//   document.addEventListener('luxybiz:exchange-rate-updated', renderTierPrices);
//   if (!p) {
//     $('#tier-grid').hidden = true;
//     $('#tier-notfound').hidden = false;
//     $('#tier-name').textContent = 'Package not found';
//     document.title = 'Package not found | LuxyBiz';
//     return;
//   }
//   document.title = p.name + ' - Choose your tier | LuxyBiz';
//   $('#tier-name').textContent = p.name;
//   $('#tier-summary').textContent = p.short;
//   $('#tier-hero').src = p.hero || p.img;
//   $('#tier-hero').alt = p.alt;
//   renderTierPrices();
//   document.querySelectorAll('[data-tier]').forEach(function (link) {
//     link.href = 'wellness-package?package=' + encodeURIComponent(p.id) + '&tier=' + encodeURIComponent(link.dataset.tier);
//   });
// })();
