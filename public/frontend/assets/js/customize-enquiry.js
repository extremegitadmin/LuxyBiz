/* =========================================================
   Customisation enquiries (no booking, no payment).
   - window.LuxyEnquiry: shared enquiry form used by BOTH customise options.
   - "Customise a travel package" option: pick any catalog package, skip stops, change days per stop, add extra days.
   LuxyEnquiry.send() posts to the server; a copy is also kept in this browser (key luxy.enquiries).
   ========================================================= */
(function () {
  'use strict';
  var S = window.LuxyStore;
  var $ = function (s, c) { return (c || document).querySelector(s); }, $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (ch) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]; }); };
  var KEY = 'luxy.enquiries';

  var E = window.LuxyEnquiry = {
    /* record: { type:'custom-build'|'package-customise', summary:{...}, contact:{name,email,phone,month,notes} } */
    send: function (record) {
      var api = window.LUXY_ENQUIRY || {}, c = record.contact;
      record.createdAt = new Date().toISOString();
      return fetch(api.url, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': api.token },
        body: JSON.stringify({ name: c.name, email: c.email, phone: c.phone, month: c.month, notes: c.notes, summary: record.summary })
      }).then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      }).then(function (saved) {
        record.ref = saved.ref;
        try {
          var list = JSON.parse(localStorage.getItem(KEY) || '[]'); list.push(record);
          localStorage.setItem(KEY, JSON.stringify(list));
        } catch (e) {}
        return record;
      });
    },
    formHTML: function (p) {
      return '<form class="cz-enq-form" id="' + p + '-form" novalidate>' +
        '<div class="row2"><div class="fld"><label for="' + p + '-name">Full name</label><input id="' + p + '-name" autocomplete="name" required><span class="err" data-err="name"></span></div>' +
        '<div class="fld"><label for="' + p + '-email">Email</label><input id="' + p + '-email" type="email" autocomplete="email" required><span class="err" data-err="email"></span></div></div>' +
        '<div class="row2"><div class="fld"><label for="' + p + '-phone">Phone / WhatsApp</label><input id="' + p + '-phone" type="tel" autocomplete="tel" required><span class="err" data-err="phone"></span></div>' +
        '<div class="fld"><label for="' + p + '-month">Preferred travel month <span class="opt">(optional)</span></label><input id="' + p + '-month" type="month"></div></div>' +
        '<div class="fld"><label for="' + p + '-notes">Anything else we should know? <span class="opt">(optional)</span></label><textarea id="' + p + '-notes" rows="3" placeholder="Special occasions, pace, mobility needs, food preferences…"></textarea></div>' +
        '<button class="btn solid" type="submit">Send enquiry</button><p class="err" data-err="send" role="alert"></p>' +
        '<p class="help">No payment or booking is made. Our team reviews your requirements and contacts you with a tailored plan and quote.</p>' +
        '</form><div class="cz-enq-done" role="status" tabindex="-1" hidden></div>';
    },
    /* wire a form; getSummary() returns the object to store, or null (and shows its own message) if not ready */
    bind: function (p, type, getSummary, onSent) {
      var form = $('#' + p + '-form'); if (!form) return;
      var cur = S && S.current && S.current();
      if (cur) {
        $('#' + p + '-name').value = cur.name || cur.fullName || ((cur.firstName || '') + ' ' + (cur.lastName || '')).trim();
        $('#' + p + '-email').value = cur.email || '';
        $('#' + p + '-phone').value = cur.phone || '';
      }
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var f = { name: $('#' + p + '-name'), email: $('#' + p + '-email'), phone: $('#' + p + '-phone') }, ok = true, first = null;
        function bad(k, m) { $('[data-err=' + k + ']', form).textContent = m; f[k].setAttribute('aria-invalid', 'true'); ok = false; first = first || f[k]; }
        ['name', 'email', 'phone'].forEach(function (k) { $('[data-err=' + k + ']', form).textContent = ''; f[k].removeAttribute('aria-invalid'); });
        if (!f.name.value.trim()) bad('name', 'Please enter your name.');
        if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(f.email.value.trim())) bad('email', 'Please enter a valid email address.');
        if (!/^[+0-9][0-9\s()+-]{6,19}$/.test(f.phone.value.trim())) bad('phone', 'Please enter a valid phone number.');
        if (!ok) { first.focus(); return; }
        var summary = getSummary(); if (!summary) return;
        var btn = $('button[type=submit]', form), fail = $('[data-err=send]', form);
        if (btn.disabled) return;
        btn.disabled = true; fail.textContent = '';
        E.send({
          type: type, summary: summary, userId: cur && (cur.id || cur.email) || '',
          contact: { name: f.name.value.trim(), email: f.email.value.trim(), phone: f.phone.value.trim(), month: $('#' + p + '-month').value, notes: $('#' + p + '-notes').value.trim().slice(0, 2000) }
        }).then(function (rec) {
        btn.disabled = false;
        var done = form.nextElementSibling;
        done.innerHTML = '<h3>Thank you, ' + esc(rec.contact.name.split(' ')[0]) + '. Your enquiry has been sent.</h3><p>Reference <b>' + rec.ref + '</b>. Our team will review your customised requirements and contact you on ' + esc(rec.contact.email) + ' or ' + esc(rec.contact.phone) + '.</p>' +
          '<button type="button" class="btn" data-again>Make another enquiry</button>';
        form.hidden = true; done.hidden = false; done.focus();
        $('[data-again]', done).addEventListener('click', function () { form.hidden = false; done.hidden = true; if (onSent) onSent(rec, true); });
        if (onSent) onSent(rec, false);
        }).catch(function () {
          btn.disabled = false;
          fail.textContent = 'Your enquiry could not be sent. Please refresh the page or try again in a minute.';
        });
      });
    }
  };

  /* ---------- "Customise a travel package" option ---------- */
  var app = $('#pk-app'); if (!app || !S) return;
  if (!S.current()) return;     /* same members-only gate as the builder (customize.js opens the sign-in pop-up) */
  var shell = $('#customize-builder');
  /* mode tabs: Customise a travel package / Build your own journey */
  var tabs = $$('.cz-modes [role=tab]');
  function setMode(m) {
    shell.dataset.mode = m;
    tabs.forEach(function (t) { var on = t.dataset.mode === m; t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; });
    try { sessionStorage.setItem('luxy.czMode', m); } catch (e) {}
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { setMode(t.dataset.mode); });
    t.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      var n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length]; n.focus(); setMode(n.dataset.mode);
    });
  });
  var saved = null; try { saved = sessionStorage.getItem('luxy.czMode'); } catch (e) {}
  /* "Build your own journey" is commented out for now, so always open on the package option */
  /* setMode(saved === 'build' || location.hash === '#build' ? 'build' : 'pkg'); */
  setMode('pkg');
  var MAXSTAY = 3, MAXEXTRA = 5;
  var pk = null;   /* { slug, days:[{skip:false, stay:1, off:{evIndex:true}}], extra:0, extraNote:'' } */

  var list = window.LUXY_CUSTOMIZE || [];   /* from the admin Customize module */
  function get(slug) { return list.filter(function (t) { return t.slug === slug; })[0] || null; }
  $('#pk-grid').innerHTML = list.map(function (t) {
    return '<button type="button" class="pk-card" data-slug="' + t.slug + '" aria-pressed="false">' +
      '<span class="pk-img"><img src="' + esc(t.card) + '" alt="" loading="lazy" onerror="this.remove()"></span>' +
      '<span class="pk-body"><b>' + esc(t.name) + '</b><span class="pk-dest">' + esc(t.dest) + '</span>' +
      '<small>' + esc(t.short) + '</small>' + (t.length ? '<span class="pk-meta">' + t.length + (t.length === 1 ? ' day · ' : ' days · ') + (t.length - 1) + (t.length === 2 ? ' night' : ' nights') + '</span>' : '') + '</span></button>';
  }).join('') || '<p class="help">No packages are available right now.</p>';

  function pkg() { return pk && get(pk.slug); }
  function totalDays() {
    var n = 0; pk.days.forEach(function (d) { if (!d.skip) n += d.stay; }); return n + pk.extra;
  }
  function skippedCount() {
    var n = 0, t = pkg();
    pk.days.forEach(function (d, i) { if (d.skip) n += t.days[i].ev.length; else n += Object.keys(d.off).length; });
    return n;
  }
  function choose(slug) {
    var t = get(slug); if (!t) return;
    $$('.pk-card', app).forEach(function (b) { var on = b.dataset.slug === slug; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
    $('#pk-none').hidden = t.custom;
    if (!t.custom) {   /* nothing to customise: show the message only */
      pk = null; $('#pk-edit').hidden = true;
      $('#pk-none-name').textContent = t.name;
      $('#pk-none').scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }
    pk = { slug: slug, days: t.days.map(function () { return { skip: false, stay: 1, off: {} }; }), extra: 0, extraNote: '' };
    $('#pk-extra-note').value = '';
    $('#pk-edit').hidden = false; $('#pk-edit-title').textContent = t.name;
    drawDays(); $('#pk-edit').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  $('#pk-grid').addEventListener('click', function (e) { var b = e.target.closest('.pk-card'); if (b) choose(b.dataset.slug); });

  function stepper(id, val, min, max, label) {
    return '<div class="pk-step" role="group" aria-label="' + esc(label) + '"><button type="button" data-act="dec" data-for="' + id + '" aria-label="Fewer"' + (val <= min ? ' disabled' : '') + '>&minus;</button>' +
      '<output aria-live="polite">' + val + '</output><button type="button" data-act="inc" data-for="' + id + '" aria-label="More"' + (val >= max ? ' disabled' : '') + '>+</button></div>';
  }
  function drawDays() {
    var t = pkg();
    $('#pk-days').innerHTML = t.days.map(function (d, i) {
      var st = pk.days[i];
      return '<fieldset class="cz-day pk-day' + (st.skip ? ' skipped' : '') + '" data-i="' + i + '"><legend><div class="cz-dh"><h3>Day ' + (i + 1) + (d.t ? ': ' + esc(d.t) : '') + '</h3>' +
        '<label class="pk-skip"><input type="checkbox" data-skip="' + i + '"' + (st.skip ? ' checked' : '') + '><span>Skip this day</span></label></div></legend>' +
        '<p class="cz-hint">' + esc(d.s) + '</p>' +
        '<div class="pk-evs">' + d.ev.map(function (ev, j) {
          var on = !st.skip && !st.off[j];
          return '<label class="pk-ev' + (on ? ' on' : '') + '"><input type="checkbox" data-ev="' + i + ':' + j + '"' + (on ? ' checked' : '') + (st.skip ? ' disabled' : '') + '><span>' + esc(ev[1]) + '</span></label>';
        }).join('') + '</div>' +
        '<div class="pk-stay"><span>Days to spend here</span>' + stepper('stay:' + i, st.stay, 1, MAXSTAY, 'Days to spend on day ' + (i + 1)) + '</div></fieldset>';
    }).join('');
    drawExtra(); sum();
  }
  function drawExtra() {
    $('#pk-extra-step').innerHTML = stepper('extra', pk.extra, 0, MAXEXTRA, 'Extra days');
    $('#pk-extra-note-wrap').hidden = pk.extra === 0;
  }
  function sum() {
    var t = pkg(), td = totalDays(), orig = t.days.length, sk = skippedCount();
    var keptDays = pk.days.filter(function (d) { return !d.skip; }).length;
    $('#pk-sum').innerHTML =
      '<li><b>Package</b>' + esc(t.name) + '</li>' +
      '<li><b>Original length</b>' + orig + ' days</li>' +
      '<li><b>Your length</b>' + td + (td === 1 ? ' day' : ' days') + '</li>' +
      '<li><b>Places skipped</b>' + (sk || 'None') + '</li>';
    var none = keptDays === 0 && pk.extra === 0;
    $('#pk-warn').hidden = !none;
    $('#pk-enq-form button[type=submit]').disabled = none;
  }
  app.addEventListener('click', function (e) {
    var b = e.target.closest('.pk-step button'); if (!b || !pk) return;
    var key = b.dataset.for, dir = b.dataset.act === 'inc' ? 1 : -1;
    if (key === 'extra') pk.extra = Math.max(0, Math.min(MAXEXTRA, pk.extra + dir));
    else { var i = +key.split(':')[1]; pk.days[i].stay = Math.max(1, Math.min(MAXSTAY, pk.days[i].stay + dir)); }
    var y = window.scrollY; drawDays(); window.scrollTo(0, y);
    var again = $('[data-for="' + key + '"][data-act="' + b.dataset.act + '"]', app) || $('[data-for="' + key + '"]', app); if (again && !again.disabled) again.focus();
  });
  app.addEventListener('change', function (e) {
    var el = e.target; if (!pk) return;
    if (el.dataset.skip != null) { pk.days[+el.dataset.skip].skip = el.checked; drawDays(); var n = $('[data-skip="' + el.dataset.skip + '"]', app); if (n) n.focus(); }
    else if (el.dataset.ev) {
      var p = el.dataset.ev.split(':'), i = +p[0], j = +p[1];
      if (el.checked) delete pk.days[i].off[j]; else pk.days[i].off[j] = true;
      el.closest('.pk-ev').classList.toggle('on', el.checked); sum();
    }
  });
  $('#pk-extra-note').addEventListener('input', function (e) { if (pk) pk.extraNote = e.target.value.slice(0, 600); });
  $('#pk-change').addEventListener('click', function () { $('#pk-pick').scrollIntoView({ behavior: 'smooth', block: 'start' }); });

  function summaryObj() {
    var t = pkg(); if (!t) { $('#pk-warn').hidden = false; return null; }
    return {
      package: { slug: t.slug, name: t.name, originalDays: t.days.length },
      customDays: totalDays(), extraDays: pk.extra, extraDaysNote: pk.extraNote,
      days: t.days.map(function (d, i) {
        var st = pk.days[i];
        return { day: i + 1, title: d.t, skipped: st.skip, daysToSpend: st.skip ? 0 : st.stay,
          keep: d.ev.filter(function (ev, j) { return !st.skip && !st.off[j]; }).map(function (ev) { return ev[1]; }),
          avoid: d.ev.filter(function (ev, j) { return st.skip || st.off[j]; }).map(function (ev) { return ev[1]; }) };
      })
    };
  }
  $('#pk-enq-slot').innerHTML = E.formHTML('pk-enq');
  E.bind('pk-enq', 'package-customise', summaryObj);
  $('#pk-enq-form button[type=submit]').disabled = true;
})();
