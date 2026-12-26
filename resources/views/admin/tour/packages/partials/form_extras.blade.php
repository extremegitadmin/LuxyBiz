<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrapAll = document.getElementById('tiers-wrap');
    const form = wrapAll.closest('form');
    let seq = Date.now();

    // Character counters (also covers rows added later)
    function count(el) {
        let c = el.parentNode.classList.contains('input-group') ? el.parentNode.nextElementSibling : el.nextElementSibling;
        if (!c || !c.classList.contains('char-count')) {
            c = document.createElement('div');
            c.className = 'char-count text-muted small text-end w-100';
            (el.parentNode.classList.contains('input-group') ? el.parentNode : el).after(c);
        }
        c.textContent = el.value.length + ' / ' + el.maxLength;
    }
    form.addEventListener('focusin', e => e.target.maxLength > 0 && count(e.target));
    form.addEventListener('input', e => e.target.maxLength > 0 && count(e.target));

    // Copy / duplicate tier details
    const cards = () => [...wrapAll.querySelectorAll('.tier-card')];
    const field = (card, key) => card.querySelector('[name$="[' + key + ']"]');
    function copy(from, to) {
        field(to, 'description').value = field(from, 'description').value;
        ['highlights', 'itinerary', 'included', 'excluded'].forEach(function (part) {
            const target = to.querySelector('.' + part + '-wrap');
            target.innerHTML = '';
            [...from.querySelector('.' + part + '-wrap').children].forEach(function (row) {
                if (row.classList.contains('char-count')) return;
                const clone = row.cloneNode(true), key = seq++;
                clone.querySelectorAll('[name]').forEach(i => i.name = i.name.replace(
                    /^tiers\[[^\]]+\](\[[a-z]+\])\[[^\]]+\]/, 'tiers[' + to.dataset.index + ']$1[' + key + ']'));
                target.appendChild(clone);
            });
        });
    }
    wrapAll.addEventListener('focusin', function (e) {
        if (!e.target.matches('.copy-source')) return;
        e.target.length = 1;
        cards().forEach((c, i) => c !== e.target.closest('.tier-card') &&
            e.target.add(new Option(field(c, 'name').value || 'Tier ' + (i + 1), i)));
    });
    wrapAll.addEventListener('change', function (e) {
        if (!e.target.matches('.copy-source') || e.target.value === '') return;
        const to = e.target.closest('.tier-card'), from = cards()[e.target.value];
        const filled = [...to.querySelectorAll('textarea, .item-row input')].some(i => i.value.trim());
        if (!filled || confirm('Replace the description, highlights, itinerary and inclusions of this tier?')) copy(from, to);
        e.target.value = '';
    });
    form.addEventListener('click', function (e) {
        const extra = e.target.closest('.item-row .remove-row')?.parentNode.nextElementSibling;
        if (extra?.classList.contains('char-count')) extra.remove();
        const pair = e.target.closest('[data-pair]');
        if (pair) {
            document.getElementById(pair.dataset.pair + '-wrap').insertAdjacentHTML('beforeend',
                document.getElementById('tpl-' + pair.dataset.pair).innerHTML.replaceAll('__K__', seq++));
        }
        const dup = e.target.closest('.duplicate-tier');
        if (dup) {
            document.querySelector('[data-add="tier"]').click();
            copy(dup.closest('.tier-card'), cards().at(-1));
            cards().at(-1).scrollIntoView({ behavior: 'smooth' });
        }
    });

    // Cover image preview
    const cover = form.querySelector('[name="cover_image"]');
    const preview = document.createElement('img');
    preview.className = 'img-thumbnail mt-2 d-none';
    preview.style.maxHeight = '120px';
    cover.after(preview);
    cover.addEventListener('change', function () {
        preview.classList.toggle('d-none', !cover.files.length);
        if (cover.files.length) preview.src = URL.createObjectURL(cover.files[0]);
    });

    // A required field on a hidden tab: open that tab so the browser can point at it
    form.addEventListener('invalid', function (e) {
        const pane = e.target.closest('.tab-pane');
        if (pane && !pane.classList.contains('active')) {
            document.querySelector('[data-bs-target="#' + pane.id + '"]').click();
        }
    }, true);

    // Save without reloading, so chosen files survive validation errors and expired sessions
    const box = document.createElement('div');
    box.className = 'alert alert-danger d-none';
    form.prepend(box);
    function show(lines) {
        box.replaceChildren(...lines.map(t => Object.assign(document.createElement('div'), { textContent: t })));
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (res.status === 419 || res.status === 401) {
                // Fetch a fresh token; works once the admin has signed in again in another tab
                const page = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
                const token = page.querySelector('[name="tour_category_id"]')?.form.querySelector('[name="_token"]');
                if (token) form.querySelector('[name="_token"]').value = token.value;
                return show(['Your session expired. Nothing on this page was lost. ' + (token ? 'Click save again.' : 'Sign in again in a new tab, then click save here.')]);
            }
            if (res.status === 413) return show(['The images are too large to upload together. Use smaller files.']);
            const data = await res.json();
            if (res.ok && data.redirect) return location.assign(data.redirect);
            show(data.errors ? Object.values(data.errors).flat() : [data.message || 'Could not save.']);
        } catch (err) {
            show(['Could not save. Your entries are still here; please try again.']);
        } finally {
            button.disabled = false;
        }
    });
});
</script>
