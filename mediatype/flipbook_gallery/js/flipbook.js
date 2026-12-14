/**
 * Flipbook Gallery add-on: turns a list of pages into a book. No library needed.
 *
 * Markup: [data-tz-flipbook] > [data-tz-flipbook-book] > [data-tz-flipbook-page]...
 * Optional controls inside [data-tz-flipbook]: [data-tz-flipbook-prev], [data-tz-flipbook-next], select[data-tz-flipbook-select].
 */
(function (root, factory) {
    'use strict';

    var api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.TZFlipbook = api;
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    /** Number of leaves for a number of pages: two pages on each leaf. */
    function leafCount(pages) {
        return Math.ceil(Math.max(0, pages) / 2);
    }

    /** Number of turned leaves that shows a page (counted from 0): page 0 is on the front of leaf 0. */
    function turnedFor(page, pages) {
        var max = leafCount(pages);

        return Math.max(0, Math.min(max, Math.ceil(page / 2)));
    }

    /** Stacking order of a leaf: the turned ones pile up on one side, the others on the other. */
    function zIndex(leaf, turned, leaves) {
        return leaf < turned ? leaf + 1 : leaves - leaf;
    }

    function create(element) {
        var book = element.querySelector('[data-tz-flipbook-book]');
        var pages = book ? Array.prototype.slice.call(book.querySelectorAll('[data-tz-flipbook-page]')) : [];

        if (!book || !pages.length || book.classList.contains('is-ready')) {
            return null;
        }

        var rtl = element.classList.contains('tz-flipbook--rtl');
        var prev = element.querySelector('[data-tz-flipbook-prev]');
        var next = element.querySelector('[data-tz-flipbook-next]');
        var select = element.querySelector('select[data-tz-flipbook-select]');
        var leaves = [];
        var turned = 0;

        for (var i = 0; i < pages.length; i += 2) {
            var leaf = document.createElement('div');

            leaf.className = 'tz-flipbook__leaf';
            leaf.appendChild(pages[i]);

            if (pages[i + 1]) {
                leaf.appendChild(pages[i + 1]);
            }

            book.appendChild(leaf);
            leaves.push(leaf);
        }

        book.classList.add('is-ready');

        // A book with an odd number of pages ends on its last leaf, still unturned
        var last = pages.length % 2 === 1 ? leaves.length - 1 : leaves.length;

        function update() {
            leaves.forEach(function (leaf, index) {
                leaf.classList.toggle('is-flipped', index < turned);
                leaf.style.zIndex = zIndex(index, turned, leaves.length);
            });

            // Pages that are not visible must not take keyboard focus
            pages.forEach(function (page, index) {
                var visible = index === turned * 2 - 1 || index === turned * 2;

                page.toggleAttribute('inert', !visible);
            });

            book.classList.toggle('is-start', turned === 0);
            book.classList.toggle('is-end', turned === leaves.length);

            if (prev) {
                prev.hidden = false;
                prev.disabled = turned === 0;
            }

            if (next) {
                next.hidden = false;
                next.disabled = turned === last;
            }

            if (select) {
                // The page on the right of the open book, or the last page when the book is closed at the end
                select.value = String(Math.min(pages.length - 1, turned * 2));
            }
        }

        function go(value) {
            turned = Math.max(0, Math.min(last, value));
            update();
        }

        function turn(step) {
            // A leaf being turned lies above the others until the next update
            var index = step > 0 ? turned : turned - 1;

            if (leaves[index]) {
                leaves[index].style.zIndex = leaves.length + 1;
            }

            var target = turned + step;

            window.requestAnimationFrame(function () {
                go(target);
            });
        }

        if (prev) {
            prev.addEventListener('click', function () {
                turn(-1);
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                turn(1);
            });
        }

        if (select) {
            select.addEventListener('change', function () {
                go(turnedFor(parseInt(select.value, 10) || 0, pages.length));
            });
        }

        // A click on a page turns it; links on the page keep working
        leaves.forEach(function (leaf, index) {
            leaf.addEventListener('click', function (event) {
                if (event.target.closest('a, button, select, input')) {
                    return;
                }

                turn(index < turned ? -1 : 1);
            });
        });

        element.addEventListener('keydown', function (event) {
            if (event.target.closest('select, input, textarea')) {
                return;
            }

            if (event.key === 'ArrowRight') {
                turn(rtl ? -1 : 1);
            } else if (event.key === 'ArrowLeft') {
                turn(rtl ? 1 : -1);
            }
        });

        go(0);

        return {
            go: go,
            turn: turn,
            turned: function () {
                return turned;
            }
        };
    }

    function initAll(scope) {
        Array.prototype.forEach.call((scope || document).querySelectorAll('[data-tz-flipbook]'), create);
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                initAll();
            });
        } else {
            initAll();
        }
    }

    return {leafCount: leafCount, turnedFor: turnedFor, zIndex: zIndex, create: create, initAll: initAll};
});
