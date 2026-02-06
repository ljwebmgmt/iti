var url = window.location.href;
  
$(document).on('click','form:not(.not-crud) button[type="submit"]', function(e,auto) {
    var auto = auto || false;
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form');
    if(!auto)
      form.addClass('was-validated');
    $('[required]:hidden').each(function() {
      if($(this).attr('type') == 'file' || ($(this).is('select') && $(this).hasClass('chosen-select')))
        return;
      $(this).attr('required',false);
    });
    if($('.invalid-feedback:visible',form).length > 0) {
      if(!form.hasClass('dont-scroll'))
        $('html, body').animate({scrollTop: $('.invalid-feedback:visible:first',form).offset().top - 100});
      return false;
    }
    $('.alert:not(.not-removable)').remove();
    if(form.hasClass('validate-error')) {
      form.before('<div class="alert alert-danger">Please fix all validation errors</div>');
      $('html, body').animate({scrollTop: form.offset().top - 100});
      return false;
    }
    if(form.hasClass('course-upload-form') && $('.col-header.bg-success').length == 0) {
      form.before('<div class="alert alert-danger">You need to map atleast one column to upload the file.</div>');
      $('html, body').animate({scrollTop: form.offset().top - 100});
      return false;
    }
    var formData = new FormData(form[0]);
    $.ajax({
        url: ((form.hasClass('reload-form') || form.hasClass('action-form')) && form.attr('action') != '' ? form.attr('action') : url),
        type: 'POST',
        data: formData,
        contentType: false,
        enctype: 'multipart/form-data',
        processData: false,
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-text',obj.text());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
          if(form.hasClass('insert-response') && $('.response-wrapper').length > 0)
            $('.response-wrapper').html('').addClass('hide');
        },
        success: function(res) {
          form.removeClass('was-validated');
          if(!auto && !form.hasClass('dont-scroll'))
            $('html, body').animate({scrollTop: form.offset().top - 100});
          if(res.hasOwnProperty('error') && res.error != '') {
            form.before('<div class="alert alert-danger">' + res.error + '</div>');
            setTimeout(function() {
              $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
            },3000);
            return;
          }
          if(form.hasClass('flash-alert'))
            window.location.reload();
          else if(form.hasClass('table-reload') && table != null)
            table.ajax.reload();
          else {
            if(!auto && !form.hasClass('no-alert'))
              form.before('<div class="alert alert-success">' + res.success + '</div>');
            if(form.hasClass('insert-response') && res.hasOwnProperty('html') && res.html != '' && $('.response-wrapper').length > 0) {
              $('.response-wrapper').html(res.html).removeClass('hide');
              if($('.response-wrapper .scenario-popover').length > 0)
                $('.response-wrapper .scenario-popover').popover();
            }
            else {
              if(res.hasOwnProperty('file_url')) {
                obj.after('<a href="' + res.file_url + '" download="' + res.filename + '"></a>');
                $('a[download]')[0].click();
                $('a[download]').remove();
              }
              setTimeout(function() {
                $('.alert.alert-success').fadeOut(400, function() { 
                  $(this).remove(); 
                  if(form.hasClass('redirect-form'))
                    window.location.href = form.attr('data-redirect');
                  else if(form.hasClass('list-form') || form.hasClass('attachment-form') || form.hasClass('reload-form'))
                    window.location.reload();
                  else if($('input[name="id"]',form).val() == 0 || form.hasClass('attachment-form'))
                    form[0].reset();
                  $('.changed-input',form).removeClass('changed-input');
                });
              },2000);
            }
          }
          
        },
        complete: function() {
          obj.attr('disabled', false).html(obj.attr('data-text'));
        }
    });
    return false;
});

$(document).on('click','.btn-change-password', function(e) {
    e.preventDefault();
    $('.password-form input').attr('required',true);
    $('.password-form').removeClass('hide');
    $(this).parents('.form-row').remove();
    return false;
});

$(document).on('change','select[name="user_type"]', function(e) {
    $('.company-field,.payment-field').attr('required',false);
    $('.specific-user-fields').addClass('hide');
    var type = $(this).val();
    if(type == '' || !userTypes.hasOwnProperty(type))
      return;
    $('.specific-user-fields.' + userTypes[type] + '-fields').removeClass('hide');
});

$(document).ready(function() {
  if($('select[name="user_type"]').length > 0)
    $('select[name="user_type"]').trigger('change');
});

$(document).on('click','.btn-show-ssn', function(e) {
  e.preventDefault();
  var bHidden = $(this).hasClass('hidden');
  if(!bHidden) {
    $(this).next('input[type="tel"]').attr('disabled',true).addClass('disabled-input-text');
    $(this).text('[Edit]');
  }
  else {
    $(this).next('input[type="tel"].disabled-input-text').attr('disabled',false).removeClass('disabled-input-text');
    $(this).text('[Hide]');
  }
  $(this).toggleClass('hidden');
  return false;
});

