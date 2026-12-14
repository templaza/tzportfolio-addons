/**
 * Price range of the Pricing field: two sliders on one track. Without this script the two sliders
 * still work, one under the other.
 */
(function () {
    'use strict';

    function format(number, options) {
        var fixed = Math.abs(number).toFixed(options.decimals || 0).split('.'),
            whole = fixed[0].replace(/\B(?=(\d{3})+(?!\d))/g, options.thousands || ''),
            text = (number < 0 ? '-' : '') + whole + (fixed[1] ? (options.point || '.') + fixed[1] : '');

        return options.before ? (options.symbol || '') + text : text + (options.symbol || '');
    }

    function range(root) {
        if (root.getAttribute('data-tz-pricing-ready')) {
            return;
        }
        root.setAttribute('data-tz-pricing-ready', '1');

        var min = root.querySelector('.tz-pricing-search__input--min'),
            max = root.querySelector('.tz-pricing-search__input--max'),
            track = root.querySelector('.tz-pricing-search__track'),
            amount = root.querySelector('.tz-pricing-search__amount'),
            options = {};

        if (!min || !max || !track) {
            return;
        }

        try {
            options = JSON.parse(root.getAttribute('data-tz-pricing')) || {};
        } catch (e) {
            options = {};
        }

        function update(changed) {
            var low = parseFloat(min.value),
                high = parseFloat(max.value),
                from = parseFloat(min.min),
                to = parseFloat(min.max),
                size = to - from;

            // The handles do not cross: the one that moves stops at the other
            if (low > high) {
                if (changed === max) {
                    max.value = low;
                    high = low;
                } else {
                    min.value = high;
                    low = high;
                }
            }

            track.style.setProperty('--tz-pricing-from', (size > 0 ? (low - from) / size * 100 : 0) + '%');
            track.style.setProperty('--tz-pricing-to', (size > 0 ? (high - from) / size * 100 : 100) + '%');

            // With both handles at the top only the lower one can move back
            min.style.zIndex = low >= to ? 2 : '';

            min.setAttribute('aria-valuetext', format(low, options));
            max.setAttribute('aria-valuetext', format(high, options));

            if (amount) {
                amount.textContent = format(low, options) + ' - ' + format(high, options);
            }
        }

        min.addEventListener('input', function () {
            update(min);
        });
        max.addEventListener('input', function () {
            update(max);
        });

        root.classList.add('is-ready');
        update(null);
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tz-pricing]'), range);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
