/* =========================================================
   Customizable package builder.
   - Signed-out visitors are asked to sign up or log in before opening the homepage builder.
   - Choose 1 to 6 days. Each day allows one new destination.
   - A destination ticked on an earlier day appears on every later day already ticked and READ-ONLY.
   - Checkout is a frontend-only preview until secure booking and payment are connected.
   ========================================================= */
(function () {
  'use strict';
  var S = window.LuxyStore, C = window.LuxyCatalog;
  var $ = function (s, c) { return (c || document).querySelector(s); }, $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (ch) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]; }); };
  var MAX = C.MAX_CUSTOM_DAYS || 6, DEST = C.destinations;
  var LOCK = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg>';
  var CU = window.LuxyCurrency, currency = CU.currentCurrency();
  var INSURANCE_PLANS = {
    essential: { name: 'Essential Travel Cover' },
    comprehensive: { name: 'Comprehensive Travel Cover' }
  };

  function syncDestinationPrices() {
    currency = CU.currentCurrency();
    $$('[data-usd][data-inr]').forEach(function (el) {
      var amountUsd = Number(String(el.dataset.usd).replace(/[^0-9.]/g, ''));
      el.textContent = CU.formatUSD(amountUsd);
    });
  }

  document.addEventListener('luxybiz:currency-changed', function () {
    syncDestinationPrices();
    if (app && !app.hidden) summary();
  });
  document.addEventListener('luxybiz:exchange-rate-updated', function () {
    syncDestinationPrices();
    if (app && !app.hidden) summary();
  });

  /* ---------- inline homepage builder (available to signed-in members) ---------- */
  var app = $('#cz-app');
  if (!S || (!app && !$('#customize-builder'))) return;   /* builder panel (#cz-app) is commented out for now; the shell still needs the members-only gate */
  var onPage = document.body.hasAttribute('data-custom-page');   /* the dedicated Customizable Packages page */
  if (!S.current()) {
    var gateNote = $('#cz-signin'); if (gateNote) gateNote.hidden = false;
    if ((onPage || location.hash === '#customize-builder') && window.LuxyGate) window.LuxyGate.open();
    return;
  }
  var builderShell = $('#customize-builder');
  if (builderShell) builderShell.hidden = false;
  if (onPage) { var intro = $('.custom-sec'); if (intro) intro.classList.add('is-building'); }

  var signInNote = $('.custom-note');
  if (signInNote) signInNote.hidden = true;

  if (!app) {   /* "Build your own journey" is commented out: just bring the shell into view */
    if (onPage && builderShell) {
      var toShell = function () { if (!location.hash || location.hash === '#customize-builder') builderShell.scrollIntoView({ block: 'start' }); };
      toShell();
      if (document.readyState !== 'complete') window.addEventListener('load', toShell);
    }
    return;
  }

  function setBuilderOpen(open, scrollToBuilder) {
    app.hidden = !open;
    var floatingContact = $('#float');
    if (floatingContact && !onPage) floatingContact.classList.toggle('off', open);
    var trigger = $('#cz-trigger');
    if (trigger) {
      trigger.setAttribute('aria-expanded', String(open));
      trigger.textContent = open ? 'Hide journey builder' : 'Customize Your Journey';
    }
    if (open && scrollToBuilder) {
      window.setTimeout(function () { app.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 40);
    }
  }

  $$('[data-customize]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.preventDefault();
      var open = link.id === 'cz-trigger' ? app.hidden : true;
      setBuilderOpen(open, open);
    });
  });

  /* ---------- state: how many days, and which destinations were ticked on each day ---------- */
  var state = {
    days: 3,
    tier: 'silver',
    picks: Array.apply(null, Array(MAX)).map(function () { return []; }),
    details: {},
    checkoutStep: 1,
    travellers: 2,
    children: 0,
    insurance: 'no',
    insurancePlan: '',
    contact: {}
  };      /* picks[0] is Day 1 ... */
  var draft = S.customDraft();
  if (draft && typeof draft === 'object') {
    if (Number.isInteger(draft.days) && draft.days >= 1 && draft.days <= MAX) state.days = draft.days;
    if (['silver', 'gold', 'platinum'].indexOf(draft.tier) > -1) state.tier = draft.tier;
    if (Array.isArray(draft.picks)) {
      state.picks = Array.apply(null, Array(MAX)).map(function (_, index) {
        var picks = draft.picks[index];
        if (!Array.isArray(picks)) return [];
        return picks.filter(function (id) { return typeof id === 'string' && C.destination(id); }).slice(0, 1);
      });
    }
    if (draft.details && typeof draft.details === 'object') {
      Object.keys(draft.details).forEach(function (id) {
        var destination = C.destination(id), details = draft.details[id];
        if (!destination || !details || typeof details !== 'object') return;
        var validPlaces = destination.places.map(function (place) { return place[0]; });
        state.details[id] = {
          places: Array.isArray(details.places) ? details.places.filter(function (place, index, list) { return validPlaces.indexOf(place) > -1 && list.indexOf(place) === index; }) : []
        };
      });
    }
    if (Number.isInteger(draft.checkoutStep) && draft.checkoutStep >= 1 && draft.checkoutStep <= 4) state.checkoutStep = draft.checkoutStep;
    if (Number.isInteger(draft.travellers) && draft.travellers >= 1 && draft.travellers <= 6) state.travellers = draft.travellers;
    if (Number.isInteger(draft.children) && draft.children >= 0 && draft.children <= 6) state.children = draft.children;
    if (draft.contact && typeof draft.contact === 'object') ['name', 'email', 'phone', 'month', 'notes', 'health'].forEach(function (k) { if (typeof draft.contact[k] === 'string') state.contact[k] = draft.contact[k].slice(0, 1200); });
    if (draft.insurance === 'yes') state.insurance = 'yes';
    if (state.insurance === 'yes' && (draft.insurancePlan === 'essential' || draft.insurancePlan === 'comprehensive')) state.insurancePlan = draft.insurancePlan;
    if (state.insurance === 'yes' && !state.insurancePlan) state.insurancePlan = 'essential';
  }
  function save() { S.saveCustomDraft(state); }
  function say(msg) { $('#cz-live').textContent = msg; }
  function name(id) { var d = C.destination(id); return d ? d.name : id; }
  $$('input[name="cz-tier"]').forEach(function (input) {
    input.checked = input.value === state.tier;
    input.addEventListener('change', function () {
      state.tier = input.value;
      save();
      summary();
    });
  });

  /* destinations already taken by days before this one -> { id: dayNumber } */
  function lockedBefore(dayIdx) {
    var m = {};
    for (var i = 0; i < dayIdx; i++) state.picks[i].forEach(function (id) { if (!(id in m)) m[id] = i + 1; });
    return m;
  }
  /* an earlier day always wins: drop a later pick if an earlier day now holds the same place */
  function reconcile() {
    var moved = [];
    for (var d = 1; d < MAX; d++) {
      var lk = lockedBefore(d);
      state.picks[d] = state.picks[d].filter(function (id) { if (id in lk) { moved.push(name(id) + ' (now on Day ' + lk[id] + ')'); return false; } return true; });
    }
    return moved;
  }

  /* ---------- day-count picker ---------- */
  var dwrap = $('#cz-days');
  dwrap.innerHTML = Array.apply(null, Array(MAX)).map(function (_, i) {
    var n = i + 1;
    return '<label><input type="radio" name="days" value="' + n + '"' + (n === state.days ? ' checked' : '') + '><span>' + n + '<small>' + (n === 1 ? 'day' : 'days') + '</small></span></label>';
  }).join('');
  dwrap.addEventListener('change', function (e) {
    var n = +e.target.value, lost = 0, was = state.days;
    for (var i = n; i < state.days; i++) lost += state.picks[i].length;
    state.picks = state.picks.map(function (p, i) { return i >= n ? [] : p; });
    state.days = n; save(); draw();
    say(n + (n === 1 ? ' day' : ' days') + ' selected.' + (lost ? ' ' + lost + ' destination' + (lost === 1 ? '' : 's') + ' from the removed days were cleared.' : ''));
    if (lost) $('#notice').innerHTML = '<div class="banner warn" role="status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg><div>' + (was - n === 1 ? 'Day ' + was + ' was' : 'Days ' + (n + 1) + ' to ' + was + ' were') + ' removed along with ' + (lost === 1 ? 'its destination' : 'their destinations') + '.</div></div>';
    else $('#notice').innerHTML = '';
  });

  /* ---------- the day cards ---------- */
  function dayHTML(i) {
    var lk = lockedBefore(i), mine = state.picks[i], dayNo = i + 1;
    var chosenNow = mine.length;
    var opts = DEST.map(function (d) {
      var locked = d.id in lk, on = mine.indexOf(d.id) > -1, id = 'd' + dayNo + '-' + d.id;
      if (locked) {
        return '<label class="cz-opt locked" for="' + id + '" title="Chosen on Day ' + lk[d.id] + '. It stays ticked and cannot be changed here.">' +
          '<input type="checkbox" id="' + id + '" checked disabled aria-describedby="' + id + '-n"><span><b>' + esc(d.name) + '</b><span class="rg">' + esc(d.region) + '</span><small>' + esc(d.blurb) + '</small>' +
          '<span class="lk" id="' + id + '-n">' + LOCK + 'Chosen on Day ' + lk[d.id] + ' (read-only)</span></span></label>';
      }
      return '<label class="cz-opt' + (on ? ' on' : '') + '" for="' + id + '"><input type="checkbox" id="' + id + '" data-day="' + i + '" value="' + d.id + '"' + (on ? ' checked' : '') + '>' +
        '<span><b>' + esc(d.name) + '</b><span class="rg">' + esc(d.region) + '</span><small>' + esc(d.blurb) + '</small></span></label>';
    }).join('');
    var carried = Object.keys(lk).length;
    return '<fieldset class="cz-day" id="day-' + dayNo + '"><legend><div class="cz-dh"><h2>Day ' + dayNo + '</h2><span class="cnt' + (chosenNow ? '' : ' zero') + '">' + (chosenNow ? chosenNow + ' chosen' : 'Choose at least one') + '</span></div></legend>' +
      '<p class="cz-hint">' + (dayNo === 1 ? 'Where would you like to go on your first day? Choose one place.'
        : carried ? 'Places you chose on earlier days stay ticked and locked. Choose one new place for this day.' : 'Choose one place for this day.') + '</p>' +
      '<div class="cz-opts">' + opts + '</div>' +
      '</fieldset>';
  }
  function draw() {
    $('#cz-daylist').innerHTML = Array.apply(null, Array(state.days)).map(function (_, i) { return dayHTML(i); }).join('');
    summary();
  }
  $('#cz-daylist').addEventListener('change', function (e) {
    var cb = e.target; if (!cb.matches('input[type=checkbox][data-day]')) return;
    var i = +cb.dataset.day, id = cb.value, list = state.picks[i], replaced = cb.checked && list.length && list[0] !== id ? list[0] : null;
    if (cb.checked) state.picks[i] = [id];
    else state.picks[i] = [];
    var moved = reconcile(); save();
    var focusId = cb.id; draw(); var again = document.getElementById(focusId); if (again) again.focus();
    say(name(id) + (cb.checked ? (replaced ? ' replaced ' + name(replaced) : ' selected') + ' for Day ' + (i + 1) + '.' : ' removed from Day ' + (i + 1) + '.'));
    $('#notice').innerHTML = moved.length ? '<div class="banner warn" role="status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg><div>Moved to the earlier day: ' + esc(moved.join(', ')) + '. A place can only be chosen once, on the first day you pick it.</div></div>' : '';
    if (cb.checked) openDestinationDialog(id);
  });

  /* ---------- destination experiences popup ---------- */
  function openDestinationDialog(destinationId) {
    var destination = C.destination(destinationId);
    if (!destination) return;
    syncDestinationPrices();
    var saved = state.details[destinationId] || { places: [] };
    var dlg = document.getElementById('dest-dialog');
    if (!dlg) {
      dlg = document.createElement('dialog');
      dlg.id = 'dest-dialog';
      dlg.className = 'dest-dialog';
      document.body.appendChild(dlg);
    }
    dlg.innerHTML =
      '<div class="dest-dialog-in">' +
        '<div class="dest-dialog-head"><h2 id="dest-dialog-title">' + esc(destination.name) + '</h2><button type="button" class="dest-dialog-close" aria-label="Close">&times;</button></div>' +
        '<p class="help">' + esc(destination.blurb) + '</p>' +
        '<h3>Places to visit</h3><div class="dest-place-grid">' +
        destination.places.map(function (place, index) {
          var checked = saved.places.indexOf(place[0]) > -1;
          var id = 'dest-place-' + destinationId + '-' + index;
          return '<label class="dest-place" for="' + id + '"><input type="checkbox" id="' + id + '" value="' + esc(place[0]) + '" data-usd-price="' + Number(place[2].replace(/[^0-9.]/g, '')) + '" data-inr-price="' + Number(place[1].replace(/[^0-9.]/g, '')) + '"' + (checked ? ' checked' : '') + '><b>' + esc(place[0]) + '</b><span data-usd="' + esc(place[2]) + '" data-inr="' + esc(place[1]) + '">' + esc(currency === 'inr' ? place[1] : place[2]) + '</span></label>';
        }).join('') +
        '</div><div class="dest-total"><span>Experience total per traveller</span><b id="dest-total">₹0</b></div><div class="dest-dialog-actions"><button type="button" class="btn solid dest-dialog-save">Save experiences</button></div>' +
      '</div>';
    dlg.dataset.destinationId = destinationId;
    function updateTotal() {
      syncDestinationPrices();
      var total = 0;
      dlg.querySelectorAll('.dest-place input:checked').forEach(function (input) {
        total += +input.dataset.usdPrice || 0;
      });
      $('#dest-total').textContent = CU.formatUSD(total);
      updateGrandTotal();
    }
    dlg.onchange = updateTotal;
    dlg.onclose = updateGrandTotal;
    updateTotal();
    $('.dest-dialog-close', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    $('.dest-dialog-save', dlg).addEventListener('click', function () {
      state.details[destinationId] = {
        places: Array.apply(null, dlg.querySelectorAll('.dest-place input:checked')).map(function (x) { return x.value; })
      };
      save(); summary();
      dlg.close();
      say(destination.name + ' experiences saved.');
    });
    if (dlg.showModal) dlg.showModal();
    else dlg.setAttribute('open', '');
  }

  /* ---------- summary panel + steps ---------- */
  function complete() { for (var i = 0; i < state.days; i++) if (!state.picks[i].length) return false; return true; }
  function formatPrice(value) {
    if (value === null || !Number.isFinite(value)) return 'Rate unavailable';
    return CU.formatUSD(value);
  }
  function selectedInsurancePlan() {
    return state.insurance === 'yes' && state.insurancePlan ? INSURANCE_PLANS[state.insurancePlan] || null : null;
  }
  function updateGrandTotal() {
    /* the destination dialog's unsaved ticks count towards the live total while it is open */
    var details = state.details, dialog = document.getElementById('dest-dialog');
    if (dialog && dialog.dataset.destinationId && (dialog.open || dialog.hasAttribute('open'))) {
      details = Object.assign({}, state.details);
      details[dialog.dataset.destinationId] = {
        places: Array.apply(null, dialog.querySelectorAll('.dest-place input:checked')).map(function (input) { return input.value; })
      };
    }
    var packageTotalPerGuest = C.customPerGuestUsd(state.tier, state.picks.slice(0, state.days), details);
    var adultCount = state.travellers || 1;
    var childCount = state.children || 0;
    var plan = selectedInsurancePlan();
    var packageTotal = packageTotalPerGuest * adultCount;
    $('#cz-package-subtotal').textContent = formatPrice(packageTotal);
    $('#cz-grand-total').textContent = formatPrice(packageTotal);
    $('#cz-grand-total-note').textContent = 'Indicative pre-tax estimate for ' + adultCount + (adultCount === 1 ? ' adult' : ' adults') +
      (childCount ? '; ' + childCount + (childCount === 1 ? ' child is' : ' children are') + ' free' : '') + '.';
  }
  function summary() {
    var total = 0, filled = 0;
    $('#cz-sum').innerHTML = Array.apply(null, Array(state.days)).map(function (_, i) {
      var p = state.picks[i]; total += p.length; if (p.length) filled++;
      return p.length ? '<li><b>Day ' + (i + 1) + '</b>' + p.map(function (id) { return '<span>' + esc(name(id)) + '</span>'; }).join('') + '</li>'
                      : '<li class="empty"><b>Day ' + (i + 1) + '</b>Nothing chosen yet</li>';
    }).join('');
    var hasPricedSelection = total > 0;
    $('.cz-grid').classList.toggle('has-selections', hasPricedSelection);
    $('#sm-count').textContent = total ? total + (total === 1 ? ' destination' : ' destinations') + ' over ' + state.days + (state.days === 1 ? ' day' : ' days') + '.' : 'No destinations chosen yet.';
    var ok = complete();
    $('#cz-next').disabled = !ok;
    $('#cz-next').textContent = ok ? 'Send enquiry' : 'Choose a place for each day';
    $('#st-1').className = 'done'; $('#st-2').className = ok ? 'done' : 'on'; $('#st-3').className = ok ? 'on' : '';
    updateGrandTotal();
  }
  /* the sticky summary button reveals the enquiry form (no booking page); the admin team follows up */
  var enq = $('#cz-enquiry');
  if (enq && window.LuxyEnquiry) {
    $('#cz-enq-slot').innerHTML = window.LuxyEnquiry.formHTML('cz-enq');
    window.LuxyEnquiry.bind('cz-enq', 'custom-build', function () {
      if (!complete()) return null;
      return {
        tier: state.tier, days: state.days, currency: currency,
        estimateUsd: C.customPerGuestUsd(state.tier, state.picks.slice(0, state.days), state.details),
        route: Array.apply(null, Array(state.days)).map(function (_, i) {
          return { day: i + 1, destinations: state.picks[i].map(name), experiences: state.picks[i].reduce(function (all, id) { return all.concat((state.details[id] && state.details[id].places) || []); }, []) };
        })
      };
    });
  }
  $('#cz-next').addEventListener('click', function () {
    if (!complete() || !enq) return;
    save();
    enq.hidden = false;
    enq.scrollIntoView({ behavior: 'smooth', block: 'center' });
    var f = $('#cz-enq-name'); if (f && !f.value) f.focus({ preventScroll: true });
  });
  $('#cz-reset').addEventListener('click', function () {
    if (!confirm('Clear your route and start again?')) return;
    state.days = 3;
    state.tier = 'silver';
    state.picks = Array.apply(null, Array(MAX)).map(function () { return []; });
    state.details = {};
    state.checkoutStep = 1;
    state.travellers = 2;
    state.children = 0;
    state.insurance = 'no';
    state.insurancePlan = '';
    state.contact = {};
    $$('input[name="days"]').forEach(function (input) { input.checked = +input.value === state.days; });
    $$('input[name="cz-tier"]').forEach(function (input) { input.checked = input.value === state.tier; });
    S.clearCustomDraft(); $('#notice').innerHTML = ''; draw(); say('Route cleared.');
  });

  reconcile(); draw();
  C.exchangeRateReady.then(function () {
    syncDestinationPrices();
    if (!app.hidden) summary();
  });
  if (onPage) {
    setBuilderOpen(true, false);
    /* bring the builder into view; repeat once the page has finished loading, because images above it shift the layout */
    var toBuilder = function () { if (!location.hash || location.hash === '#customize-builder') (builderShell || app).scrollIntoView({ block: 'start' }); };
    toBuilder();
    if (document.readyState !== 'complete') window.addEventListener('load', toBuilder);
  }
  else if (location.hash === '#customize-builder') setBuilderOpen(true, true);
})();
