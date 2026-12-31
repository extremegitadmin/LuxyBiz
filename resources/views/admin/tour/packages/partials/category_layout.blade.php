{{-- Labels, visible fields, day rows and limits for the selected category. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('tour_category_id');
    const form = select.closest('form');
    const daysInput = form.querySelector('[name="days"]');
    const MAX = 3;

    const TEXT = {
        travel: {
            tab: 'Itinerary & inclusions', factsTitle: 'Key facts',
            factsHelp: 'Shown as a table under the overview. Duration is added automatically.',
            knowHelp: 'Shown in "Good to know" on the travel page.', noteTitle: '',
            daysTitle: 'Itinerary', daysHelp: '',
            facts: ['Starts and ends', 'Best months', 'Pace', 'Where you stay', 'Travelling as']
        },
        wellness: {
            tab: 'Treatments & inclusions', factsTitle: 'Programme key facts',
            factsHelp: 'Shown under the overview on the wellness page.',
            knowHelp: 'Shown in "Good to know" on the wellness page.', noteTitle: 'Treatment note',
            daysTitle: 'Treatment information', daysHelp: 'One row for each treatment.',
            facts: ['Best for', 'Daily rhythm', 'Doctor consultation', 'Where you stay']
        },
        combo: {
            tab: 'Travel itinerary & inclusions', factsTitle: 'Ayurveda programme details',
            factsHelp: 'Part 2 of the combo page. One row for each treatment: name on the left, short description on the right.',
            knowHelp: 'Shown in "Good to know" on the combo page.', noteTitle: 'Ayurveda programme note',
            daysTitle: 'Travel itinerary (Part 1: your Kerala journey)', daysHelp: 'One row for each day. The rows follow the Days field.',
            facts: ['Arrival consultation', 'Abhyanga massage', 'Shirodhara', 'Yoga and pranayama']
        }
    };

    const layout = () => select.selectedOptions[0]?.dataset.layout || 'travel';
    const filled = (row) => [...row.querySelectorAll('input[type="text"], textarea')].some((i) => i.value.trim());

    function toggleRow(row, show) {
        row.classList.toggle('d-none', !show);
        row.querySelectorAll('input, textarea').forEach((i) => i.disabled = !show);
    }

    /* Travel and combo: exactly one row per day. Extra rows with text are kept hidden until Days goes up again. */
    function syncDays(wrap, add, total) {
        const byDay = new Map();
        const spare = [];
        wrap.querySelectorAll(':scope > .itinerary-row').forEach(function (row) {
            const n = parseInt(row.querySelector('input[type="number"]').value, 10);
            (n > 0 && !byDay.has(n)) ? byDay.set(n, row) : spare.push(row);
        });
        for (let d = 1; d <= total; d++) {
            if (byDay.has(d)) continue;
            let row = spare.shift();
            if (!row) { add(); row = wrap.lastElementChild; }
            row.querySelector('input[type="number"]').value = d;
            byDay.set(d, row);
        }
        spare.forEach((row) => filled(row) ? toggleRow(row, false) : row.remove());
        const sorted = [...byDay.keys()].sort((a, b) => a - b);
        sorted.forEach(function (d) {
            const row = byDay.get(d);
            if (d > total && !filled(row)) return row.remove();
            toggleRow(row, d <= total);
        });
        const current = [...wrap.querySelectorAll(':scope > .itinerary-row')];
        const wanted = sorted.map((d) => byDay.get(d)).filter((r) => r.isConnected);
        if (wanted.some((r, i) => current[i] !== r)) wanted.forEach((r) => wrap.appendChild(r));
    }

    function rowStyle(wrap, dayBased) {
        wrap.querySelectorAll(':scope > .itinerary-row').forEach(function (row, i) {
            const number = row.querySelector('input[type="number"]');
            number.readOnly = dayBased;
            number.parentElement.classList.toggle('d-none', !dayBased);
            row.querySelector('.remove-row').classList.toggle('d-none', dayBased);
            row.querySelector('input[type="text"]').placeholder = dayBased ? 'Title, e.g. Arrival and tea museum' : 'Treatment, e.g. Abhyanga massage';
            if (!dayBased) { toggleRow(row, true); number.value = i + 1; }
        });
    }

    const rowHtml = (id, t) => document.getElementById(id).innerHTML
        .replaceAll('__T__', t).replaceAll('__K__', 'd' + Math.random().toString(36).slice(2, 8));

    function syncItineraries() {
        const type = layout();
        const total = Math.min(parseInt(daysInput.value, 10) || 0, 60);
        const sets = [];
        if (type === 'travel') {
            document.querySelectorAll('.tier-card').forEach(function (card) {
                const wrap = card.querySelector('.itinerary-wrap');
                sets.push([wrap, () => wrap.insertAdjacentHTML('beforeend', rowHtml('tpl-itinerary', card.dataset.index)),
                    card.querySelector('[data-add="itinerary"]')]);
            });
        } else {
            const wrap = document.getElementById('pkg-itinerary-wrap');
            sets.push([wrap, () => wrap.insertAdjacentHTML('beforeend', rowHtml('tpl-pkg-itinerary', '')),
                document.querySelector('[data-add="pkg-itinerary"]')]);
        }
        const dayBased = type !== 'wellness';
        sets.forEach(function ([wrap, add, button]) {
            if (dayBased && total) syncDays(wrap, add, total);
            rowStyle(wrap, dayBased);
            button.classList.toggle('d-none', dayBased);
            button.textContent = dayBased ? 'Add day' : 'Add treatment';
        });
    }

    /* Untouched starter facts follow the category. */
    function syncFacts() {
        const rows = [...document.querySelectorAll('#facts-wrap .fact-row')];
        const untouched = rows.every(function (row) {
            const [label, value] = row.querySelectorAll('input');
            return !value.value.trim() && Object.values(TEXT).some((t) => t.facts.includes(label.value));
        });
        if (!untouched) return;
        const wrap = document.getElementById('facts-wrap');
        wrap.innerHTML = '';
        TEXT[layout()].facts.forEach(function (name, i) {
            wrap.insertAdjacentHTML('beforeend', document.getElementById('tpl-fact').innerHTML.replaceAll('__F2__', 's' + i));
            wrap.lastElementChild.querySelector('input').value = name;
        });
    }

    function syncText() {
        const type = layout();
        const text = TEXT[type];
        document.querySelectorAll('[data-text]').forEach((el) => el.textContent = text[el.dataset.text]);
        document.querySelector('[data-bs-target="#tab-details"]').textContent = text.tab;
        document.querySelectorAll('[data-only]').forEach(function (el) {
            const show = el.dataset.only.split(' ').includes(type);
            el.classList.toggle('d-none', !show);
            el.querySelectorAll('input, textarea').forEach((i) => i.disabled = !show);
        });
    }

    function syncFactHints() {
        const combo = layout() === 'combo';
        document.querySelectorAll('#facts-wrap .fact-row').forEach(function (row) {
            const [label, value] = row.querySelectorAll('input');
            label.placeholder = combo ? 'Treatment, e.g. Abhyanga massage' : 'Label, e.g. Best months';
            value.placeholder = combo ? 'Short description' : 'Value, e.g. September to March';
        });
    }

    function syncLimits() {
        const know = document.querySelectorAll('#good_to_know-wrap > .fact-row').length;
        document.querySelector('[data-pair="good_to_know"]').classList.toggle('d-none', know >= MAX);

        const input = form.querySelector('[name="gallery[]"]');
        const kept = form.querySelectorAll('[name="delete_images[]"]:not(:checked)').length;
        const total = kept + input.files.length;
        input.setCustomValidity(total > MAX ? 'The gallery can have at most ' + MAX + ' images.' : '');
        const note = document.getElementById('gallery-count');
        note.textContent = total + ' of ' + MAX + ' images' + (total > MAX ? '. Remove ' + (total - MAX) + ' before saving.' : '');
        note.classList.toggle('text-danger', total > MAX);
    }

    function syncAll() { syncText(); syncItineraries(); syncFactHints(); syncLimits(); }

    select.addEventListener('change', function () { syncFacts(); syncAll(); });
    daysInput.addEventListener('input', syncItineraries);
    // Run after the other handlers have added, copied or removed rows
    form.addEventListener('click', () => setTimeout(syncAll));
    form.addEventListener('change', () => setTimeout(syncAll));

    if (select.value) syncFacts();
    syncAll();
});
</script>
