/* KPOF Print Order – admin */
(function ($) {
    'use strict';

    // "Print" column button: do not let the click bubble to WooCommerce's clickable row.
    $(document).on('click', 'a.kpof-print-button', function (e) {
        e.stopPropagation();
    });

    // Bulk action: open the print view in a new tab instead of submitting the form.
    $(document).on('click', '#doaction, #doaction2', function (e) {
        var selector = this.id === 'doaction' ? '#bulk-action-selector-top' : '#bulk-action-selector-bottom';
        if ($(selector).val() !== 'kpof_print') {
            return;
        }
        e.preventDefault();

        var ids = $('input[name="id[]"]:checked, input[name="post[]"]:checked').map(function () {
            return this.value;
        }).get();

        if (!ids.length) {
            window.alert(kpofAdmin.noSelected);
            return;
        }

        var url = new URL(kpofAdmin.printUrl, window.location.href);
        url.searchParams.set('orders', ids.join(','));
        window.open(url.toString(), '_blank');
    });
})(jQuery);
