/* Testimonials add-on: the buttons of the carousel. Swiping and the arrow keys work without this script. */
(function () {
    'use strict';

    function setup(root) {
        var list = root.querySelector('.tz-testimonials__list');
        var nav = root.querySelector('.tz-testimonials__nav');

        if (!list || !nav || root.dataset.tzReady) {
            return;
        }

        root.dataset.tzReady = '1';

        var buttons = Array.prototype.slice.call(nav.querySelectorAll('button'));

        function update() {
            var rest = list.scrollWidth - list.clientWidth;
            var position = Math.abs(list.scrollLeft);

            nav.hidden = rest < 2;
            buttons[0].disabled = position < 2;
            buttons[1].disabled = position > rest - 2;
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var item = list.firstElementChild;
                var gap = parseFloat(getComputedStyle(list).columnGap) || 0;
                var direction = getComputedStyle(list).direction === 'rtl' ? -1 : 1;

                list.scrollBy({
                    left: Number(button.dataset.tzStep) * direction * (item.getBoundingClientRect().width + gap),
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
                });
            });
        });

        list.addEventListener('scroll', update, {passive: true});
        new ResizeObserver(update).observe(list);
        update();
    }

    function init() {
        document.querySelectorAll('.tz-testimonials--carousel').forEach(setup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
