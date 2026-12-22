/* Import / Export add-on: runs the import in small steps and shows what happened. */
(function (window, document) {
    'use strict';

    function init(form) {
        var mode = form.getAttribute('data-tz-import'),
            strings = JSON.parse(form.getAttribute('data-strings')),
            button = form.querySelector('[type=submit]'),
            input = form.querySelector('[type=file]'),
            found = form.querySelector('[data-found]'),
            progress = form.querySelector('[data-progress]'),
            bar = progress.querySelector('[role=progressbar]'),
            summary = progress.querySelector('[data-summary]'),
            log = progress.querySelector('[data-log]'),
            running = false,
            file = null;

        function send(task, data) {
            return fetch(form.action + '&addon_task=transfer.' + task, {method: 'POST', body: data, credentials: 'same-origin'})
                .then(function (response) {
                    return response.json();
                }, function () {
                    throw new Error(strings.ERROR_REQUEST);
                })
                .catch(function (error) {
                    throw error instanceof SyntaxError ? new Error(strings.ERROR_REQUEST) : error;
                })
                .then(function (answer) {
                    if (!answer.success) {
                        throw new Error(answer.message || strings.ERROR_REQUEST);
                    }

                    return answer.data;
                });
        }

        function line(kind, text) {
            var item = document.createElement('li');

            item.className = {error: 'text-danger', warning: 'text-warning-emphasis'}[kind] || '';
            item.textContent = text;
            log.appendChild(item);
            log.scrollTop = log.scrollHeight;
        }

        function show(counts, state, share) {
            var percent = Math.min(100, Math.round(share * 100));

            summary.textContent = [state].concat(['created', 'updated', 'skipped', 'failed'].filter(function (key) {
                return counts[key];
            }).map(function (key) {
                return strings[key.toUpperCase()] + ': ' + counts[key];
            })).join(' · ');
            bar.setAttribute('aria-valuenow', percent);
            bar.firstElementChild.style.width = percent + '%';
        }

        // The file is read before the import starts, so mistakes show early
        if (input) {
            input.addEventListener('change', function () {
                var data = new FormData(form);

                file = null;
                button.disabled = true;
                found.hidden = true;
                progress.hidden = true;

                if (!input.files.length) {
                    return;
                }

                send('upload', data).then(function (answer) {
                    var texts = [strings.FOUND.replace('%s', answer.total), answer.preview.join(', ') + (answer.total > answer.preview.length ? ' …' : '')];

                    if (answer.unknown.length) {
                        texts.push(strings.UNKNOWN + ' ' + answer.unknown.join(', '));
                    }

                    file = answer;
                    found.className = 'alert alert-' + (answer.unknown.length ? 'warning' : 'info');
                    found.textContent = '';
                    texts.forEach(function (text) {
                        var row = document.createElement('div');

                        row.textContent = text;
                        found.appendChild(row);
                    });
                    found.hidden = false;
                    button.disabled = !answer.total;
                }).catch(function (error) {
                    found.className = 'alert alert-danger';
                    found.textContent = error.message;
                    found.hidden = false;
                });
            });
        }

        form.addEventListener('submit', function (event) {
            var counts = {created: 0, updated: 0, skipped: 0, failed: 0},
                options = new FormData(form),
                skip = [],
                start = 0,
                total = file ? file.total : Number(button.getAttribute('data-total'));

            event.preventDefault();

            if (running || (input && !file)) {
                return;
            }

            running = true;
            button.disabled = true;
            options.delete('file');
            log.textContent = '';
            progress.hidden = false;
            show(counts, strings.RUNNING, 0);

            function step() {
                var data = new FormData();

                options.forEach(function (value, name) {
                    data.append(name, value);
                });

                if (file) {
                    data.append('key', file.key);
                    data.append('start', start);
                } else {
                    skip.forEach(function (id) {
                        data.append('skip[]', id);
                    });
                }

                return send(mode === 'csv' ? 'import' : 'simple', data).then(function (answer) {
                    var count;

                    Object.keys(counts).forEach(function (key) {
                        counts[key] += answer[key];
                    });
                    answer.messages.forEach(function (message) {
                        line(message[0], message[1]);
                    });
                    start = answer.next || 0;
                    skip = skip.concat(answer.failed_rows);
                    count = counts.created + counts.updated + counts.skipped + counts.failed;
                    show(counts, answer.stop ? strings.STOPPED : answer.done ? strings.DONE : strings.RUNNING, answer.done && !answer.stop ? 1 : count / Math.max(1, total));

                    return answer.done ? null : step();
                });
            }

            step().catch(function (error) {
                line('error', error.message);
                show(counts, strings.STOPPED, 0);
            }).then(function () {
                running = false;
                file = null;

                if (input) {
                    input.value = '';
                    found.hidden = true;
                }
            });
        });
    }

    function start() {
        document.querySelectorAll('[data-tz-import]').forEach(init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(window, document);
