/**
 * TZ Portfolio - Form Builder add-on: send the form without leaving the page.
 */
(function () {
    'use strict';

    var failed = function () {
        return (window.Joomla && Joomla.Text && Joomla.Text._('TZPORTFOLIO_FORMBUILDER_SENT_MAIL_FAILED'))
            || 'Your message could not be sent.';
    };

    var show = function (form, type, message) {
        var status = form.querySelector('.tzportfolio-formbuilder-status');
        if (!status) {
            return;
        }
        status.textContent = '';
        if (!message) {
            return;
        }
        var alert = document.createElement('div');
        alert.className = 'alert alert-' + type;
        alert.textContent = message;
        status.appendChild(alert);
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.classList || !form.classList.contains('tzportfolio-form-builder')) {
            return;
        }
        event.preventDefault();

        var button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = true;
        }
        show(form, '', '');

        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) {
            return response.json();
        }).then(function (result) {
            if (result && result.status === 'success') {
                show(form, 'success', result.message);
                form.reset();
                if (result.redirect) {
                    window.location.href = result.redirect;
                }
                return;
            }
            if (result && result.captcha) {
                var sum = form.querySelector('.tzportfolio-formbuilder-recaptcha');
                var answer = form.querySelector('[name="tzportfolio-form-captcha"]');
                if (sum) {
                    sum.textContent = result.captcha;
                }
                if (answer) {
                    answer.value = '';
                }
            }
            show(form, 'danger', (result && result.message) || failed());
        }).catch(function () {
            show(form, 'danger', failed());
        }).then(function () {
            if (button) {
                button.disabled = false;
            }
        });
    });
})();
