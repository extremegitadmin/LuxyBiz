/* =========================================================
   Multi-select dropdown. Any element with [data-multiselect] becomes a button that opens a panel of checkboxes.
   - The options stay real <input type="checkbox"> elements, so forms and scripts read them exactly as before
     (js/booking.js reads input[name="healthIssues"]:checked).
   - The button shows the placeholder, the chosen item, or "N selected"; chosen items also appear as removable chips below it.
   - Keyboard: Enter / Space / Down arrow opens, Up / Down move between options, Space ticks, Escape closes.
   Markup: see the "Health & intake" step in booking.
   ========================================================= */
(function () {
  'use strict';
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

  function init(root) {
    var btn = root.querySelector('.ms-btn'), text = root.querySelector('.ms-text'), panel = root.querySelector('.ms-panel');
    var chips = root.querySelector('.ms-chips');
    if (!btn || !panel || !text) return;
    var boxes = [].slice.call(panel.querySelectorAll('input[type="checkbox"]'));
    var placeholder = root.getAttribute('data-placeholder') || 'Select';

    function label(box) { var s = box.parentNode.querySelector('span'); return s ? s.textContent.trim() : box.value; }
    function isOpen() { return !panel.hidden; }
    function setOpen(open) {
      panel.hidden = !open;
      btn.setAttribute('aria-expanded', String(open));
      root.classList.toggle('open', open);
      if (open) { try { panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) { /* older browsers */ } }
    }
    function sync() {
      var on = boxes.filter(function (b) { return b.checked; });
      text.textContent = !on.length ? placeholder : on.length === 1 ? label(on[0]) : on.length + ' selected';
      btn.classList.toggle('has-value', on.length > 0);
      if (chips) {
        chips.hidden = !on.length;
        chips.innerHTML = on.map(function (b) {
          return '<li><span>' + esc(label(b)) + '</span><button type="button" data-remove="' + esc(b.value) + '" aria-label="Remove ' + esc(label(b)) + '">' +
            '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 4l8 8M12 4l-8 8"/></svg></button></li>';
        }).join('');
      }
    }

    btn.addEventListener('click', function () { setOpen(!isOpen()); });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(true); if (boxes[0]) boxes[0].focus(); }
    });
    panel.addEventListener('change', sync);
    panel.addEventListener('keydown', function (e) {
      var i = boxes.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); boxes[Math.min(boxes.length - 1, i + 1)].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); if (i <= 0) btn.focus(); else boxes[i - 1].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); boxes[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); boxes[boxes.length - 1].focus(); }
    });
    root.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isOpen()) { e.preventDefault(); setOpen(false); btn.focus(); }
    });
    if (chips) chips.addEventListener('click', function (e) {
      var x = e.target.closest('[data-remove]'); if (!x) return;
      boxes.forEach(function (b) { if (b.value === x.getAttribute('data-remove')) b.checked = false; });
      sync();
      var next = chips.querySelector('button'); (next || btn).focus();
    });
    document.addEventListener('click', function (e) { if (isOpen() && !root.contains(e.target)) setOpen(false); });
    root.addEventListener('focusout', function (e) { if (isOpen() && e.relatedTarget && !root.contains(e.relatedTarget)) setOpen(false); });
    root.addEventListener('ms:refresh', sync);             /* call after changing a checkbox from script */
    if (root.form) root.form.addEventListener('reset', function () { setTimeout(sync, 0); });
    sync();
  }

  function boot() { [].forEach.call(document.querySelectorAll('[data-multiselect]'), init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
