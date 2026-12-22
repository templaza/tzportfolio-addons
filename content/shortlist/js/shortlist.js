/* Shortlist add-on: keeps the ids of projects in this browser. Nothing is sent before the visitor opens the page or sends the form. */
(function () {
    'use strict';

    var options = Joomla.getOptions('tz_portfolio.shortlist', {});
    var memory = [];
    var bar;

    function text(key) {
        return Joomla.Text._('PLG_CONTENT_SHORTLIST_' + key);
    }

    /* The list */

    function clean(list) {
        return (Array.isArray(list) ? list : []).map(Number).filter(function (id, index, all) {
            return id > 0 && Number.isInteger(id) && all.indexOf(id) === index;
        }).slice(0, options.max);
    }

    function read() {
        try {
            return clean(JSON.parse(localStorage.getItem(options.key) || '[]'));
        } catch (error) {
            return memory;
        }
    }

    function write(list) {
        memory = clean(list);

        try {
            localStorage.setItem(options.key, JSON.stringify(memory));
        } catch (error) {
            // The browser does not keep it: the list lives as long as the page
        }

        update();
    }

    /* The buttons */

    // Puts the heart on the image of a card. In a card without an image it stays below the text
    function place(button) {
        var box = button.closest('.tz-shortlist--image');
        var item = box && box.closest('[data-tp-id]');
        var card = item && item.firstElementChild;
        var media = card && card.querySelector('.tp-card__media, .tp-card__visual');

        if (!media || box.parentNode === card || !media.querySelector('img, video, iframe')) {
            return;
        }

        if (getComputedStyle(card).position === 'static') {
            card.style.position = 'relative';
        }

        box.classList.add('tz-shortlist--card');
        card.appendChild(box);
    }

    function paint(button, list) {
        var on = list.indexOf(Number(button.dataset.tzShortlist)) !== -1;

        if (button.hidden) {
            place(button);
        }

        button.hidden = false;
        button.classList.toggle('is-on', on);
        button.querySelector('.tz-shortlist__text').textContent = text(on ? 'ADDED' : 'ADD');
        button.setAttribute('aria-label', text(on ? 'REMOVE_LABEL' : 'ADD_LABEL').replace('%s', button.dataset.tzTitle));
        button.title = text(on ? 'ADDED' : 'ADD');
    }

    function update() {
        var list = read();

        document.querySelectorAll('[data-tz-shortlist]').forEach(function (button) {
            paint(button, list);
        });

        if (bar) {
            bar.hidden = !list.length;
            bar.querySelector('.tz-shortlist-bar__count').textContent = list.length;
            bar.setAttribute('aria-label', text('OPEN_LABEL').replace('%d', list.length));
        }

        document.dispatchEvent(new CustomEvent('tz-shortlist:change', {detail: {ids: list}}));
    }

    function toggle(button) {
        var id = Number(button.dataset.tzShortlist);
        var list = read();
        var before = list.slice();
        var index = list.indexOf(id);

        if (index !== -1) {
            list.splice(index, 1);
            write(list);
            document.dispatchEvent(new CustomEvent('tz-shortlist:removed', {detail: {title: button.dataset.tzTitle, before: before}}));

            return;
        }

        if (list.length >= options.max) {
            window.alert(text('FULL').replace('%d', options.max));

            return;
        }

        list.push(id);
        write(list);
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-tz-shortlist]') : null;

        if (button) {
            // A card can be a link
            event.preventDefault();
            event.stopPropagation();
            toggle(button);
        }
    }, true);

    /* The button that opens the page */

    function addBar() {
        if (!options.floating || document.querySelector('.tz-shortlist-page')) {
            return;
        }

        bar = document.createElement('a');
        bar.className = 'tz-shortlist-bar tz-shortlist-bar--' + options.floating;
        bar.href = options.url;
        bar.hidden = true;
        bar.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 20.3 4.6 13a4.9 4.9 0 0 1 0-6.9 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.9 4.9 0 0 1 0 6.9z"/></svg><span></span><span class="tz-shortlist-bar__count"></span>';
        bar.children[1].textContent = text('TITLE');
        document.body.appendChild(bar);
    }

    /* The page */

    function setupPage(page) {
        var shared = clean((page.dataset.tzShared || '').split(','));
        var parts = {};
        var shown = shared.slice();
        var request = 0;

        page.querySelectorAll('[data-tz-part]').forEach(function (part) {
            parts[part.dataset.tzPart] = part;
        });

        // A link to the list of this browser is not a shared one
        if (shared.length && shared.slice().sort().join() === read().sort().join()) {
            shared = [];
            history.replaceState(null, '', options.url);
        }

        function say(message, undo) {
            parts.status.textContent = message;

            if (undo) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'tz-shortlist-page__undo';
                button.textContent = text('UNDO');
                button.addEventListener('click', function () {
                    parts.status.textContent = '';
                    write(undo);
                });
                parts.status.append(' ', button);
            }
        }

        function setTitle(title) {
            var about = page.querySelector('.tz-leads__project strong');
            var input = page.querySelector('[name="tz_shortlist"]');

            if (about && title) {
                about.textContent = title;
            }

            if (input) {
                input.value = shown.join(',');
            }
        }

        function state() {
            parts.shared.hidden = !shared.length;
            parts.actions.hidden = !shown.length;
            parts.empty.hidden = shown.length > 0;
            page.querySelector('[data-tz-do="clear"]').hidden = shared.length > 0;
        }

        // Asks for the cards again: the server decides what this visitor may see
        function load(list) {
            var current = ++request;

            if (!list.length) {
                shown = [];
                parts.list.replaceChildren();
                state();

                return;
            }

            fetch(options.items + (options.items.indexOf('?') === -1 ? '?' : '&') + 'ids=' + list.join(','), {credentials: 'same-origin'}).then(function (response) {
                if (!response.ok) {
                    throw new Error(response.status);
                }

                return response.json();
            }).then(function (answer) {
                if (current !== request) {
                    return;
                }

                shown = answer.ids;
                parts.list.innerHTML = answer.html;
                setTitle(answer.title);
                state();

                // Projects that are gone
                if (answer.ids.length !== list.length) {
                    write(read().filter(function (id) {
                        return list.indexOf(id) === -1 || answer.ids.indexOf(id) !== -1;
                    }));
                } else {
                    update();
                }
            }).catch(function () {
                if (current === request) {
                    say(text('ERROR_LOAD'));
                }
            });
        }

        document.addEventListener('tz-shortlist:change', function (event) {
            if (!shared.length && event.detail.ids.join() !== shown.join()) {
                load(event.detail.ids);
            }
        });

        page.addEventListener('click', function (event) {
            var button = event.target.closest('[data-tz-do]');
            var list = read();
            var link;

            if (!button) {
                return;
            }

            if (button.dataset.tzDo === 'clear') {
                write([]);
                say(text('REMOVED_ALL'), list);
                parts.status.querySelector('button').focus();
            } else if (button.dataset.tzDo === 'keep') {
                list = list.concat(shared);
                shared = [];
                history.replaceState(null, '', options.url);
                write(list);
                state();
            } else if (button.dataset.tzDo === 'copy') {
                link = new URL(options.url, location.href);
                link.searchParams.set('ids', shown.join(','));
                link = link.href.replace(/%2C/g, ',');

                (navigator.clipboard ? navigator.clipboard.writeText(link) : Promise.reject()).then(function () {
                    say(text('COPIED'));
                }).catch(function () {
                    window.prompt(text('COPY_PROMPT'), link);
                });
            }
        });

        document.addEventListener('tz-shortlist:removed', function (event) {
            if (!shared.length) {
                say(text('REMOVED').replace('%s', event.detail.title), event.detail.before);
                // The heart goes away with the card
                parts.status.querySelector('button').focus();
            }
        });

        state();

        if (shared.length) {
            setTitle('');
        } else {
            load(read());
        }
    }

    function init() {
        var page = document.querySelector('.tz-shortlist-page');

        addBar();

        if (page) {
            setupPage(page);
        }

        update();

        // Cards that Load more or a filter adds later
        new MutationObserver(function (changes) {
            var list;

            changes.forEach(function (change) {
                change.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1) {
                        (node.matches('[data-tz-shortlist]') ? [node] : node.querySelectorAll('[data-tz-shortlist]')).forEach(function (button) {
                            list = list || read();
                            paint(button, list);
                        });
                    }
                });
            });
        }).observe(document.body, {childList: true, subtree: true});

        // Another tab changed the list
        window.addEventListener('storage', function (event) {
            if (event.key === options.key) {
                update();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
