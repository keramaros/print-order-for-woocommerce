/* KPOF Print Order – admin */
(function ($) {
    'use strict';

    // Open the row "print" action in a new tab.
    $(document).on('click', 'a.wc-action-button-kpof_print', function (e) {
        e.preventDefault();
        e.stopPropagation(); // Do not open the order preview / row link.
        window.open(this.href, '_blank');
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