$(document).on('click','.edit-category', function(e) {
  e.preventDefault();
  var obj = $(this);
  $('input[name="id"]').val(obj.attr('data-id'));
  $('input[name="title"]').val(obj.attr('data-title'));
  $('select[name="parent_id"]').val('');
  if(obj.attr('data-parent-id') != '' && obj.attr('data-parent-id') != '0')
    $('select[name="parent_id"]').val(obj.attr('data-parent-id'));
  $('input[name="sort_order"]').val(obj.attr('data-sort'));
  $('input[name="type"]').val(obj.attr('data-type'));
  var row = obj.parents('tr');
  var dataObj = row.attr('data-obj');
  if(typeof dataObj !== 'undefined' && dataObj !== false) {
    dataObj = JSON.parse(dataObj);
    $.each(dataObj,function(field,val) {
      $('[name="' + field + '"]').val(val);
    });
  }
  $('html, body').animate({scrollTop: $('form').offset().top - 100 });
  return false;
});

$(document).on('drag dragstart dragover dragenter','.custom-file.drag-file',function(e) {
  $(this).addClass('is-dragover');
});

$(document).on('dragleave dragend drop','.custom-file.drag-file',function(e) {
  $(this).removeClass('is-dragover');
});

$(document).on('change','.custom-file:not(.custom-inventory-file) input[type="file"]', function(e) {
  var files = $(this).prop("files");
  if(files.length > 0) {
      if($(this).attr('multiple') !== undefined) {
        $(this).hide();      
        $(this).after('<input type="file" class="custom-file-input" id="ticket_attachments" name="' + $(this).attr('name') + '" multiple>');
      }
      setFileNames();
  }
}); 

function setFileNames() {
    var files = [];
    $('.custom-file-label').html('Choose file(s)');
    $('.custom-file-input').each(function() {
        files = files.concat($.map($(this).prop("files"), function(val) { return val.name; }));
    });
    $('.custom-file-label').html(files.join(', '));
}

$(document).on('change','input[type="date"][name="start_date"]', function(e) {
  if($('input[type="date"][name="due_date"]').length == 0)
    return;
  var date = $('input[type="date"][name="start_date"]').val();
  if(date != '') {
    $('input[type="date"][name="due_date"]').attr('min',date);
    if($('input[type="date"][name="due_date"]').val() < date)
      $('input[type="date"][name="due_date"]').val('');
  }
});

$(document).on('click','.copy-address',function(e) {
  if(!$(this).is(':checked'))
    return;
  var fields = ['address_line_1','address_line_2','zipcode','city','state'];
  $.each(fields,function(i,field) {
      $('input[name="shipping_address[' + field + ']"]').val($('input[name="billing_address[' + field + ']"]').val());
  });
});

$(document).on('click','.edit-address',function(e) {
  e.preventDefault();
  var obj = $(this);
  var row = obj.parents('tr');
  var form = obj.parents('form');
  var fields = ['address_line_1','address_line_2','city','state','zipcode'];
  $.each(fields,function(i,field) {
    $('input[name="' + field + '"]',form).val($('td:nth-child(' + (i + 1) + ')',row).text());
  });
  var addressDefault = $('td:nth-child(6)',row).text() == 'Yes';
  $('#default_' + (addressDefault ? 'yes' : 'no'),form).trigger('click');
  $('#address_' + (obj.attr('data-type')),form).trigger('click');
  $('input[name="id"]',form).val(obj.attr('data-id'));
  return false;
});

$(document).on('click','.edit-group',function(e) {
  e.preventDefault();
  var obj = $(this);
  $('input[name="id"]').val(obj.attr('data-id'));
  $('input[name="title"]').val(obj.attr('data-title'));
  var users = obj.attr('data-users').split(',');
  $('select[name="users[]"]').val(users).trigger('chosen:updated');
  $('html, body').animate({scrollTop: $('form').offset().top - 100 });
  return false;
});

$(document).on('change','.tax-form select[name="state"]',function(e,cities) {
  var cities = cities || [];
  var val = $(this).val();
  var form = $(this).parents('form');
  var select = $('select[name="city[]"]',form);
  $('option[value]',select).remove();
  if(val == '')
    return;
  $.ajax({
        url: baseUrl + '/taxes/city/' + val,
        type: 'GET',
        dataType: 'json',
        beforeSend: function() {
          select.after('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>');
        },
        success: function(res) {
            if(res.hasOwnProperty('error'))
              return;
            $.each(res,function(i,city) {
              select.append('<option value="' + city + '">' + city + '</option>');
            });
            if(cities.length > 0)
              select.val(cities);
            select.trigger('chosen:updated');
        },
        complete: function() {
          $('.fa-spinner').remove();
        }
    });
});

