/**
 * TZ Portfolio - Google Map add-on.
 * Loads the Google Maps JavaScript API once and draws every map of the page.
 */
(function (window, document) {
    'use strict';

    var SELECTOR = '[data-tz-googlemap]';

    function read(el) {
        try {
            return JSON.parse(el.getAttribute('data-tz-googlemap')) || null;
        } catch (e) {
            return null;
        }
    }

    function draw(el) {
        var config = read(el);

        if (!config || el.getAttribute('data-tz-googlemap-ready')) {
            return;
        }
        el.setAttribute('data-tz-googlemap-ready', '1');

        var position = {lat: config.lat, lng: config.lng},
            map = new window.google.maps.Map(el, {
                zoom: config.zoom,
                center: position,
                scrollwheel: !!config.wheel,
                draggable: !!config.draggable,
                mapTypeControl: false,
                scaleControl: false,
                styles: config.color ? [{stylers: [{hue: config.color}, {gamma: 1}]}] : []
            }),
            marker = {position: position, map: map};

        if (config.title) {
            marker.title = config.title;
        }
        if (config.icon) {
            marker.icon = config.icon;
        }

        new window.google.maps.Marker(marker);
    }

    function drawAll() {
        Array.prototype.forEach.call(document.querySelectorAll(SELECTOR), draw);
    }

    function load() {
        var first = document.querySelector(SELECTOR),
            config = first ? read(first) : null;

        if (!config) {
            return;
        }

        if (window.google && window.google.maps && window.google.maps.Map) {
            drawAll();
            return;
        }

        if (document.querySelector('script[data-tz-googlemap-api]')) {
            return;
        }

        var script = document.createElement('script');

        script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(config.key)
            + '&loading=async&callback=tzPortfolioGoogleMapReady';
        script.async = true;
        script.setAttribute('data-tz-googlemap-api', '1');
        document.head.appendChild(script);
    }

    window.tzPortfolioGoogleMapReady = drawAll;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})(window, document);
