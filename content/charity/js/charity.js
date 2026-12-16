/**
 * Charity add-on: the countdown of an event and the donation dialog.
 */
(function (root, factory) {
    var api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }

    if (root && root.document) {
        // Loaded again with items from "Load more": the first copy already watches the page
        if (root.TZCharity) {
            return;
        }
        root.TZCharity = api;

        var start = function () {
            api.init(root.document, root);

            // Items added later (load more, infinite scroll, filters) get their countdown too
            if (typeof root.MutationObserver === 'function' && root.document.body) {
                var pending = false;

                var selector = '[data-tz-charity-countdown], [data-tz-charity-open], [data-tz-charity-form]';

                new root.MutationObserver(function (mutations) {
                    var added = mutations.some(function (mutation) {
                        return Array.prototype.some.call(mutation.addedNodes, function (node) {
                            return node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector) !== null);
                        });
                    });

                    if (pending || !added) {
                        return;
                    }
                    pending = true;
                    root.setTimeout(function () {
                        pending = false;
                        api.init(root.document, root);
                    }, 50);
                }).observe(root.document.body, {childList: true, subtree: true});
            }
        };

        if (root.document.readyState === 'loading') {
            root.document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';

    /** Days, hours, minutes and seconds left of a number of seconds. */
    function split(seconds) {
        seconds = Math.max(0, Math.floor(seconds));

        return {
            days: Math.floor(seconds / 86400),
            hours: Math.floor((seconds % 86400) / 3600),
            minutes: Math.floor((seconds % 3600) / 60),
            seconds: seconds % 60
        };
    }

    function pad(number) {
        return number < 10 ? '0' + number : String(number);
    }

    /**
     * The amount to donate: the typed one when there is one, otherwise the chosen one.
     * Returns {amount: '12.50'} or {error: 'select' | 'number'}.
     */
    function readAmount(custom, checked) {
        custom = String(custom === undefined || custom === null ? '' : custom).trim().replace(',', '.');

        if (custom !== '') {
            if (!/^\d{1,9}(\.\d{1,2})?$/.test(custom) || parseFloat(custom) <= 0) {
                return {error: 'number'};
            }

            return {amount: parseFloat(custom).toFixed(2)};
        }

        if (checked === undefined || checked === null || checked === '' || !(parseFloat(checked) > 0)) {
            return {error: 'select'};
        }

        return {amount: parseFloat(checked).toFixed(2)};
    }

    function countdown(element, win) {
        var end = parseInt(element.getAttribute('data-end'), 10) * 1000;
        var units = {};

        Array.prototype.forEach.call(element.querySelectorAll('[data-unit]'), function (unit) {
            units[unit.getAttribute('data-unit')] = unit;
        });

        if (!end) {
            return;
        }

        var timer = null;
        var tick = function () {
            var left = split((end - Date.now()) / 1000);

            Object.keys(units).forEach(function (name) {
                units[name].textContent = pad(left[name]);
            });

            if (end <= Date.now() && timer !== null) {
                win.clearInterval(timer);
            }
        };

        tick();
        timer = win.setInterval(tick, 1000);
    }

    /** Elements not set up yet; each one is set up only once. */
    function fresh(doc, selector) {
        return Array.prototype.filter.call(doc.querySelectorAll(selector), function (element) {
            if (element.hasAttribute('data-tz-charity-ready')) {
                return false;
            }
            element.setAttribute('data-tz-charity-ready', '');

            return true;
        });
    }

    function init(doc, win) {
        fresh(doc, '[data-tz-charity-countdown]').forEach(function (element) {
            countdown(element, win);
        });

        fresh(doc, '[data-tz-charity-open]').forEach(function (button) {
            var dialog = doc.getElementById(button.getAttribute('data-tz-charity-open'));

            if (!dialog) {
                return;
            }

            button.addEventListener('click', function () {
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else {
                    dialog.setAttribute('open', '');
                }
            });

            Array.prototype.forEach.call(dialog.querySelectorAll('[data-tz-charity-close]'), function (close) {
                close.addEventListener('click', function () {
                    if (typeof dialog.close === 'function') {
                        dialog.close();
                    } else {
                        dialog.removeAttribute('open');
                    }
                });
            });

            // A click on the backdrop closes the dialog
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog && typeof dialog.close === 'function') {
                    dialog.close();
                }
            });
        });

        fresh(doc, '[data-tz-charity-form]').forEach(function (form) {
            var custom = form.querySelector('[name="amount_custom"]');
            var error = form.querySelector('[data-tz-charity-error]');
            var radios = form.querySelectorAll('[name="amount_check"]');

            // Typing an amount clears the chosen one, and the other way round
            if (custom) {
                custom.addEventListener('input', function () {
                    if (custom.value.trim() !== '') {
                        Array.prototype.forEach.call(radios, function (radio) {
                            radio.checked = false;
                        });
                    }
                });
            }

            Array.prototype.forEach.call(radios, function (radio) {
                radio.addEventListener('change', function () {
                    if (custom) {
                        custom.value = '';
                    }
                });
            });

            form.addEventListener('submit', function (event) {
                var checked = form.querySelector('[name="amount_check"]:checked');
                var result = readAmount(custom ? custom.value : '', checked ? checked.value : '');

                if (result.error) {
                    event.preventDefault();

                    if (error) {
                        error.textContent = error.getAttribute('data-' + result.error) || '';
                        error.hidden = false;
                    }

                    return;
                }

                if (error) {
                    error.hidden = true;
                }

                form.querySelector('[name="amount"]').value = result.amount;

                // Only PayPal's own fields are sent
                if (custom) {
                    custom.disabled = true;
                }
                Array.prototype.forEach.call(radios, function (radio) {
                    radio.disabled = true;
                });
            });
        });
    }

    return {split: split, pad: pad, readAmount: readAmount, init: init};
});
