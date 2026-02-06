var url = window.location.href;
  
$(document).on('click','.btn-user', function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = $('.user');
    $('.alert').remove();
    try {
      if($('input[name="email"]',form).val() == '')
        throw 'Please enter your email address';
      var error = '';
      $.ajax({
        url: url,
        type: 'POST',
        data: form.serialize(),
        async: false,
        dataType: 'json',
        beforeSend: function() {
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
          if(res.hasOwnProperty('error') && res.error != '') {
            error = res.error;
            return;
          }
          form.before('<div class="alert alert-success">' + res.success + '</div>');
        },
        complete: function() {
          obj.attr('disabled', false).html('Reset Password');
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