/**
 * Gallery add-on carousel.
 *
 * The slides sit in a horizontal scroll-snap track, so swiping, the keyboard and the
 * trackpad work without any script. This file adds what CSS cannot do: the arrows,
 * the dots, wrapping at either end and autoplay.
 */
(function (root, factory) {
    var api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }

    if (root && root.document) {
        var start = function () {
            api.initAll(root.document, root);
        };

        if (root.document.readyState === 'loading') {
            root.document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';

    /** How many slides fit in the track. */
    function perView(trackWidth, slideWidth, gap) {
        if (!(slideWidth > 0) || !(trackWidth > 0)) {
            return 1;
        }

        return Math.max(1, Math.round((trackWidth + gap) / (slideWidth + gap)));
    }

    /** Number of positions the track can stop at. */
    function stopCount(slides, visible) {
        return Math.max(1, slides - Math.max(1, visible) + 1);
    }

    /** Next or previous stop, wrapping round at either end. */
    function step(index, count, direction) {
        if (count <= 1) {
            return 0;
        }

        return (index + direction + count) % count;
    }

    function px(value) {
        var number = parseFloat(value);

        return isNaN(number) ? 0 : number;
    }

    function create(element, win) {
        var doc = element.ownerDocument;
        var track = element.querySelector('.tz-gallery-track');

        if (!track) {
            return null;
        }

        var slides = Array.prototype.slice.call(track.children);
        var previous = element.querySelector('[data-tz-gallery-prev]');
        var next = element.querySelector('[data-tz-gallery-next]');
        var dots = element.querySelector('[data-tz-gallery-dots]');
        var interval = parseInt(element.getAttribute('data-interval'), 10) || 3000;
        var autoplay = element.getAttribute('data-autoplay') === 'true';
        var reducedMotion = !!(win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches);
        var state = {index: 0, count: 1, timer: null, hover: false, focus: false, frame: null, destroyed: false};

        function measure() {
            var style = win.getComputedStyle(track);
            var inner = track.clientWidth - px(style.paddingLeft) - px(style.paddingRight);
            var gap = px(style.columnGap);
            var width = slides.length ? slides[0].getBoundingClientRect().width : 0;

            return stopCount(slides.length, perView(inner, width, gap));
        }

        /** Scroll offset of a stop. Works in both directions: in RTL the offsets are negative. */
        function offsetOf(index) {
            return slides[index].offsetLeft - slides[0].offsetLeft;
        }

        function current() {
            var position = track.scrollLeft;
            var best = 0;
            var distance = Infinity;

            for (var i = 0; i < state.count; i++) {
                var d = Math.abs(offsetOf(i) - position);

                if (d < distance) {
                    distance = d;
                    best = i;
                }
            }

            return best;
        }

        function paint() {
            if (!dots) {
                return;
            }

            Array.prototype.forEach.call(dots.children, function (dot, i) {
                var active = i === state.index;

                dot.classList.toggle('active', active);

                if (active) {
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.removeAttribute('aria-current');
                }
            });
        }

        function goTo(index, instant) {
            state.index = Math.max(0, Math.min(state.count - 1, index));

            var left = offsetOf(state.index);

            if (typeof track.scrollTo === 'function') {
                track.scrollTo({left: left, behavior: instant || reducedMotion ? 'auto' : 'smooth'});
            } else {
                track.scrollLeft = left;
            }

            paint();
        }

        function move(direction) {
            goTo(step(current(), state.count, direction));
        }

        function buildDots() {
            if (!dots) {
                return;
            }

            while (dots.firstChild) {
                dots.removeChild(dots.firstChild);
            }

            if (state.count <= 1) {
                return;
            }

            var label = dots.getAttribute('data-label') || '';

            for (var i = 0; i < state.count; i++) {
                var dot = doc.createElement('button');

                dot.type = 'button';
                dot.className = 'tz-gallery-dot';
                dot.setAttribute('aria-label', (label ? label + ' ' : '') + (i + 1));
                dot.setAttribute('data-index', String(i));
                dots.appendChild(dot);
            }
        }

        function stop() {
            if (state.timer !== null) {
                win.clearInterval(state.timer);
                state.timer = null;
            }
        }

        function play() {
            stop();

            if (!autoplay || reducedMotion || state.destroyed || state.count <= 1
                || state.hover || state.focus || doc.hidden) {
                return;
            }

            state.timer = win.setInterval(function () {
                move(1);
            }, interval);
        }

        function refresh() {
            state.count = measure();
            state.index = Math.min(current(), state.count - 1);

            var single = state.count <= 1;

            element.classList.toggle('tz-gallery-static', single);

            if (previous) {
                previous.hidden = single;
            }

            if (next) {
                next.hidden = single;
            }

            buildDots();
            paint();
            play();
        }

        function onScroll() {
            if (state.frame !== null) {
                return;
            }

            state.frame = win.requestAnimationFrame(function () {
                state.frame = null;
                state.index = current();
                paint();
            });
        }

        function onVisibility() {
            play();
        }

        if (previous) {
            previous.addEventListener('click', function () {
                move(-1);
                play();
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                move(1);
                play();
            });
        }

        if (dots) {
            dots.addEventListener('click', function (event) {
                var dot = event.target && event.target.closest ? event.target.closest('[data-index]') : null;

                if (dot) {
                    goTo(parseInt(dot.getAttribute('data-index'), 10) || 0);
                    play();
                }
            });
        }

        track.addEventListener('scroll', onScroll, {passive: true});
        track.addEventListener('keydown', function (event) {
            var rtl = win.getComputedStyle(track).direction === 'rtl';

            if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                event.preventDefault();
                move((event.key === 'ArrowRight') === !rtl ? 1 : -1);
            }
        });

        element.addEventListener('mouseenter', function () {
            state.hover = true;
            play();
        });
        element.addEventListener('mouseleave', function () {
            state.hover = false;
            play();
        });
        element.addEventListener('focusin', function (event) {
            // Keyboard focus pauses autoplay; a mouse click on an arrow does not
            var target = event && event.target;

            try {
                state.focus = !target || !target.matches || target.matches(':focus-visible');
            } catch (error) {
                state.focus = true;
            }

            play();
        });
        element.addEventListener('focusout', function () {
            state.focus = false;
            play();
        });
        doc.addEventListener('visibilitychange', onVisibility);

        var observer = null;

        if (typeof win.ResizeObserver === 'function') {
            observer = new win.ResizeObserver(function () {
                if (!element.isConnected) {
                    destroy();

                    return;
                }

                refresh();
            });
            observer.observe(track);
        } else {
            win.addEventListener('resize', refresh);
        }

        function destroy() {
            state.destroyed = true;
            stop();
            doc.removeEventListener('visibilitychange', onVisibility);

            if (observer) {
                observer.disconnect();
            } else {
                win.removeEventListener('resize', refresh);
            }
        }

        refresh();

        return {
            goTo: goTo,
            next: function () { move(1); },
            previous: function () { move(-1); },
            refresh: refresh,
            destroy: destroy,
            state: state
        };
    }

    function initAll(doc, win) {
        var carousels = [];

        Array.prototype.forEach.call(doc.querySelectorAll('[data-tz-gallery-carousel]'), function (element) {
            if (element.tzGalleryCarousel) {
                return;
            }

            var carousel = create(element, win);

            if (carousel) {
                element.tzGalleryCarousel = carousel;
                carousels.push(carousel);
            }
        });

        return carousels;
    }

    return {perView: perView, stopCount: stopCount, step: step, create: create, initAll: initAll};
});
