$(document).on('change','select[name="publisher"]',function(e) {
	var val = $(this).val();
	$('input[type="file"],button[type="submit"]').attr('disabled',(val == '' || val == '-1'));
	$('.preview-wrapper .table-responsive').html('');
	$('.preview-wrapper').addClass('hide');
  if(val == '-1')
    $('input[name="other_publisher"]').removeClass('hide');
  else
    $('input[name="other_publisher"]').addClass('hide');
});

$(document).on('keyup','input[name="other_publisher"]',function(e) {
  if($('select[name="publisher"]').val() != '-1')
    return;
  $('input[type="file"],button[type="submit"]').attr('disabled',($(this).val().length < 3));
});

$(document).on('change','input[type="file"]',function(e) {
	var file = $(this).prop("files");
	var label = 'Choose file';
	$(this).removeClass('is-invalid');
	if(file.length > 0) {
		label = file[0].name;
		if(file[0].name.split('.').pop() != 'csv')
			$(this).addClass('is-invalid');
	}
	$('.custom-file-label').text(label);
});

$(document).on('click','form.not-crud button[type="submit"]',function(e) {
	e.preventDefault();
	var obj = $(this);
	var form = obj.parents('form');
	var fileInput = $('input[type="file"]',form);
	if(fileInput[0].files.length == 0 || fileInput[0].files[0].name.split('.').pop() != 'csv') {
		fileInput.addClass('is-invalid');
		return false;
	}
	form.addClass('was-validated');
	if($('.invalid-feedback:visible',form).length > 0)
      return false;
	var formData = new FormData(form[0]);
    $.ajax({
        url: baseUrl + 'course/temp/upload',
        type: 'POST',
        data: formData,
        contentType: false,
        enctype: 'multipart/form-data',
        processData: false,
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-text',obj.text());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
          form.removeClass('was-validated');
          if(res.hasOwnProperty('error') && res.error != '') {
            form.before('<div class="alert alert-danger">' + res.error + '</div>');
            setTimeout(function() {
              $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
            },3000);
            obj.html('Upload File');
            form.addClass('not-crud');
            return;
          }
          var html = '<table class="table table-bordered nowrap"><thead><tr>';
          var aIds = [];
          $.each(res.columns,function(i,col) {
          	var className = 'bg-danger';
          	var id = 0;
          	if(res.fields.hasOwnProperty(col)) {
          		className = 'bg-success';
          		id = res.fields[col];
              aIds.push(id);
          	}
          	html += '<th class="' + className + ' text-white py-3 col-header import-col relative" data-col="' + col + '">' + col + ' <i class="fa fa-edit pointer ml-2"></i><input type="radio" class="form-check-input" value="' + col + '" name="primary_column" /><input type="hidden" name="mappings[' + col + ']" value="' + id + '" /></th>';
          });
          html +=  '</tr></thead><tbody>';
          for(var i = 0; i < 2;i++) {
          	html += '<tr>';
          	$.each(res.preview[i],function(j,colVal) {
	          	html += '<td>' + colVal.replaceAll("'","") + '</td>';
          	});
          	html += '</tr>';
          }
          html += '</tbody></table><input type="hidden" name="filename" value="' + res.filename + '" />';
          $('.preview-wrapper .table-responsive').html(html);
          $('.preview-wrapper').removeClass('hide');
          obj.html('Save Column Mapping');
          fileInput.val('').attr('disabled',true);
          form.removeClass('not-crud');
          setFieldColumns(0);
        },
        complete: function() {
          obj.attr('disabled', false);
        }
    });
});

function setFieldColumns(selectedId) {
  var select = $('#mapping_modal select[name="meta_field"]');
  if(!select.data('chosen'))
    select.chosen({'allow_single_deselect': true});
  var aIds = [];
  $('th.col-header input[type="hidden"][value!="0"]').each(function() {
    aIds.push($(this).val());
  });
  select.val((selectedId > 0 ? selectedId : ''));
  $('option',select).each(function() {
    var id = $(this).val();
    if(selectedId != id)
      $(this).attr('disabled',($.inArray(id,aIds) > -1));
    else
      $(this).attr('selected',true);
  });
  select.trigger('chosen:updated');
}

$(document).on('click','.col-header[data-col] i.fa-edit',function(e) {
  var parent = $(this).parent('th');
	var field = parseInt($('input[type="hidden"]',parent).val());
	var modal = $('#mapping_modal');
	$('.file-column',modal).val(parent.text());
	modal.modal('show');
	setFieldColumns(field);
});

$(document).on('click','.btn-map-field',function(e) {
	e.preventDefault();
	var modal = $(this).parents('.modal');
	var cell = $('.col-header[data-col="' + $('.file-column',modal).val().trim() + '"]');
	var field = $('select[name="meta_field"]',modal).val();
	modal.modal('hide');
	if(field > 0)
		cell.addClass('bg-success').removeClass('bg-danger');
	else
		cell.addClass('bg-danger').removeClass('bg-success');
	$('input[type="hidden"]',cell).val(field);
	return false;
});

$(document).on('click','.col-header input[name="primary_column"]',function(e) {
  if(!$(this).is(':checked'))
    return;
  var select = $('select[name="course_column"]');
  if(select.parent('.wrapper').hasClass('hide')) {
    select.parent('.wrapper').removeClass('hide');
    select.chosen();
  }
});