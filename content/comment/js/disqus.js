/**
 * TZ Portfolio - Comment add-on.
 * Loads the comments of Disqus into the thread element of the article page.
 */
(function (window, document) {
    'use strict';

    function load() {
        var options = window.Joomla && Joomla.getOptions ? Joomla.getOptions('tzportfolio.comment.disqus') : null;

        if (!options || !options.shortname || !document.getElementById('disqus_thread')
            || document.querySelector('script[data-tz-disqus]')) {
            return;
        }

        window.disqus_config = function () {
            this.page.url = options.url;
            this.page.identifier = options.identifier;
        };

        var script = document.createElement('script');

        script.src = 'https://' + encodeURIComponent(options.shortname) + '.disqus.com/embed.js';
        script.async = true;
        script.setAttribute('data-timestamp', String(+new Date()));
        script.setAttribute('data-tz-disqus', '1');
        (document.head || document.body).appendChild(script);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})(window, document);
