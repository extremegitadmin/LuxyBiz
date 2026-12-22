/* Header behaviour: Packages dropdown and the floating button.
   The header, footer and call-to-action markup are in resources/views/partials. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var plan = document.getElementById('float');
    if (plan && document.getElementById('plan')) plan.setAttribute('href', '#plan');
  });

  /* ---- Packages dropdown ---- */
  var hdr = document.getElementById('hdr');
  var items = [].slice.call(hdr.querySelectorAll('.has-sub'));
  var hoverable = window.matchMedia('(hover:hover) and (min-width:1025px)');

  function setOpen(item, open) {
    if (open) items.forEach(function (other) { if (other !== item) setOpen(other, false); });
    item.classList.toggle('open', open);
    item.querySelector('.nav-btn').setAttribute('aria-expanded', String(open));
  }
  function sublinks(item) { return [].slice.call(item.querySelectorAll('.sub-link')); }

  items.forEach(function (item) {
    var btn = item.querySelector('.nav-btn'), timer;
    btn.addEventListener('click', function (e) {
      var isOpen = item.classList.contains('open');
      /* a mouse click on a dropdown that hover already opened keeps it open; Enter / Space (detail 0) and touch toggle */
      if (isOpen && hoverable.matches && e.detail > 0) return;
      setOpen(item, !isOpen);
    });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(item, true); sublinks(item)[0].focus(); }
      else if (e.key === 'Escape' && item.classList.contains('open')) { setOpen(item, false); }
    });
    item.querySelector('.sub').addEventListener('keydown', function (e) {
      var list = sublinks(item), i = list.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); list[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); list[list.length - 1].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); setOpen(item, false); btn.focus(); }
    });
    item.addEventListener('mouseenter', function () { if (hoverable.matches) { clearTimeout(timer); setOpen(item, true); } });
    item.addEventListener('mouseleave', function () { if (hoverable.matches) { timer = setTimeout(function () { setOpen(item, false); }, 160); } });
    item.addEventListener('focusout', function (e) { if (e.relatedTarget && !item.contains(e.relatedTarget)) setOpen(item, false); });
  });
  document.addEventListener('click', function (e) {
    items.forEach(function (item) { if (!item.contains(e.target)) setOpen(item, false); });
  });
})();
