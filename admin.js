jQuery(document).ready(function($) {
    var strings = window.maxsysMetaTags || {};

    // Puts an image address in a field and shows the picture, or clears both when it is empty.
    function setImage(targetId, url) {
        const input = $('#' + targetId);
        const field = input.closest('.maxsys-meta-image-field');
        const preview = field.find('.maxsys-meta-preview').empty();

        input.val(url);
        field.find('.maxsys-meta-remove-button').toggle(url !== '');
        if (url) {
            $('<img>', { src: url, alt: '' })
                .css({ 'max-width': '200px', height: 'auto', 'margin-top': '10px' })
                .appendTo(preview);
        }
    }

    // One handler for every button that opens the media library.
    $('body').on('click', '.maxsys-meta-upload-button', function(e) {
        e.preventDefault();

        const targetInputId = $(this).data('target-id');
        const uploader = wp.media({
            title: strings.uploaderTitle || 'Select a Social Sharing Image',
            button: { text: strings.uploaderButton || 'Use this image' },
            multiple: false
        }).on('select', function() {
            setImage(targetInputId, uploader.state().get('selection').first().toJSON().url);
        }).open();
    });

    $('body').on('click', '.maxsys-meta-remove-button', function(e) {
        e.preventDefault();
        setImage($(this).data('target-id'), '');
    });
});
