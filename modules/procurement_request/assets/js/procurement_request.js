/**
 * procurement_request.js
 * Global JS for the Procurement Request module.
 * Page-specific logic lives inline in each view.
 */
'use strict';

(function () {

    /**
     * Format a number as Philippine Peso
     */
    window.prFormatMoney = function (amount) {
        var n = parseFloat(amount) || 0;
        return '₱ ' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    /**
     * Generic AJAX POST helper (returns a Promise)
     */
    window.prPost = function (url, data) {
        var body;
        if (data instanceof FormData) {
            body = data;
        } else {
            body = Object.keys(data)
                .map(k => encodeURIComponent(k) + '=' + encodeURIComponent(data[k]))
                .join('&');
        }
        return fetch(url, {
            method: 'POST',
            headers: body instanceof FormData ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body,
        }).then(function (res) {
            return res.json();
        });
    };

    /**
     * Show an inline alert in a container element
     */
    window.prShowAlert = function (container, message, type) {
        type = type || 'danger';
        var el = document.createElement('div');
        el.className = 'alert alert-' + type + ' alert-dismissible';
        el.innerHTML = '<button type="button" class="close" data-dismiss="alert">&times;</button>' + message;
        container.insertBefore(el, container.firstChild);
        setTimeout(function () { el.parentNode && el.parentNode.removeChild(el); }, 5000);
    };

    /**
     * Init all tooltips (Bootstrap title attributes)
     */
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof $ !== 'undefined' && $.fn && $.fn.tooltip) {
            $('[title]').tooltip({ container: 'body', placement: 'top' });
        }
    });

})();
