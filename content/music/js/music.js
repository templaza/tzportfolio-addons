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
            index = 0,
            repeat = false,
            shuffle = false,
            seeking = false;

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
        show(tracks[0]);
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
