var uploadedLearners = 0;
var certificateResources = {courses: [],paths: []};
$(document).on('change','input[type="file"]',function(e) {
	var file = $(this).prop("files");
	$(this).removeClass('is-invalid');
	if(file.length > 0) {
    $('.custom-file-label').html(file[0].name);
		if(file[0].name.split('.').pop() != 'csv')
			$(this).addClass('is-invalid');
    else
      uploadCsv($(this));
	}
  else
	 $('.custom-file-label').html('Drag/drop file here <br/>or<br/> Click to browse');
});

function uploadCsv(obj) {
  var form = obj.parents('form');
  if(obj[0].files.length == 0 || obj[0].files[0].name.split('.').pop() != 'csv') {
    obj.addClass('is-invalid');
    return false;
  }
  form.addClass('was-validated');
  if($('.invalid-feedback:visible',form).length > 0)
      return false;
  var formData = new FormData(form[0]);
  $.ajax({
      url: baseUrl + obj.attr('data-href'),
      type: 'POST',
      data: formData,
      contentType: false,
      enctype: 'multipart/form-data',
      processData: false,
      dataType: 'json',
      beforeSend: function() {
        $('.custom-file-label',form).append('<br/><i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>');
        uploadedLearners = 0;
        $('[name="fileupload"]',form).remove();
        $('.upload-information',form).html('').addClass('hide');
        $('button[type="submit"]:not(.next-step)').attr('disabled',true);
      },
      success: function(res) {
        form.removeClass('was-validated');
        if(res.hasOwnProperty('error') && res.error != '') {
          form.before('<div class="alert alert-danger">' + res.error + '</div>');
          setTimeout(function() {
            $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
          },3000);
          return;
        }
        obj.val('');
        if(obj.hasClass('learner-file')) {
          if(res.hasOwnProperty('html') && res.html != '') {
            $('.assignment-preview-modal .modal-body').html(res.html);
            $('.assignment-preview-modal .modal-body table').dataTable({
              sorting: false
            });
            $('.assignment-preview-modal').modal('show');
          }
          var eventForm = form.hasClass('events-form');
          if(res.hasOwnProperty('activeLearners') && (res.activeLearners > 0 || eventForm)) {
            uploadedLearners = res.activeLearners;
            form.append('<input type="hidden" name="fileupload" value="1" />');
            $('.upload-information.active').html(res.totalLearners + ' Learners were uploaded, <b>' + res.activeLearners + '</b> exist in the panorama' + (eventForm && res.inactiveLearners > 0 ? ', <b>' + res.inactiveLearners + '</b> Learners do not exist in the panorama and will be added first before they receive the assignment' : '')).removeClass('hide');
            if(eventForm)
              $('button[type="submit"]:not(.next-step)').attr('disabled',false);
          }
          if(!eventForm && res.hasOwnProperty('inactiveLearners') && res.inactiveLearners > 0 && $('.upload-information.inactive').length > 0) {
            $('.upload-information.inactive').html('<b>' + res.inactiveLearners + '</b> Learners do not exist in the panorama and will not receive the assignment').removeClass('hide');
          }
          if(res.hasOwnProperty('activeLicenses')) {
            var inactiveLicenses = res.totalLearners - res.activeLicenses;
            $('.upload-information.active').html('<b>' + res.totalLearners + '</b> Learners were uploaded.' + (res.activeLicenses > 0 ? '<br/><b>' + res.activeLicenses + '</b> Learners have existing sub-license and will be imported in the panorama.' : '')).removeClass('hide');
            if(inactiveLicenses > 0)
              $('.upload-information.inactive').html('<b>' + inactiveLicenses + '</b> Learner\'s sub-license do not exist in the panorama and will not be imported.').removeClass('hide');
            if(res.activeLicenses > 0)
              $('button[type="submit"]:not(.next-step)').attr('disabled',false);
          }
        }
        else {
          $('button[type="submit"]:not(.next-step)').attr('disabled',false);
          var fields = {'course': 'courseIds','learning_path': 'learningPathIds','sub_license': 'licenseIds'};
          $.each(['course','learning_path','sub_license'],function(i,type) {
            var select = $('select[name="' + fields[type] + '[]"]');
            $('option',select).attr('selected',false);
            select.trigger('chosen:updated').trigger('change');
            $.each(res[type],function(i,resource) {
              var opt = $('option[data-title="' + resource.title + '"]',select);
              if(opt.length == 0)
                opt = $('option[value="' + resource.title + '"]',select);
              if(opt.length == 0)
                return;
              opt.attr('selected',true);
              if(resource.completion_date != '')
                form.append('<input type="hidden" name="completion_dates[' + type + '][' + opt.val() + ']" value="' + resource.completion_date + '" />');
            });
            select.trigger('chosen:updated').trigger('change');
          });
        }
        $('.custom-file-label',form).html('Drag/drop file here <br/>or<br/> Click to browse');
      }
  });
}

$(document).on('click','.next-step',function(e) {
  e.preventDefault();
  var obj = $(this);
  $('.course-selection-wrapper').addClass('hide');
  if($('select[name="learners[]"]').val().length == 0 && uploadedLearners == 0) {
    obj.parents('form').before('<div class="alert alert-danger">Please select learners or upload learners first to move onto the next step.</div>');
    setTimeout(function() {
      $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
    },3000);
    return false;
  }
  $('.course-selection-wrapper').removeClass('hide');
  if($('.course-selection-wrapper .chosen-select:visible').length > 0) {
    $('.course-selection-wrapper .chosen-select:visible').each(function() {
      if($(this).data('chosen') === undefined)
        $(this).chosen();
    });
  }
  obj.removeClass('next-step').text('Submit').attr('type','submit');
  return false;
});

$(document).on('click','.reset-assignment',function(e) {
  e.preventDefault();
  window.location.reload();
  return false;
});

$(document).on('change','select.resource-dropdowns',function(e) {
  var resource = $(this).attr('data-resource');
  $('.certificate-' + resource + '-wrapper').addClass('hide');
  var obj = $(this);
  var ids = obj.val();
  var html = '';
  $.each(ids,function(i,id) {
    if(typeof bIssueCert !== 'undefined')
      html += '<input type="hidden" name="certificates[' + resource + '][]" value="' + id + '" />';
    else
      html += '<div class="form-check form-check-inline"><input type="checkbox" class="form-check-input checkbox-certificate-resource" data-resource="' + resource + '" name="certificates[' + resource + '][]" value="' + id + '" id="' + resource + '_' + id + '" ' + ($.inArray(id,certificateResources[resource]) > -1 ? 'checked' : '') + ' /><label class="form-check-label" for="' + resource + '_' + id + '">' + $('option[value="' + id + '"]',obj).text() + '</label></div>';
  });
  $('.' + resource + '-wrapper').html(html);
  if(html != '')
    $('.certificate-' + resource + '-wrapper').removeClass('hide');
});

$(document).on('click','.checkbox-certificate-resource',function(e) {
  var resource = $(this).attr('data-resource');
  certificateResources[resource] = [];
  $('.checkbox-certificate-resource[data-resource="' + resource + '"]:checked').each(function() {
    certificateResources[resource].push($(this).val());
  });
});