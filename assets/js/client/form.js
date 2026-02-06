$(function() {
  if($('.coupons-wrapper').length > 0)
    fetchCoupons();
});

$(document).on('click','.edit-field',function(e) {
  e.preventDefault();
  var obj = $(this);
  var modal = $('#coupon_modal');
  resetModal();
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]',modal).length == 0)
      return;
    $('[name="' + key + '"]',modal).val(val);
  });
  $('.modal-title',modal).text('Edit Coupon');
  modal.modal('show');
  return false;
});

$(document).on('click','.btn-add-coupon',function(e) {
  e.preventDefault();
  resetModal();
  var modal = $('#coupon_modal');
  modal.modal('show');
  return false;
});

function resetModal() {
	var modal = $('#coupon_modal');
	$('form',modal).removeClass('was-validated');
	var token = $('input[name="csrf_token"]',modal).val();
  var publishers = $('select[name="publisher[]"]').val();
  var select = $('select[name="publisher"]');
  $('option',select).addClass('hide');
  $('option[value=""]',select).removeClass('hide');
  if(publishers.length > 0) {
    $.each(publishers,function(i,publisher) {
      $('option[value="' + publisher + '"]',select).removeClass('hide');
    });
  }
	$('input,select',modal).val('');
	$('.modal-title',modal).text('Add Coupon');
	$('input[name="id"]',modal).val(0);
	$('input[name="csrf_token"]',modal).val(token);
}

$(document).on('click','.edit-coupon', function(e) {
  e.preventDefault();
  resetModal();
  var modal = $('#coupon_modal');
  var obj = $(this);
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]',modal).length == 0)
      return;
    $('[name="' + key + '"]',modal).val(val).trigger('change');
  });
  $('.modal-title',modal).text('Edit Coupon');
  modal.modal('show');
  return false;
});

$(document).on('click','form.coupon-form button[type="submit"]', function(e,auto) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form');
    form.addClass('was-validated');
    if($('.invalid-feedback:visible',form).length > 0)
      return false;
    $('.alert').remove();
    var formData = new FormData(form[0]);
    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serializeArray(),
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-text',obj.text());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
          form.removeClass('was-validated');
          if(res.hasOwnProperty('error') && res.error != '')
            form.before('<div class="alert alert-danger">' + res.error + '</div>');
          else {
            $('#coupon_modal').modal('hide');
            $('.card.shadow.coupon-box').before('<div class="alert alert-success">' + res.success + '</div>');
            fetchCoupons();
          }
          setTimeout(function() {
              $('.alert').fadeOut(400, function() { $(this).remove(); });
          },3000);
        },
        complete: function() {
          obj.attr('disabled', false).html(obj.attr('data-text'));
        }
    });
    return false;
});

function fetchCoupons() {
  var customerId = $('input.customer-id').val();
  var wrapper = $('.coupons-wrapper');
  $.ajax({
    url: baseUrl + 'customer/coupons/' + customerId,
    dataType: 'json',
    beforeSend: function() {
      wrapper.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>');
    },
    success: function(res) {
      wrapper.html(res.html);
    }
  });
}