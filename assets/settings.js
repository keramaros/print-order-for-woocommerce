/* KPOF Print Order – settings (logo picker) */
(function ($) {
    'use strict';
    var frame;

    $('#kpof-logo-select').on('click', function (e) {
        e.preventDefault();
        if (frame) {
            frame.open();
            return;
        }
        frame = wp.media({
            title: kpofSettings.title,
            button: {text: kpofSettings.button},
            library: {type: 'image'},
            multiple: false,
        });
        frame.on('select', function () {
            var att = frame.state().get('selection').first().toJSON();
            var src = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
            $('#kpof-logo-id').val(att.id);
            $('#kpof-logo-preview').html($('<img>', {src: src, alt: ''}).css({maxHeight: '80px', width: 'auto'}));
            $('#kpof-logo-remove').show();
        });
        frame.open();
    });

    $('#kpof-logo-remove').on('click', function (e) {
        e.preventDefault();
        $('#kpof-logo-id').val('0');
        $('#kpof-logo-preview').empty();
        $(this).hide();
    });
})(jQuery);
