$(function () {
    $(".select2").selectize();
    //Datemask dd/mm/yyyy
    $('.numeric').mask('0#');
    $('.decimal').mask("#.##0,00", {reverse: true});
    //Money Euro
     
    $('[data-toggle="popover"]').popover();
});


jQuery.extend(jQuery.validator.messages, {
    required: "Kolom Ini Harus Diisi!.",
    remote: "Please fix this field.",
    email: "Masukan Alamat Email yg Valid.",
    url: "Please enter a valid URL.",
    date: "Please enter a valid date.",
    dateISO: "Please enter a valid date (ISO).",
    number: "Please enter a valid number.",
    digits: "Please enter only digits.",
    creditcard: "Please enter a valid credit card number.",
    equalTo: "Please enter the same value again.",
    accept: "Please enter a value with a valid extension.",
    maxlength: jQuery.validator.format("Please enter no more than {0} characters."),
    minlength: jQuery.validator.format("Please enter at least {0} characters."),
    rangelength: jQuery.validator.format("Please enter a value between {0} and {1} characters long."),
    range: jQuery.validator.format("Please enter a value between {0} and {1}."),
    max: jQuery.validator.format("Please enter a value less than or equal to {0}."),
    min: jQuery.validator.format("Please enter a value greater than or equal to {0}.")
});

var showNotify = function($title, $message){
    swal($title, $message, "success");

}

var showAlert = function($title, $message){
    swal($title, $message, "error");
}

var disableButton = function ($btn){
    $($btn).attr('disabled','disabled');
}

var enableButton = function ($btn){
    $($btn).removeAttr('disabled');
}

 

var successNotify = function ($message){
    var message = $message;
    var type = "success";
    var duration = 3500;
    var ripple = false;
    var dismissible = true;
    var positionX = "right";
    var positionY = "top";
    window.notyf.open({
      type,
      message,
      duration,
      ripple,
      dismissible,
      position: {
        x: positionX,
        y: positionY
      }
    });
}

var errorNotify = function ($message){
    var message = $message;
    var type = "error";
    var duration = 3500;
    var ripple = false;
    var dismissible = true;
    var positionX = "right";
    var positionY = "top";
    window.notyf.open({
      type,
      message,
      duration,
      ripple,
      dismissible,
      position: {
        x: positionX,
        y: positionY
      }
    });
}
 

/* JOKOPRIHATIN UI/UX Helper v1.0 */
$(function(){
    // Pastikan seluruh tabel nyaman dibuka di HP tanpa mengubah query/controller.
    $('table').each(function(){
        var $table = $(this);
        if (!$table.parent().hasClass('table-responsive')) {
            $table.wrap('<div class="table-responsive"></div>');
        }
        var $wrap = $table.parent('.table-responsive');
        if (!$wrap.prev().hasClass('table-mobile-hint')) {
            $wrap.before('<div class="table-mobile-hint"><i class="las la-arrows-alt-h"></i> Pada layar HP, geser tabel ke kanan/kiri untuk melihat semua kolom.</div>');
        }
    });

    // Tombol submit diberi feedback agar user memahami proses penyimpanan.
    $(document).on('submit', 'form', function(){
        var $btn = $(this).find('button[type="submit"], input[type="submit"]').first();
        if ($btn.length && !$btn.data('no-loading')) {
            $btn.data('original-text', $btn.is('input') ? $btn.val() : $btn.html());
            if ($btn.is('input')) { $btn.val('Memproses...'); }
            else { $btn.html('<i class="las la-spinner la-spin"></i> Memproses...'); }
            $btn.prop('disabled', true);
            setTimeout(function(){
                if ($btn.is('input')) { $btn.val($btn.data('original-text')); }
                else { $btn.html($btn.data('original-text')); }
                $btn.prop('disabled', false);
            }, 5000);
        }
    });
});
