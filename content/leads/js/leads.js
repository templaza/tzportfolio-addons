/* Leads add-on: opens the form in a dialog and sends it without leaving the page. Without this script the form is shown in the page. */
(function () {
    'use strict';

    function setup(root) {
        var panel = root.querySelector('.tz-leads__panel');
        var form = root.querySelector('form');
        var open = root.querySelector('.tz-leads__open');
        var close = root.querySelector('.tz-leads__close');
        var status = root.querySelector('.tz-leads__status');
        var submit = form.querySelector('[type=submit]');
        var dialog;

        if (root.dataset.tzReady) {
            return;
        }

        root.dataset.tzReady = '1';

        if (open && window.HTMLDialogElement) {
            dialog = document.createElement('dialog');
            dialog.className = 'tz-leads__dialog';
            dialog.setAttribute('aria-labelledby', panel.id + '-title');
            root.appendChild(dialog);
            dialog.appendChild(panel);
            open.hidden = false;
            close.hidden = false;

            open.addEventListener('click', function () {
                form.classList.remove('is-sent');
                status.textContent = '';
                dialog.showModal();
            });
            close.addEventListener('click', function () {
                dialog.close();
            });
            // A click beside the form closes it
            dialog.addEventListener('mousedown', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            submit.disabled = true;
            status.className = 'tz-leads__status';
            status.textContent = '';

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json();
            }).catch(function () {
                return {success: false, message: Joomla.Text._('PLG_CONTENT_LEADS_ERROR_SEND')};
            }).then(function (answer) {
                submit.disabled = false;
                status.classList.add(answer.success ? 'is-success' : 'is-error');
                status.textContent = answer.message;

                if (answer.success) {
                    form.reset();
                    form.classList.add('is-sent');
                    close.textContent = Joomla.Text._('JCLOSE');
                }

                if (window.turnstile && typeof window.turnstile.reset === 'function') {
                    window.turnstile.reset();
                }
            });
        });
    }

    function init() {
        document.querySelectorAll('.tz-leads').forEach(setup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
