/**
 * Grid Gallery add-on lightbox: opens the images of one gallery in Fancybox (shipped with TZ Portfolio).
 */
jQuery(function ($) {
    'use strict';

    if (!$.fancybox) {
        return;
    }

    // Fancybox prints the caption as HTML, so it gets text only
    var escapeHtml = function (text) {
        return $('<div>').text(text || '').html();
    };

    $(document).on('click', '[data-tz-grid-gallery] a.gallery-title', function (event) {
        event.preventDefault();

        var $gallery = $(this).closest('[data-tz-grid-gallery]');
        var $links = $gallery.find('a.gallery-title');
        var clicked = this;
        var buttons = [];
        var index = 0;

        try {
            buttons = JSON.parse($gallery.attr('data-lightbox-buttons') || '[]');
        } catch (error) {
            buttons = [];
        }

        if (!Array.isArray(buttons) || !buttons.length) {
            buttons = ['close'];
        }

        var items = $links.map(function (i) {
            if (this === clicked) {
                index = i;
            }

            return {
                src: this.href,
                type: 'image',
                opts: {
                    caption: escapeHtml(this.getAttribute('data-caption')),
                    thumb: this.getAttribute('data-thumb')
                }
            };
        }).get();

        $.fancybox.open(items, {
            loop: true,
            buttons: buttons,
            thumbs: {
                autoStart: window.innerWidth >= 768 && buttons.indexOf('thumbs') !== -1
            }
        }, index);
    });
});
