/* Shared client-side behaviour (jQuery). */
$(function () {
    // NFR-05: confirmation before destructive actions.
    // Usage: <form data-confirm="Archive this scholarship?"> or <button data-confirm="...">
    $(document).on('submit', 'form[data-confirm]', function (event) {
        if (!window.confirm($(this).data('confirm'))) {
            event.preventDefault();
        }
    });
    $(document).on('click', 'button[data-confirm]', function (event) {
        if (!window.confirm($(this).data('confirm'))) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    });
});
