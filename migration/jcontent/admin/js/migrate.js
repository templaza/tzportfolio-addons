/**
 * TZ Portfolio - Joomla Content migration add-on.
 * Runs the migration in small requests, and the buttons of the history.
 */
(function () {
    'use strict';

    function migrate(form) {
        var texts = {},
            start = form.querySelector('[data-tz-jcontent-start]'),
            label = form.querySelector('[data-tz-jcontent-button]'),
            log = form.querySelector('[data-tz-jcontent-log]'),
            summary = form.querySelector('[data-tz-jcontent-summary]'),
            running = false,
            totals, skip;

        try {
            texts = JSON.parse(form.getAttribute('data-tz-jcontent-migrate')) || {};
        } catch (e) {
            texts = {};
        }

        if (!start || !log || !summary) {
            return;
        }

        function line(text, error) {
            var row = document.createElement('div');

            row.textContent = text;
            if (error) {
                row.className = 'text-danger';
            }
            log.appendChild(row);
            log.scrollTop = log.scrollHeight;
        }

        function show(remaining, end) {
            var parts = [
                texts.articles + ': ' + totals.articles,
                texts.categories + ': ' + totals.categories,
                texts.tags + ': ' + totals.tags
            ];

            if (skip.length) {
                parts.push(texts.failed + ': ' + skip.length);
            }
            if (remaining !== null) {
                parts.push(texts.remaining + ': ' + remaining);
            }

            summary.textContent = (end ? end + ' ' : '') + parts.join(' · ');
        }

        function stop(text, error) {
            running = false;
            start.disabled = false;
            Array.prototype.forEach.call(form.querySelectorAll('select'), function (select) {
                select.disabled = false;
            });
            label.textContent = texts.start;
            if (text) {
                line(text, error);
            }
        }

        function step(data) {
            var body = new FormData();

            data.forEach(function (pair) {
                body.append(pair[0], pair[1]);
            });
            skip.forEach(function (id) {
                body.append('jform[skip][]', id);
            });
            body.append('addon_task', 'migrate.run');

            fetch(form.getAttribute('action'), {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(function (response) {
                return response.text().then(function (text) {
                    var json = null;

                    try {
                        json = JSON.parse(text);
                    } catch (e) {
                        json = null;
                    }

                    if (!json || json.success === false || !json.data) {
                        throw new Error(json && json.message ? json.message : texts.error + ' (' + response.status + ')');
                    }

                    return json.data;
                });
            }).then(function (result) {
                var failed = result.failed || [];

                (result.messages || []).forEach(function (message) {
                    line(message, false);
                });

                totals.articles += result.articles || 0;
                totals.categories += result.categories || 0;
                totals.tags += result.tags || 0;
                skip = skip.concat(failed);

                // A request that did nothing must not be repeated for ever
                if (result.more && ((result.articles || 0) + failed.length) > 0) {
                    show(result.remaining, null);
                    step(data);
                    return;
                }

                show(result.more ? result.remaining : 0, result.more ? texts.stopped : texts.finished);
                stop(null, false);
            }).catch(function (error) {
                show(null, texts.stopped);
                stop(error && error.message ? error.message : texts.error, true);
            });
        }

        start.addEventListener('click', function () {
            var data = [];

            if (running) {
                return;
            }

            // The values are read before the lists are disabled
            new FormData(form).forEach(function (value, key) {
                if (key !== 'task' && key !== 'addon_task') {
                    data.push([key, value]);
                }
            });

            running = true;
            totals = {articles: 0, categories: 0, tags: 0};
            skip = [];
            log.textContent = '';
            start.disabled = true;
            Array.prototype.forEach.call(form.querySelectorAll('select'), function (select) {
                select.disabled = true;
            });
            label.textContent = texts.running;
            show(null, null);
            step(data);
        });
    }

    function history(form) {
        Array.prototype.forEach.call(form.querySelectorAll('[data-tz-jcontent-submit]'), function (field) {
            field.addEventListener('change', function () {
                if (form.elements.limitstart) {
                    form.elements.limitstart.value = 0;
                }
                form.submit();
            });
        });

        Array.prototype.forEach.call(form.querySelectorAll('[data-tz-jcontent-purge]'), function (button) {
            button.addEventListener('click', function () {
                var all = button.getAttribute('data-tz-jcontent-purge') === 'all';

                if (!all && !form.querySelector('input[name="cid[]"]:checked')) {
                    window.alert(form.getAttribute('data-select'));
                    return;
                }

                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    return;
                }

                form.elements.purge_all.value = all ? '1' : '0';
                form.elements.addon_task.value = 'dashboard.purge';
                form.submit();
            });
        });
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tz-jcontent-migrate]'), migrate);
        Array.prototype.forEach.call(document.querySelectorAll('[data-tz-jcontent-history]'), history);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
