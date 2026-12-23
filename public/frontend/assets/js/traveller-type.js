/* =========================================================================
   Traveller type: Single / Couple / Family / Group.
   One place defines the rules, so the package widget and every booking form
   stay in step. To change a limit, edit TYPES below.
     fixed : the number of adults is set by the type (no adults / children boxes)
     min / max : travellers allowed in total (adults + children)
   ========================================================================= */
(function () {
  'use strict';
  var ICON = {
    single: '<circle cx="12" cy="8" r="3.4"/><path d="M5.5 20c.6-3.7 3.2-5.6 6.5-5.6s5.9 1.9 6.5 5.6"/>',
    couple: '<circle cx="8.5" cy="8.5" r="3"/><circle cx="16.5" cy="8.5" r="3"/><path d="M2.5 19.5c.5-3.2 2.7-4.9 6-4.9s5.5 1.7 6 4.9M12.8 14.9c.9-.3 1.8-.4 2.7-.4 3.3 0 5.5 1.7 6 4.9"/>',
    family: '<circle cx="8" cy="7.5" r="3"/><circle cx="17" cy="11.5" r="2.2"/><path d="M2.5 20c.4-3.4 2.5-5.3 5.5-5.3s5.1 1.9 5.5 5.3M14 20c.2-2.4 1.4-3.8 3-3.8s2.8 1.4 3 3.8"/>',
    group: '<circle cx="12" cy="7" r="2.8"/><circle cx="5.5" cy="10" r="2.3"/><circle cx="18.5" cy="10" r="2.3"/><path d="M7.5 19.5c.3-3.1 2.1-4.8 4.5-4.8s4.2 1.7 4.5 4.8M1.5 19c.2-2.4 1.5-3.8 3.4-3.8M22.5 19c-.2-2.4-1.5-3.8-3.4-3.8"/>'
  };
  var TYPES = [
    { key: 'single', label: 'Single', short: '1 traveller', min: 1, max: 1, fixed: 1,
      note: 'Single: 1 adult traveller only, at the full package price. The number of travellers is set for you.' },
    { key: 'couple', label: 'Couple', short: '2 adults', min: 2, max: 2, fixed: 2,
      note: 'Couple: 2 adults only, priced at the adult package price x 2. The number of travellers is set for you.' },
    { key: 'family', label: 'Family', short: '3 to 4 travellers', min: 3, max: 4,
      note: 'Family: 3 to 4 travellers in total, adults and children together. Pricing: each adult pays the full package price. Children under 6 are complimentary (hotel charges may apply), and children 6 to 12 get 30% off. Anyone aged 13 or over is booked as an adult.' },
    { key: 'group', label: 'Group', short: 'Up to 6 travellers', min: 3, max: 6, support: true,
      note: 'Group: up to 6 travellers in total, adults and children together, priced per traveller by age (children under 6 complimentary, 6 to 12 get 30% off; 13 and over are booked as adults). For more than 6 travellers, please ' }
  ];
  var BY = {}; TYPES.forEach(function (t) { BY[t.key] = t; });
  var uid = 0;

  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function get(key) { return BY[key] || null; }
  function valid(key) { return !!BY[key]; }
  function noteHTML(key) {
    var t = BY[key];
    if (!t) return 'Choose who is travelling. The number of travellers allowed depends on the type you pick.';
    return esc(t.note) + (t.support ? '<a href="' + (window.LUXY_DB ? window.LUXY_DB.base + '/' : '') + 'contact">contact customer support</a>.' : '');
  }
  /* what a type means for the counts: returns an error message, or '' when the counts are allowed */
  function check(key, adults, children) {
    var t = BY[key]; if (!t) return 'Choose who is travelling.';
    var total = adults + children;
    if (t.fixed) return adults === t.fixed && !children ? '' : t.label + ' bookings are for ' + t.short + '.';
    if (total < t.min || total > t.max) return t.label + ' bookings are for ' + t.short.toLowerCase() + ' in total.';
    return '';
  }
  function label(key) { return BY[key] ? BY[key].label : ''; }

  /* draws the picker: a radio group styled as tiles, so it works with keyboard, touch and screen readers */
  function render(container, opts) {
    opts = opts || {};
    var name = opts.name || ('tt-' + (++uid));
    container.innerHTML = '';
    container.classList.add('tt');
    container.setAttribute('role', 'radiogroup');
    if (opts.labelledby) container.setAttribute('aria-labelledby', opts.labelledby);
    container.innerHTML = TYPES.map(function (t) {
      return '<label class="tt-opt"><input type="radio" name="' + name + '" value="' + t.key + '"' + (opts.value === t.key ? ' checked' : '') + '>' +
        '<span class="tt-card"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' + ICON[t.key] + '</svg>' +
        '<span class="tt-txt"><b>' + t.label + '</b><small>' + t.short + '</small></span></span></label>';
    }).join('');
    container.addEventListener('change', function (e) {
      if (e.target && e.target.name === name && opts.onChange) opts.onChange(e.target.value);
    });
    return {
      value: function () { var c = container.querySelector('input:checked'); return c ? c.value : ''; },
      set: function (key) { var i = container.querySelector('input[value="' + key + '"]'); if (i) i.checked = true; },
      first: function () { return container.querySelector('input'); }
    };
  }
  window.LuxyTravellerType = { TYPES: TYPES, get: get, valid: valid, label: label, noteHTML: noteHTML, check: check, render: render };
})();
