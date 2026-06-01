/**
 * Procurement Module — Shared JS Utilities
 */
(function($){
    'use strict';

    $(document).ready(function(){
        if ($.fn.selectpicker) {
            $('.selectpicker').selectpicker('refresh');
        }
    });

    // Global AJAX error
    $(document).ajaxError(function(e, xhr, settings){
        if (settings.url && settings.url.indexOf('procurement') !== -1) {
            if (xhr.status === 403) alert_float('danger','Access denied.');
            else if (xhr.status === 500) alert_float('danger','Server error. Please try again.');
        }
    });

    // Helpers
    window.procurementFormatMoney = function(amount){
        return '\u20B1 ' + parseFloat(amount||0).toFixed(2).replace(/\d(?=(\d{3})+\.)/g,'$&,');
    };

})(jQuery);
