// JM Company frontend helpers (jQuery + SweetAlert2 loaded from CDN in layout)
$(function () {
    // flash messages as nice toasts
    const flash = $('#flash-data');
    if (flash.length && window.Swal) {
        Swal.fire({
            toast: true, position: 'top-end', timer: 3200, showConfirmButton: false,
            icon: flash.data('type'), title: flash.data('message'),
        });
    }

    // confirm before delete forms
    $('form[data-confirm]').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: $(form).data('confirm'), icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Yes, do it',
            confirmButtonColor: getComputedStyle(document.body).getPropertyValue('--accent').trim() || '#4f46e5',
        }).then((result) => { if (result.isConfirmed) form.submit(); });
    });

    // live search in sidebar modules
    $('#module-search').on('keyup', function () {
        const q = $(this).val().toLowerCase();
        $('.module-link').each(function () {
            $(this).toggle($(this).text().toLowerCase().includes(q));
        });
    });
});
