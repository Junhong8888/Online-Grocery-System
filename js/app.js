
// ============================================================================
// Shopping Cart Function
// ============================================================================
const $modal = $("#simpleModal");

$("#modalBtn").on("click", () => {
  $modal.css("display", "block");
});

$(".closeBtn").on("click", () => {
  $modal.css("display", "none");
});

$(window).on("click", (e) => {
  if (e.target === $modal[0]) {
    $modal.css("display", "none");
  }
});

$(".submit").click(function(){
            let product_id = $(input[product_id]).val();
            let productQty = $(input[productQty]).val();
            $.post("_head.php",{
                "product_id" : product_id,
                "productQty": productQty
            })
})

// ============================================================================
// Page Load (jQuery)
// ============================================================================
$(() => {

    // Autofocus
    $('form :input:not(button):first').focus();
    $('.err:first').prev().focus();
    $('.err:first').prev().find(':input:first').focus();
    
    // Confirmation message
    $('[data-confirm]').on('click', e => {
        const text = e.target.dataset.confirm || 'Are you sure?';
        if (!confirm(text)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });

    // Initiate GET request
    $('[data-get]').on('click', e => {
        e.preventDefault();
        const url = e.target.dataset.get;
        location = url || location;
    });

    // Initiate POST request
    $('[data-post]').on('click', e => {
        e.preventDefault();
        const url = e.currentTarget.dataset.post || e.target.closest('[data-post]')?.dataset.post;
        const $f = $('<form>', {
            method: 'POST',
            action: url || location.href
        }).appendTo(document.body);

        const token = $('meta[name="csrf-token"]').attr('content') ||
            (typeof csrfToken !== 'undefined' ? csrfToken : '');

        if (token) {
            $('<input>', {
                type: 'hidden',
                name: 'csrf_token', // match the POST key your verify_csrf() function checks
                value: token
            }).appendTo($f);
        }

        $f[0].submit();
    });
    
    // Reset form
    $('[type=reset]').on('click', e => {
        e.preventDefault();
        location = location;
    });

    // Auto uppercase
    $('[data-upper]').on('input', e => {
        const a = e.target.selectionStart;
        const b = e.target.selectionEnd;
        e.target.value = e.target.value.toUpperCase();
        e.target.setSelectionRange(a, b);
    });

    // Photo preview
    $('label.upload input[type=file]').on('change', e => {
        const f = e.target.files[0];
        const img = $(e.target).siblings('img')[0];

        if (!img) return;

        img.dataset.src ??= img.src;

        if (f?.type.startsWith('image/')) {
            img.src = URL.createObjectURL(f);
        }
        else {
            img.src = img.dataset.src;
            e.target.value = '';
        }
    });

});