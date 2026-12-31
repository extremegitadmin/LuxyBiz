{{-- Tabs, gallery and "Good to know" for the wellness and combo pages. $middle = [heading id => tab label] --}}
{{-- Same markup as the travel package page --}}
<nav class="subnav wd-tabs is-plain" id="subnav" aria-label="On this page">
  <ul>
    @foreach (['ov-h' => 'Overview', 'g-h' => 'Gallery'] + $middle + ['in-h' => 'Included', 'kn-h' => 'Good to know'] as $target => $label)
      <li><a href="#{{ $target }}" @if ($loop->first) aria-current="true" @endif>{{ $label }}</a></li>
    @endforeach
  </ul>
</nav>

{{-- Same photo viewer as the travel package page --}}
<dialog class="lb" id="lb" aria-label="Photo viewer">
  <div class="lb-in"><div style="text-align:center"><img id="lb-img" src="" alt=""><p class="lb-cap" id="lb-cap"></p></div></div>
  <button class="lb-btn lb-x" type="button" id="lb-x" aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  <button class="lb-btn lb-p" type="button" id="lb-p" aria-label="Previous photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
  <button class="lb-btn lb-n" type="button" id="lb-n" aria-label="Next photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
</dialog>

@push('styles')
<style>
.wd-tabs.is-plain{position:sticky;top:var(--wd-top,0px);z-index:5;background:#fff;border-bottom:1px solid #dbe5df;margin-bottom:24px}
.wd-tabs.is-plain ul{display:flex;gap:4px;overflow-x:auto;list-style:none;margin:0;padding:0}
.wd-tabs.is-plain a{display:block;white-space:nowrap;padding:14px 14px 11px;color:#12332A;text-decoration:none;font-weight:600;border-bottom:3px solid transparent}
.wd-tabs.is-plain a[aria-current]{border-bottom-color:#12332A}
.wd-tabs li[hidden]{display:none}
.wd-col h2[id]{scroll-margin-top:calc(var(--wd-top,0px) + 70px)}
.gal.is-plain{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.gal.is-plain button{padding:0;border:0;background:none;cursor:pointer}
.gal.is-plain img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:12px}
.gal.is-plain .cap{display:none}
.wd-know{list-style:none;padding:0;display:grid;gap:12px}
.wd-know li{background:#fff;border:1px solid #dbe5df;border-radius:12px;padding:14px 16px}
.wd-know b{display:block;margin-bottom:4px}
@media(max-width:600px){.gal.is-plain{grid-template-columns:1fr}}
</style>
@endpush

@push('scripts')
<script>
(function () {
    const slug = (window.LUXY_ROUTE || {}).package;
    const item = ((window.LUXY_DB || {}).packages || []).find((p) => p.slug === slug);
    const nav = document.querySelector('.wd-tabs');
    if (!item || !nav) return;

    const el = (tag, props) => Object.assign(document.createElement(tag), props || {});

    // Gallery: same buttons, captions and viewer as the travel page
    const gal = document.getElementById('gal');
    item.gallery.forEach(function (g, i) {
        const cap = g.cap || g.alt || '';
        const button = el('button', { type: 'button' });
        button.setAttribute('aria-label', 'Open photo ' + (i + 1) + ': ' + cap);
        button.append(el('img', { src: g.src, alt: g.alt || '', loading: 'lazy', decoding: 'async' }), el('span', { className: 'cap', textContent: cap }));
        button.addEventListener('click', function () {
            if (!lb.showModal) return window.open(g.src, '_blank');
            show(i);
            lb.showModal();
        });
        gal.append(button);
    });

    const lb = document.getElementById('lb');
    let current = 0;
    function show(i) {
        current = (i + item.gallery.length) % item.gallery.length;
        const g = item.gallery[current];
        Object.assign(document.getElementById('lb-img'), { src: g.src, alt: g.alt || '' });
        document.getElementById('lb-cap').textContent = (g.cap || g.alt || '') + '  (' + (current + 1) + ' of ' + item.gallery.length + ')';
    }
    document.getElementById('lb-x').addEventListener('click', () => lb.close());
    document.getElementById('lb-p').addEventListener('click', () => show(current - 1));
    document.getElementById('lb-n').addEventListener('click', () => show(current + 1));
    lb.addEventListener('click', (e) => { if (e.target === lb || e.target.classList.contains('lb-in')) lb.close(); });
    lb.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });
    document.getElementById('wd-gallery').hidden = !item.gallery.length;

    item.know.forEach(function ([title, text]) {
        const li = el('li');
        li.append(el('b', { textContent: title }), el('span', { textContent: text }));
        document.getElementById('wd-know').append(li);
    });
    document.getElementById('wd-info').hidden = !item.know.length;

    const links = [...nav.querySelectorAll('a')];
    links.forEach(function (a) {
        const section = document.querySelector(a.getAttribute('href'))?.closest('section');
        a.parentElement.hidden = !section || section.hidden;
    });

    // Use the travel page's own styles: copy only its tab, gallery and viewer rules, so nothing else on this page changes
    function travelRules(rules) {
        return [...rules].map(function (r) {
            if (r.selectorText) return /subnav|[.#]gal(?![a-z])|#gallery|\.lb(?![a-z])/.test(r.selectorText) ? r.cssText.replaceAll('.td-', '.wd-').replaceAll('#gallery', '#wd-gallery') : '';
            if (r.media && r.cssRules) {
                const inner = travelRules(r.cssRules);
                return inner ? '@media ' + r.media.mediaText + '{' + inner + '}' : '';
            }
            return '';
        }).join('');
    }
    const sheet = el('link', { rel: 'stylesheet', media: 'not all', href: @json(asset('frontend/assets/css/tour-detail.css')) });
    sheet.onload = function () {
        let css = '';
        try { css = travelRules(sheet.sheet.cssRules); } catch (e) {}
        sheet.remove();
        if (!css) return;
        document.head.append(el('style', { textContent: css }));
        nav.classList.remove('is-plain');
        gal.classList.remove('is-plain');
    };
    document.head.append(sheet);

    // Sit below the site header when the header stays on screen
    const header = document.querySelector('header');
    function place() {
        const stuck = header && ['fixed', 'sticky'].includes(getComputedStyle(header).position);
        document.documentElement.style.setProperty('--wd-top', (stuck ? header.offsetHeight : 0) + 'px');
    }
    function mark() {
        let current = links[0];
        links.filter((a) => !a.parentElement.hidden).forEach(function (a) {
            if (document.querySelector(a.getAttribute('href')).getBoundingClientRect().top < nav.getBoundingClientRect().bottom + 80) current = a;
        });
        links.forEach((a) => a === current ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
    }
    window.addEventListener('resize', place);
    window.addEventListener('scroll', mark, { passive: true });
    place();
})();
</script>
@endpush
