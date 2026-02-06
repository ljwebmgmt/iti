$(document).on('click','.edit-field',function(e) {
  e.preventDefault();
  var obj = $(this);
  var modal = $('#field_modal');
  resetModal();
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]',modal).length == 0)
      return;
    $('[name="' + key + '"]',modal).val(val);
  });
  $('.modal-title',modal).text('Edit Equipment');
  modal.modal('show');
  return false;
});

$(document).on('click','.btn-add-field',function(e) {
  e.preventDefault();
  resetModal();
  var modal = $('#field_modal');
  modal.modal('show');
  return false;
});

function resetModal() {
	var modal = $('#field_modal');
	$('form',modal).removeClass('was-validated');
	var token = $('input[name="csrf_token"]',modal).val();
	$('input,select',modal).val('');
	$('.modal-title',modal).text('Add Field');
	$('input[name="id"]').val(0);
	$('input[name="csrf_token"]',modal).val(token);
}