$(document).on('click','.edit-job-title',function(e) {
  e.preventDefault();
  var obj = $(this);
  var modal = $('#job_title_modal');
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]',modal).length == 0)
      return;
    $('[name="' + key + '"]',modal).val(val);
  });
  $('.modal-title',modal).text('Edit Job Title');
  modal.modal('show');
  return false;
});

$(document).on('click','.add-job-title',function(e) {
  e.preventDefault();
  var modal = $('#job_title_modal');
  $('form',modal).removeClass('was-validated');
  $('input',modal).val('');
  $('.modal-title',modal).text('Add Job Title');
  $('input[name="id"]').val(0);
  modal.modal('show');
  return false;
});

$(document).on('click','.update-title-status',function(e) {
  e.preventDefault();
  var obj = $(this);
  var status = obj.attr('data-status');
  if(!window.confirm('Are you sure you want to mark this job title as ' + status + '?'))
    return false;
  obj.focusout();
  $.ajax({
    url: baseUrl + 'lpb/job_title/status/' + obj.attr('data-id'),
    dataType: 'json',
    type: 'POST',
    data: { status: status },
    beforeSend: function() {
      obj.attr('data-html',obj.html()).html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
    },
    success: function(res) {
      if(res.hasOwnProperty('error') && res.error != '') {
        alert(res.error);
        return;
      }
      var row = obj.parents('tr');
      $('td:nth-child(5)',row).text(res.status);
      $('.update-title-status',row).remove();
    },
    complete: function() {
      obj.attr('disabled', false).html(obj.attr('data-html'));
    }
  });
  return false;
});

$(document).on('change','select.job-title-status',function(e) {
  if($(this).val() == '')
    return;
  window.location.href = baseUrl + 'lpb/job_titles/' + $(this).val();
});