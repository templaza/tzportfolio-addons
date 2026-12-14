/**
 * TZ Portfolio - Colors add-on: a click on a color copies its code.
 */
(function () {
    'use strict';

    function copy(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        // Pages without https have no clipboard API
        return new Promise(function (resolve, reject) {
            var field = document.createElement('textarea'), done = false;

            field.value = text;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.opacity = '0';
            document.body.appendChild(field);
            field.select();

            try {
                done = document.execCommand('copy');
            } catch (e) {
                done = false;
            }

            document.body.removeChild(field);

            if (done) {
                resolve();
            } else {
                reject();
            }
        });
    }

    document.addEventListener('click', function (event) {
        var chip = event.target instanceof Element ? event.target.closest('.tz-colors__chip') : null;

        if (!chip) {
            return;
        }

        var box = chip.closest('.tz-colors'), color = chip.getAttribute('data-color') || '';

        if (!box || !color) {
            return;
        }

        copy(color).then(function () {
            var status = box.querySelector('.tz-colors__status');

            if (!status) {
                return;
            }

            status.textContent = (box.getAttribute('data-copied') || '%s').replace('%s', color);
            status.classList.add('is-visible');
            window.clearTimeout(status.tzColorsTimer);
            status.tzColorsTimer = window.setTimeout(function () {
                status.classList.remove('is-visible');
                status.textContent = '';
            }, 2500);
        }, function () {});
    });
})();
