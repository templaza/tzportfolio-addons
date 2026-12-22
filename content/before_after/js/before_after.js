/* Before / After add-on: moves the line between the two images.
   The range input keeps the value, so the keyboard and screen readers work without extra code. */
(function () {
    'use strict';

    function setup(frame) {
        var range = frame.querySelector('.tz-beforeafter__range');
        var vertical = frame.classList.contains('is-vertical');
        var active = null;

        if (!range || frame.dataset.tzReady) {
            return;
        }

        frame.dataset.tzReady = '1';

        function show() {
            frame.style.setProperty('--tz-beforeafter-pos', range.value + '%');
        }

        function move(event) {
            var box = frame.getBoundingClientRect();
            var part = vertical ? (event.clientY - box.top) / box.height : (event.clientX - box.left) / box.width;

            range.value = Math.round(Math.max(0, Math.min(1, part)) * 100);
            show();
        }

        range.addEventListener('input', show);

        frame.addEventListener('pointerdown', function (event) {
            if (event.button !== 0) {
                return;
            }

            active = event.pointerId;
            frame.setPointerCapture(active);
            frame.classList.add('is-dragging');
            move(event);
        });

        frame.addEventListener('pointermove', function (event) {
            if (event.pointerId === active) {
                move(event);
            }
        });

        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) {
            frame.addEventListener(name, function (event) {
                if (event.pointerId === active) {
                    active = null;
                    frame.classList.remove('is-dragging');
                }
            });
        });

        show();
    }

    function init() {
        document.querySelectorAll('.tz-beforeafter__frame').forEach(setup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