$(document).on('click','.edit-tax',function(e) {
  e.preventDefault();
  var obj = $(this);
  var row = obj.parents('tr');
  $('input[name="title"]').val($('td:nth-child(1)',row).text());
  $('input[name="percent"]').val(obj.attr('data-percent'));
  var cities = $('td:nth-child(4)',row).text();
  var arr = [];
  if(cities != '')
    arr = cities.split(',');
  $('select[name="state"]').val(obj.attr('data-state')).trigger('chosen:updated').trigger('change',[arr]);
  $('form').attr('action',window.location.href + '/' + obj.attr('data-id'));
  $('html,body').animate({scrollTop: $('form').offset().top});
  return false;
});

$(document).on('click','.edit-report', function(e) {
  e.preventDefault();
  var obj = $(this);
  var data = JSON.parse(obj.attr('data-obj'));
  $.each(data,function(key,val) {
    if($('[name="' + key + '"]').length == 0)
      return;
    $('[name="' + key + '"]').val(val).trigger('change');
  });
  if(typeof obj.attr('data-filter') !== 'undefined' && obj.attr('data-filter') != '') {
    var filters = JSON.parse(obj.attr('data-filter'));
    $.each(filters,function(key,val) {
      if(val == null || val == '')
        return;
      var selector = '[name*="[' + data.report + '][' + key + ']"]';
      if($('[name*="[' + data.report + '][' + key + ']"]').length == 0)
        return;
      $('[name*="[' + data.report + '][' + key + ']"]').val(val.split(',')).trigger('change');
    });
  }
  $('.chosen-select').trigger('chosen:updated');
  $('.api-key').val($('.api-key').attr('data-base') + data['api_key']);
  $('html, body').animate({scrollTop: $('form').offset().top - 100 });
  return false;
});

$(document).on('click','.btn-trigger-report',function(e) {
  e.preventDefault();
  var obj = $(this);
  var bDownload = obj.hasClass('download-report');
  $.ajax({
    url: baseUrl + 'customer/config/download',
    data: { id: obj.attr('data-id'),type: obj.attr('data-type'), download: bDownload ? 1 : 0 },
    dataType: 'json',
    beforeSend: function() {
      obj.attr('data-html',obj.html());
      obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
    },
    success: function(res) {
      if(res.hasOwnProperty('error')) {
        obj.parents('table').before('<div class="alert alert-danger">' + res.error + '</div>');
        setTimeout(function() {
          $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
        },3000);
        return false;
      }
      if(bDownload) {
        obj.after('<a href="' + res.file + '" download="' + res.filename + '"></a>');
        $('a[download]')[0].click();
        $('a[download]').remove();
      }
      else {
        obj.parents('table').before('<div class="alert alert-success">Report successfully sent</div>');
        setTimeout(function() {
          $('.alert.alert-success').fadeOut(400, function() { $(this).remove(); });
        },3000);
      }
    },
    complete: function() {
      obj.html(obj.attr('data-html')).attr('disabled',false);
    }
  });
  return false;
});

$(document).on('change','[data-type] input[required]',function(e) {
  var type = $(this).parents('[data-type]').attr('data-type');
  if($('.btn-check-' + type).length == 0)
    return;
  var disabled = false;
  $('[data-type="' + type + '"] input[required]').each(function() {
    if($(this).val() == '')
      disabled = true;
  });
  $('.btn-check-' + type).attr('disabled',disabled);
});

$(document).on('click','.btn-test-type',function(e) {
  e.preventDefault();
  var obj = $(this);
  var type = obj.parents('[data-type]').attr('data-type');
  var data = {};
  $('[data-type="' + type + '"] input').each(function() {
    data[$(this).attr('name')] = $(this).val();
  });
  var ele = $('[data-type="' + type + '"]:first');
  $.ajax({
    url: baseUrl + 'customer/config/test/' + type,
    type: 'POST',
    data: data,
    dataType: 'json',
    beforeSend: function() {
      obj.attr('data-text',obj.text());
      obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
    },
    success: function(res) {
      if(res.hasOwnProperty('error') && res.error != '')
        ele.before('<div class="alert alert-danger test-alert col-md-12">' + res.error + '</div>');
      else
        ele.before('<div class="alert alert-success test-alert col-md-12">' + res.success + '</div>');
      setTimeout(function() {
        $('.alert.test-alert').fadeOut(400, function() { $(this).remove(); });
      },3000);
    },
    complete: function() {
      obj.attr('disabled', false).html(obj.attr('data-text'));
    }
  });
  return false;
});