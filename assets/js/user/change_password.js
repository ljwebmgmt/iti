var url = window.location.href;
  
$(document).on('click','button[type="submit"]', function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form');
    form.addClass('was-validated');
    if(form[0].checkValidity() === false)
      return false;
    $('.alert').remove();
    try {
      var error = '';
      $.ajax({
        url: url,
        type: 'POST',
        data: form.serialize(),
        async: false,
        dataType: 'json',
        beforeSend: function() {
          obj.attr('disabled',true).html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>');
        },
        success: function(res) {
          form.removeClass('was-validated');
          if(res.hasOwnProperty('error') && res.error != '') {
            error = res.error;
            return;
          }
          form.before('<div class="alert alert-success">' + res.success + '</div>');
          form[0].reset();
        },
        complete: function() {
          obj.attr('disabled', false).html('Submit');
        }
      });
      if(error != '')
        throw error;
    }
    catch(ex) {
      form.before('<div class="alert alert-danger">' + ex + '</div>');
      setTimeout(function() {
        $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
      },3000);
    }
    return false;
});