/* Journeys page
   Package cards and filters are rendered by Laravel.
   This file only handles filtering and journey counts.
*/

(function () {
    'use strict';

    var grid = document.getElementById('jr-grid');
    var chipsEl = document.getElementById('jr-chips');
    var count = document.getElementById('jr-count');

    if (!grid || !chipsEl || !count) {
        return;
    }

    var cards = Array.prototype.slice.call(
        grid.querySelectorAll('.jc[data-sub]')
    );

    var buttons = Array.prototype.slice.call(
        chipsEl.querySelectorAll('[data-f]')
    );

    var current = 'all';

    function updateCount(visibleCount) {

        if (current === 'all') {
            count.textContent =
                'Showing all ' + visibleCount + ' journeys';

            return;
        }

        var activeButton = buttons.find(function (button) {
            return button.dataset.f === current;
        });

        var label = activeButton
            ? activeButton.childNodes[0].textContent.trim()
            : 'selected category';

        count.textContent =
            'Showing ' +
            visibleCount +
            (visibleCount === 1 ? ' journey' : ' journeys') +
            ' in ' +
            label;
    }


    function render() {

        var visibleCount = 0;

        cards.forEach(function (card) {

            var subcategory = card.dataset.sub;

            var visible =
                current === 'all' ||
                subcategory === current;

            card.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        buttons.forEach(function (button) {

            var active = button.dataset.f === current;

            button.setAttribute(
                'aria-pressed',
                active ? 'true' : 'false'
            );

        });

        updateCount(visibleCount);
    }


    chipsEl.addEventListener('click', function (event) {

        var button = event.target.closest('[data-f]');

        if (!button || !chipsEl.contains(button)) {
            return;
        }

        current = button.dataset.f;

        render();

    });


    // Initial display
    render();

})();