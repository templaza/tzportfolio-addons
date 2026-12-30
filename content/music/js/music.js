/**
 * Player of the Music add-on: one audio or video element and the list of the songs of the album.
 * Without this script the first song plays with the controls of the browser and the list links to the files.
 */
(function () {
    'use strict';

    function time(seconds) {
        if (!isFinite(seconds) || seconds < 0) {
            seconds = 0;
        }

        var total = Math.floor(seconds),
            hours = Math.floor(total / 3600),
            minutes = Math.floor((total % 3600) / 60),
            rest = total % 60;

        return (hours ? hours + ':' + (minutes < 10 ? '0' : '') : '') + minutes + ':' + (rest < 10 ? '0' : '') + rest;
    }

    function parse(text) {
        try {
            return JSON.parse(text) || {};
        } catch (e) {
            return {};
        }
    }

    var NOTES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'],
        FLATS = {'Db': 'C#', 'Eb': 'D#', 'Gb': 'F#', 'Ab': 'G#', 'Bb': 'A#', 'Cb': 'B', 'Fb': 'E', 'E#': 'F', 'B#': 'C', 'H': 'B'},
        // The frets from the lowest string to the highest, x is not played
        SHAPES = {
            guitar: {
                'C': 'x32010', 'C#': 'x46664', 'D': 'xx0232', 'D#': 'x68886', 'E': '022100', 'F': '133211', 'F#': '244322', 'G': '320003',
                'G#': '466544', 'A': 'x02220', 'A#': 'x13331', 'B': 'x24442', 'Cm': 'x35543', 'C#m': 'x46654', 'Dm': 'xx0231', 'D#m': 'x68876',
                'Em': '022000', 'Fm': '133111', 'F#m': '244222', 'Gm': '355333', 'G#m': '466444', 'Am': 'x02210', 'A#m': 'x13321', 'Bm': 'x24432',
                'C7': 'x32310', 'D7': 'xx0212', 'E7': '020100', 'F7': '131211', 'G7': '320001', 'A7': 'x02020', 'B7': 'x21202'
            },
            ukulele: {
                'C': '0003', 'C#': '1114', 'D': '2220', 'D#': '0331', 'E': '4442', 'F': '2010', 'F#': '3121', 'G': '0232', 'G#': '5343',
                'A': '2100', 'A#': '3211', 'B': '4322', 'Cm': '0333', 'C#m': '1104', 'Dm': '2210', 'D#m': '3321', 'Em': '0432', 'Fm': '1013',
                'F#m': '2120', 'Gm': '0231', 'G#m': '4342', 'Am': '2000', 'A#m': '3111', 'Bm': '4222', 'C7': '0001', 'D7': '2223',
                'E7': '1202', 'F7': '2310', 'G7': '0212', 'A7': '0100', 'B7': '2322'
            }
        };

    // [Am7/G] up or down by half steps
    function transpose(chord, steps) {
        return chord.replace(/♯/g, '#').replace(/♭/g, 'b').replace(/(^|\/)([A-H](?:#|b)?)/g, function (all, slash, note) {
            var i = NOTES.indexOf(FLATS[note] || note);

            return i < 0 || !steps ? all : slash + NOTES[(i + steps + 120) % 12];
        });
    }

    // Where the fingers go
    function shape(instrument, chord) {
        var parts = /^([A-H](?:#|b)?)(m(?!aj))?(7)?/.exec(chord) || [],
            root = FLATS[parts[1]] || parts[1],
            frets = SHAPES[instrument] && (SHAPES[instrument][root + (parts[2] || '') + (parts[3] || '')] || SHAPES[instrument][root + (parts[2] || '')]);

        if (!frets) {
            return '';
        }

        var strings = frets.length,
            high = 0,
            low = 99,
            width = (strings - 1) * 10,
            html = '';

        frets.split('').forEach(function (fret) {
            if (fret > 0) {
                high = Math.max(high, fret);
                low = Math.min(low, fret);
            }
        });

        var base = high > 4 ? low : 1, i;

        for (i = 0; i < strings; i++) {
            html += '<path d="M' + (12 + i * 10) + ' 14v44"/>';
        }
        for (i = 0; i < 5; i++) {
            html += '<path d="M12 ' + (14 + i * 11) + 'h' + width + '"' + (i === 0 && base === 1 ? ' stroke-width="3"' : '') + '/>';
        }
        frets.split('').forEach(function (fret, n) {
            var x = 12 + n * 10;

            if (fret > 0) {
                html += '<circle cx="' + x + '" cy="' + (8.5 + (fret - base + 1) * 11) + '" r="4.2"/>';
            } else {
                html += fret === 'x' ? '<path d="M' + (x - 2.5) + ' 5l5 5m0-5l-5 5"/>' : '<circle class="is-open" cx="' + x + '" cy="7.5" r="2.6"/>';
            }
        });

        return '<figure class="tz-lyrics__shape"><svg viewBox="0 0 ' + (width + 24) + ' 62" width="' + (width + 24) + '" height="62">' + html
            + (base > 1 ? '<text x="2" y="23">' + base + '</text>' : '') + '</svg></figure>';
    }

    // The words of one song: a light on the line that is sung, chords in another key, who sings what
    function lyrics(root, seek) {
        if (!root) {
            return null;
        }

        var tools = root.querySelector('.tz-lyrics__tools'),
            sheet = root.querySelector('.tz-lyrics__sheet'),
            lanes = root.querySelector('.tz-lyrics__lanes'),
            shapes = root.querySelector('.tz-lyrics__shapes'),
            output = root.querySelector('.tz-lyrics__key output'),
            chords = Array.prototype.slice.call(root.querySelectorAll('[data-chord]')),
            timed = Array.prototype.slice.call(sheet.querySelectorAll('[data-at]')).map(function (element) {
                return {element: element, at: parseFloat(element.getAttribute('data-at'))};
            }),
            steps = 0,
            current = -1,
            length = 0,
            touched = 0;

        function names() {
            var seen = {};

            chords.forEach(function (element) {
                var name = transpose(element.getAttribute('data-chord'), steps);

                element.textContent = name;
                seen[name] = true;
            });

            if (output) {
                output.textContent = steps > 0 ? '+' + steps : String(steps);
            }
            if (shapes) {
                shapes.innerHTML = '';
                Object.keys(seen).forEach(function (name) {
                    var html = shape(root.getAttribute('data-shapes'), name);

                    if (html) {
                        shapes.insertAdjacentHTML('beforeend', html);
                        var caption = document.createElement('figcaption');

                        caption.textContent = name;
                        shapes.lastElementChild.insertBefore(caption, shapes.lastElementChild.firstChild);
                    }
                });
            }
        }

        if (tools) {
            tools.hidden = false;
            tools.addEventListener('click', function (event) {
                var show = event.target.closest('[data-tz-lyrics-show]'),
                    key = event.target.closest('[data-tz-lyrics-key]');

                if (show) {
                    show.setAttribute('aria-pressed', root.classList.toggle('show-' + show.getAttribute('data-tz-lyrics-show')) ? 'true' : 'false');
                }
                if (key) {
                    steps += parseInt(key.getAttribute('data-tz-lyrics-key'), 10);
                    steps = steps > 6 ? steps - 12 : (steps < -5 ? steps + 12 : steps);
                    names();
                }
            });
        }

        names();

        Array.prototype.forEach.call(root.querySelectorAll('.tz-lyrics__time'), function (button) {
            button.hidden = false;
        });

        root.addEventListener('click', function (event) {
            var target = event.target.closest('[data-at]');

            // Not while words are being marked
            if (target && !event.target.closest('.tz-lyrics__tools') && !String(window.getSelection ? window.getSelection() : '')) {
                seek(parseFloat(target.getAttribute('data-at')) + 0.01);
            }
        });

        ['wheel', 'touchmove', 'pointerdown'].forEach(function (name) {
            sheet.addEventListener(name, function () {
                touched = Date.now();
            }, {passive: true});
        });

        return {
            at: function (seconds, total, playing) {
                var now = -1, i;

                for (i = 0; i < timed.length && timed[i].at <= seconds + 0.02; i++) {
                    now = i;
                }

                if (lanes) {
                    if (total && total !== length) {
                        length = total;
                        lanes.style.setProperty('--tz-end', total);
                    }
                    lanes.style.setProperty('--tz-now', seconds);
                }

                if (!playing && seconds < 0.1) {
                    now = -1;
                }
                if (now === current) {
                    return;
                }
                if (timed[current]) {
                    timed[current].element.classList.remove('is-now');
                }

                current = now;

                if (!timed[now]) {
                    return;
                }

                timed[now].element.classList.add('is-now');

                // Only the box of the words is moved, never the page, and not while the visitor reads somewhere else
                if (playing && sheet.scrollHeight > sheet.clientHeight + 4 && Date.now() - touched > 4000) {
                    var line = timed[now].element.getBoundingClientRect(),
                        box = sheet.getBoundingClientRect(),
                        still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    sheet.scrollTo({top: sheet.scrollTop + line.top - box.top - (box.height - line.height) * 0.38, behavior: still ? 'auto' : 'smooth'});
                }
            }
        };
    }

    function player(root) {
        if (root.getAttribute('data-tz-music-ready')) {
            return;
        }
        root.setAttribute('data-tz-music-ready', '1');

        var media = root.querySelector('.tz-music__media'),
            bar = root.querySelector('.tz-music__bar'),
            items = Array.prototype.slice.call(root.querySelectorAll('.tz-music__item'));

        if (!media || !bar || !items.length) {
            return;
        }

        var config = parse(root.getAttribute('data-tz-music')),
            tracks = items.map(function (item) {
                return parse(item.getAttribute('data-tz-music-track'));
            }),
            stage = root.querySelector('.tz-music__stage'),
            cover = root.querySelector('.tz-music__cover'),
            title = root.querySelector('.tz-music__title'),
            description = root.querySelector('.tz-music__description'),
            seek = root.querySelector('.tz-music__seek'),
            volume = root.querySelector('.tz-music__volume'),
            current = root.querySelector('.tz-music__time--current'),
            duration = root.querySelector('.tz-music__time--duration'),
            index = Math.max(0, Math.min(items.length - 1, parseInt(config.start, 10) || 0)),
            repeat = false,
            shuffle = false,
            seeking = false,
            sheets = Array.prototype.map.call(root.querySelectorAll('[data-tz-music-lyrics]'), function (element) {
                var i = parseInt(element.getAttribute('data-tz-music-lyrics'), 10);

                return {
                    element: element,
                    index: i,
                    lyrics: lyrics(element.querySelector('[data-tz-lyrics]'), function (seconds) {
                        jump(i, seconds);
                    })
                };
            });

        // From a line or a block of the words to this place of the song
        function jump(i, seconds) {
            function go() {
                media.removeEventListener('loadedmetadata', go);
                media.currentTime = seconds;
                play();
            }

            if (i !== index) {
                load(i, false);
            }
            if (media.readyState > 0) {
                go();
            } else {
                media.addEventListener('loadedmetadata', go);
                media.load();
            }
        }

        function button(action) {
            return root.querySelector('[data-tz-music-action="' + action + '"]');
        }

        function label(action, pressed) {
            var element = button(action);

            if (element) {
                element.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            }
        }

        function play() {
            var promise = media.play();

            // The browser may refuse to start without a click
            if (promise && typeof promise.catch === 'function') {
                promise.catch(function () {});
            }
        }

        // The words of the song that plays; the words of the other songs wait
        function words() {
            sheets.forEach(function (sheet) {
                sheet.element.classList.toggle('is-current', sheet.index === index);
                sheet.element.hidden = sheet.index !== index;
            });
            root.classList.toggle('has-words', sheets.some(function (sheet) {
                return sheet.index === index;
            }));
        }

        function show(track) {
            var picture = !track.video && track.poster;

            if (track.video) {
                media.removeAttribute('data-audio');
            } else {
                media.setAttribute('data-audio', '1');
            }

            if (media.tagName === 'VIDEO') {
                if (track.video && track.poster) {
                    media.setAttribute('poster', track.poster);
                } else {
                    media.removeAttribute('poster');
                }
            }

            if (cover) {
                cover.hidden = !picture;
                if (picture) {
                    cover.src = track.poster;
                }
            }

            if (stage) {
                if (track.video || picture) {
                    stage.removeAttribute('data-empty');
                } else {
                    stage.setAttribute('data-empty', '1');
                }
            }

            if (title) {
                title.textContent = track.title || '';
            }

            if (description) {
                var text = items[index].querySelector('.tz-music__text');

                // The text was cleaned on the server
                description.innerHTML = text ? text.innerHTML : '';
            }

            items.forEach(function (item, i) {
                var link = item.querySelector('.tz-music__track');

                item.classList.toggle('is-current', i === index);
                if (link) {
                    if (i === index) {
                        link.setAttribute('aria-current', 'true');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                }
            });

            words();
        }

        function load(i, start) {
            var track = tracks[i];

            if (!track || !track.sources || !track.sources.length) {
                return;
            }

            index = i;
            media.pause();

            while (media.firstChild) {
                media.removeChild(media.firstChild);
            }

            track.sources.forEach(function (source) {
                var element = document.createElement('source');

                element.src = source.src;
                if (source.type) {
                    element.type = source.type;
                }
                media.appendChild(element);
            });

            media.load();
            show(track);
            progress();

            // The address of the songbook names the song that is open
            if (config.book && track.alias && window.history.replaceState && window.URL) {
                var address = new URL(window.location.href);

                address.searchParams.set('song', track.alias);
                window.history.replaceState(window.history.state, '', address);
            }

            if (start) {
                play();
            }
        }

        function other() {
            if (tracks.length < 2) {
                return index;
            }

            var i = Math.floor(Math.random() * (tracks.length - 1));

            return i >= index ? i + 1 : i;
        }

        function next(byUser) {
            if (shuffle) {
                return load(other(), true);
            }
            if (index + 1 < tracks.length) {
                return load(index + 1, true);
            }
            if (repeat || byUser) {
                return load(0, true);
            }

            // The end of the album
            load(0, false);
        }

        function previous() {
            if (media.currentTime > 3) {
                media.currentTime = 0;
                return;
            }

            load(shuffle ? other() : (index > 0 ? index - 1 : tracks.length - 1), true);
        }

        function progress() {
            var total = isFinite(media.duration) ? media.duration : 0;

            if (current) {
                current.textContent = time(media.currentTime);
            }
            if (duration) {
                duration.textContent = time(total);
            }
            if (seek && !seeking) {
                seek.value = total ? Math.round(media.currentTime / total * 1000) : 0;
                seek.setAttribute('aria-valuetext', time(media.currentTime) + ' / ' + time(total));
            }

            follow();
        }

        function follow() {
            sheets.forEach(function (sheet) {
                if (sheet.index === index && sheet.lyrics) {
                    sheet.lyrics.at(media.currentTime, isFinite(media.duration) ? media.duration : 0, !media.paused);
                }
            });
        }

        // While the song plays the words keep up with every frame, not only with the event that comes four times a second
        function run() {
            if (!media.paused && !media.ended) {
                follow();
                window.requestAnimationFrame(run);
            }
        }

        function sound() {
            root.classList.toggle('is-muted', media.muted || media.volume === 0);
            label('mute', media.muted || media.volume === 0);

            if (volume && !media.muted) {
                volume.value = media.volume;
            }
        }

        var actions = {
            play: function () {
                if (media.paused) {
                    play();
                } else {
                    media.pause();
                }
            },
            stop: function () {
                media.pause();
                media.currentTime = 0;
            },
            next: function () {
                next(true);
            },
            previous: previous,
            mute: function () {
                media.muted = !media.muted;
            },
            repeat: function () {
                repeat = !repeat;
                label('repeat', repeat);
            },
            shuffle: function () {
                shuffle = !shuffle;
                label('shuffle', shuffle);
            },
            fullscreen: function () {
                var request = media.requestFullscreen || media.webkitRequestFullscreen || media.webkitEnterFullscreen;

                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else if (request) {
                    request.call(media);
                }
            }
        };

        bar.addEventListener('click', function (event) {
            var element = event.target.closest('[data-tz-music-action]');

            if (element && actions[element.getAttribute('data-tz-music-action')]) {
                actions[element.getAttribute('data-tz-music-action')]();
            }
        });

        items.forEach(function (item, i) {
            var link = item.querySelector('.tz-music__track');

            if (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    if (i === index) {
                        actions.play();
                    } else {
                        load(i, true);
                    }
                });
            }
        });

        if (seek) {
            seek.addEventListener('input', function () {
                seeking = true;
                if (current && isFinite(media.duration)) {
                    current.textContent = time(seek.value / 1000 * media.duration);
                }
            });
            seek.addEventListener('change', function () {
                if (isFinite(media.duration)) {
                    media.currentTime = seek.value / 1000 * media.duration;
                }
                seeking = false;
            });
        }

        if (volume) {
            volume.addEventListener('input', function () {
                media.muted = false;
                media.volume = Math.max(0, Math.min(1, parseFloat(volume.value) || 0));
            });
        }

        media.addEventListener('play', function () {
            root.classList.add('is-playing');
            if (sheets.length) {
                window.requestAnimationFrame(run);
            }

            var element = button('play');

            if (element && element.getAttribute('data-pause')) {
                element.setAttribute('aria-label', element.getAttribute('data-pause'));
            }
        });
        media.addEventListener('pause', function () {
            root.classList.remove('is-playing');

            var element = button('play');

            if (element && element.getAttribute('data-play')) {
                element.setAttribute('aria-label', element.getAttribute('data-play'));
            }
        });
        media.addEventListener('timeupdate', progress);
        media.addEventListener('durationchange', progress);
        media.addEventListener('loadedmetadata', progress);
        media.addEventListener('volumechange', sound);
        media.addEventListener('ended', function () {
            if (repeat && tracks.length === 1) {
                media.currentTime = 0;
                play();
            } else if (tracks.length > 1) {
                next(false);
            }
        });

        // The buttons of the add-on take over from the controls of the browser
        media.removeAttribute('controls');
        media.volume = typeof config.volume === 'number' ? Math.max(0, Math.min(1, config.volume)) : 0.8;
        bar.hidden = false;
        root.classList.add('is-ready');
        show(tracks[index]);
        sound();
        progress();

        if (config.autoplay) {
            play();
        }
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tz-music]'), player);

        Array.prototype.forEach.call(document.querySelectorAll('[data-tz-music-back]'), function (element) {
            if (element.getAttribute('data-tz-music-ready') || window.history.length < 2) {
                return;
            }
            element.setAttribute('data-tz-music-ready', '1');
            element.hidden = false;
            element.addEventListener('click', function () {
                window.history.back();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
