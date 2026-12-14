(function () {
    'use strict';

    const selector = '.tz_portfolio_gallery.carousel-container[uk-slider]';
    const timers = new WeakMap();
    const edges = new WeakMap();
    const observed = new WeakSet();
    let resizeTimer;
    const resizeObserver = typeof window.ResizeObserver === 'function' ? new window.ResizeObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.target.isConnected) {
                resizeObserver.unobserve(entry.target);
                observed.delete(entry.target);
                const element = entry.target.closest(selector);
                if (element && !element.isConnected) {
                    clearTimeout(timers.get(element));
                    timers.delete(element);
                    clearEdges(element);
                }
            }
        });
        queueSync();
    }) : null;

    function getSlider(element) {
        return window.UIkit && window.UIkit.getComponent(element, 'slider');
    }

    function clearEdges(element) {
        const previous = edges.get(element);
        if (previous) {
            previous.nodes.forEach(function (node) { node.remove(); });
            edges.delete(element);
        }
    }

    function syncEdges(slider) {
        const element = slider.$el;
        if (!slider.center || !slider.finite || slider.length < 2) {
            clearEdges(element);
            return;
        }

        const slides = slider.slides;
        const first = slides[0];
        const last = slides[slides.length - 1];
        const slideWidth = first.getBoundingClientRect().width;
        const listWidth = slider.list.getBoundingClientRect().width;
        if (!slideWidth || !listWidth) {
            clearEdges(element);
            return;
        }

        const count = Math.min(slides.length, Math.max(0, Math.ceil((listWidth / slideWidth - 1) / 2)));
        const direction = getComputedStyle(slider.list).direction === 'rtl' ? -1 : 1;
        const previous = edges.get(element);
        if (previous && previous.first === first && previous.last === last && previous.count === count
            && previous.direction === direction) {
            return;
        }
        clearEdges(element);

        // Fill exposed edges without adding slider items or duplicate navigation dots.
        const nodes = [];
        function addEdge(parent, source, offset) {
            const clone = document.createElement('div');
            clone.className = 'tz-gallery-edge-clone';
            clone.setAttribute('aria-hidden', 'true');
            clone.setAttribute('inert', '');
            clone.style.left = (offset * 100) + '%';
            clone.appendChild(source.querySelector('.gallery-inner').cloneNode(true));
            clone.querySelectorAll('[id]').forEach(function (node) { node.removeAttribute('id'); });
            parent.appendChild(clone);
            nodes.push(clone);
        }
        for (let i = 1; i <= count; i++) {
            addEdge(first, slides[slides.length - i], -i * direction);
            addEdge(last, slides[i - 1], i * direction);
        }
        edges.set(element, {first, last, count, direction, nodes});
    }

    function scheduleRewind(slider) {
        const element = slider.$el;
        clearTimeout(timers.get(element));
        timers.delete(element);

        if (!slider.autoplay || !slider.finite || !slider.maxIndex || slider.index < slider.maxIndex) {
            return;
        }

        // UIkit makes short centered sliders finite, so rewind them after the last slide.
        function rewind() {
            if (!element.isConnected || !slider.autoplay || !slider.finite || !slider.maxIndex || slider.index < slider.maxIndex) {
                timers.delete(element);
                return;
            }

            if (document.hidden || slider.stack.length || (slider.pauseOnHover && element.matches(':hover'))
                || (slider.draggable && element.matches(':focus-within') && !element.matches(':focus'))) {
                timers.set(element, setTimeout(rewind, 250));
                return;
            }

            timers.delete(element);
            slider.show(0);
        }

        timers.set(element, setTimeout(rewind, slider.autoplayInterval));
    }

    function observeSlider(slider) {
        if (!resizeObserver) {
            return;
        }

        [slider.list, slider.slides[0]].forEach(function (target) {
            if (target && !observed.has(target)) {
                resizeObserver.observe(target);
                observed.add(target);
            }
        });
    }

    document.addEventListener('itemshown', function (event) {
        if (!(event.target instanceof Element) || !event.target.matches('.gallery-listing')) {
            return;
        }

        const element = event.target.closest(selector);
        const slider = element && getSlider(element);
        if (slider) {
            observeSlider(slider);
            syncEdges(slider);
            scheduleRewind(slider);
        }
    });

    function wrapNavigation(event) {
        if ((event.type === 'keydown' && event.key !== ' ' && event.key !== 'Spacebar')
            || !(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest('a[uk-slider-item]');
        const element = link && link.closest(selector);
        const slider = element && getSlider(element);
        if (!slider || !slider.finite || !slider.maxIndex) {
            return;
        }

        const direction = link.getAttribute('uk-slider-item');
        const index = direction === 'next' && slider.index >= slider.maxIndex ? 0
            : direction === 'previous' && slider.index === 0 ? slider.maxIndex : null;
        if (index !== null) {
            event.preventDefault();
            event.stopPropagation();
            slider.show(index);
        }
    }

    document.addEventListener('click', wrapNavigation, true);
    document.addEventListener('keydown', wrapNavigation, true);

    function syncCarousels() {
        document.querySelectorAll(selector).forEach(function (element) {
            const slider = getSlider(element);
            if (slider) {
                observeSlider(slider);
                syncEdges(slider);
                if (!timers.has(element)) {
                    scheduleRewind(slider);
                }
            }
        });
    }

    function queueSync() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(syncCarousels, 100);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { requestAnimationFrame(syncCarousels); });
    } else {
        requestAnimationFrame(syncCarousels);
    }
    window.addEventListener('resize', queueSync);
})();
