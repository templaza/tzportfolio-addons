/**
 * Add to cart of the Checkout Bridge HikaShop add-on: the cart of HikaShop is used when its script
 * is on the page; without it the link opens the cart page of HikaShop.
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('[data-tz-hikashop-cart]') : null;

        if (!link || !window.hikashop || typeof window.hikashop.addToCart !== 'function') {
            return;
        }

        if (window.hikashop.addToCart(link) === false) {
            event.preventDefault();
        }
    });
})();
