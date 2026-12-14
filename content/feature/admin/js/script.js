/**
 * TZ Portfolio - Feature add-on, article form.
 * Folds each feature box of the list under its title. A new box starts as a copy of the one before it.
 */
(function (document) {
    'use strict';

    var BASE = 'tzportfolio_addon_features',
        CONTROLS = 'input, select, textarea';

    function label(row) {
        var input = row.querySelector('[name$="[title]"]'),
            index = (row.getAttribute('data-group') || '').replace(BASE, ''),
            item = (window.Joomla && Joomla.Text && Joomla.Text._('PLG_CONTENT_FEATURE_ITEM')) || 'Item';

        return input && input.value.trim() !== '' ? input.value.trim() : item + ' ' + (parseInt(index, 10) + 1 || '');
    }

    function groups(row) {
        var container = row.querySelector(':scope > .tz-addon-accordion-container') || row;

        return Array.prototype.slice.call(container.querySelectorAll(':scope > .control-group'));
    }

    // The same fields come in the same order in every row
    function copy(from, to) {
        var source = groups(from), target = groups(to);

        target.forEach(function (group, i) {
            if (!source[i]) {
                return;
            }

            var a = source[i].querySelectorAll(CONTROLS),
                b = group.querySelectorAll(CONTROLS);

            Array.prototype.forEach.call(b, function (control, j) {
                if (!a[j] || control.type === 'file' || control.type !== a[j].type) {
                    return;
                }

                if (control.type === 'checkbox' || control.type === 'radio') {
                    control.checked = a[j].checked;
                } else {
                    control.value = a[j].value;
                }
                control.dispatchEvent(new Event('change', {bubbles: true}));
            });
        });
    }

    function prepare(row, isNew) {
        if (!row || row.getAttribute('data-base-name') !== BASE || row.querySelector(':scope > .tz-addon-accordion-container')) {
            return;
        }

        var previous = row.previousElementSibling;

        if (isNew && previous && previous.getAttribute('data-base-name') === BASE) {
            copy(previous, row);
        }

        var container = document.createElement('div'),
            title = document.createElement('h5'),
            button = document.createElement('button'),
            toolbar = row.querySelector(':scope > .btn-toolbar');

        container.className = 'tz-addon-accordion-container';
        title.className = 'tz-addon-accordion-title';
        button.type = 'button';
        button.textContent = label(row);
        button.setAttribute('aria-expanded', isNew ? 'true' : 'false');
        title.appendChild(button);

        groups(row).forEach(function (group) {
            container.appendChild(group);
        });

        if (toolbar) {
            toolbar.after(title, container);
        } else {
            row.prepend(title, container);
        }

        if (isNew) {
            row.classList.add('active');
        }

        button.addEventListener('click', function () {
            button.setAttribute('aria-expanded', row.classList.toggle('active') ? 'true' : 'false');
        });

        container.addEventListener('input', function (event) {
            if (event.target.matches('[name$="[title]"]')) {
                button.textContent = label(row);
            }
        });
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-base-name="' + BASE + '"]'), function (row) {
            prepare(row, false);
        });
    }

    document.addEventListener('subform-row-add', function (event) {
        prepare(event.detail && event.detail.row, true);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(document);
