$(document).on('click','.edit-category',function(e) {
  e.preventDefault();
  var obj = $(this);
  var modal = $('#category_modal');
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]',modal).length == 0)
      return;
    $('[name="' + key + '"]',modal).val(val);
  });
  $('.modal-title',modal).text('Edit Category');
  modal.modal('show');
  return false;
});

$(document).on('click','.add-category',function(e) {
  e.preventDefault();
  var modal = $('#category_modal');
  $('form',modal).removeClass('was-validated');
  $('input',modal).val('');
  $('.modal-title',modal).text('Add Category');
  $('input[name="id"]').val(0);
  modal.modal('show');
  return false;
});