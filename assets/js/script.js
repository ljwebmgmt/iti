var interval = null;
$(function() {
	$.summernote.dom.emptyPara = "<div><br></div>";
	if($('#dataTable:not(.ajax-grid),.datatable:not(.ajax-grid)').length > 0) {
		$('#dataTable:not(.ajax-grid),.datatable:not(.ajax-grid)').each(function() {
			var sortCol = 0;
			var sortType = 'asc';
			if($('th.sort-col',this).length > 0) {
				var ele = $('th.sort-col:first',this);
				sortCol = ele.index();
				if(ele.is('[sort-type]'))
					sortType = ele.attr('sort-type');
			}
			$(this).dataTable({
				'dom':  "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
						"<'table-responsive'tr>" +
						"<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
				'order': [[sortCol,sortType]],
				'pageLength': 25
			});
		});
	}
		
	var url = window.location.href;
	$('a.nav-link[href="' + url + '"],a.collapse-item[href="' + url + '"]').parents('.nav-item').addClass('active');
	$('a.collapse-item[href="' + url + '"]').addClass('active');
	setTimeout(function() {
		$('.alert.flash').remove();
	},3000);
	$('.chosen-select:visible').each(function() {
		var options = {};
		if($(this).hasClass('deselect'))
			options['allow_single_deselect'] = true;
		$(this).chosen(options);
	});
	if($('.phone-field').length > 0) {
		$('.phone-field').attr('placeholder','(000) 000-0000').mask('(000) 000-0000');
	}
	if($('textarea.wysihtml').length > 0)
		$('textarea.wysihtml').summernote({
			tabsize: 2,
        	height: 150,
        	toolbar: [
			  ['style', ['style']],
			  ['font', ['bold', 'underline', 'strikethrough', 'clear']],
			  ['fontname', ['fontname']],
			  ['color', ['color']],
			  ['para', ['ul', 'ol', 'paragraph']],
			  ['table', ['table']],
			  ['insert', ['link', 'picture', 'video']],
			  ['view', ['fullscreen', 'codeview', 'help']],
			],
		});
	if($('[data-toggle="popover"]').length > 0) {
		$('[data-toggle="popover"]').popover({trigger: 'focus'});
		var myDefaultWhiteList = $.fn.popover.Constructor.Default.whiteList;
		myDefaultWhiteList.div.push('data-filter');
		myDefaultWhiteList.a.push('data-val');
	}
	if($('.datalist-autocomplete').length > 0) {
	    $('.datalist-autocomplete').autocomplete({
	        minLength: 0,
	        source: function(request, response) {
	        	var options = [];
	        	$('datalist#' + this.element.attr('data-list-id') + ' option.unselected').each(function() {
	        		options.push({label: $(this).attr('label'),value: $(this).attr('value')});
	        	});
	        	response($.ui.autocomplete.filter(options, extractLast(request.term)));
	        },
	        focus: function() {
	          return false;
	        },
	        select: function(event, ui) {
	          var terms = split(this.value);
	          terms.pop();
	          terms.push(ui.item.value);
	          terms.push("");
	          this.value = terms.join(", ");
	          $('datalist#' + $(this).attr('data-list-id') + ' option.unselected[value="' + ui.item.value + '"]').removeClass('unselected');
	          return false;
	        }
	    });
	}

	var width = $(window).width();
	if($('ul.navbar-nav.sidebar').length > 0 && width <= 767) {
		$('ul.navbar-nav.sidebar').addClass('toggled');
		$('body').addClass('sidebar-toggled');
	}

	if($('[data-toggle="tooltip"]').length > 0)
		$('[data-toggle="tooltip"]').tooltip();

	setTimeout(function() {
		if($('.fc-header-toolbar').length > 0 && width <= 767)
			$('.fc-header-toolbar').addClass('row col-lg-12');
	},500);

	$('.date-picker').each(function() {
		var options = {
			singleDatePicker: true,
			autoApply: true
		};
		if ($(this).attr('min') !== undefined)
			options['minDate'] = new Date($(this).attr('min'));
		if ($(this).attr('max') !== undefined)
			options['maxDate'] = new Date($(this).attr('max'));
		$(this).daterangepicker(options);
	});

	$('.date-range-picker').each(function() {
		var options = {
			autoUpdateInput: false,
			autoApply: true
		};
		var fields = ['min','max','start','end'];
		var obj = $(this);
		$.each(fields, function(i,field) {
			if(obj.attr(field) !== undefined)
				options[field + 'Date'] = new Date(obj.attr(field));
		});
		$(this).daterangepicker(options).on('apply.daterangepicker', function(ev, picker) {
      		$(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
      		if($('input[type="hidden"][name="start_date"]').length > 0)
      			$('input[type="hidden"][name="start_date"]').val(picker.startDate.format('YYYY-MM-DD'));
      		if($('input[type="hidden"][name="end_date"]').length > 0) {
      			$('input[type="hidden"][name="end_date"]').val(picker.endDate.format('YYYY-MM-DD'));
      			if($('.pto_details').length > 0)
      				triggerPTO();
      		}
	  	}).on('cancel.daterangepicker', function(ev, picker) {
      		$(this).val('');
      		clearRangePicker();
	  	});
	});
	initTimepicker();
	$('select.chosen-select[multiple]').each(function() {
		removeDuplicateSelections($(this));
	});
});

function clearRangePicker() {
	if($('input[type="hidden"][name="start_date"]').length > 0)
		$('input[type="hidden"][name="start_date"]').val('');
	if($('input[type="hidden"][name="end_date"]').length > 0)
		$('input[type="hidden"][name="end_date"]').val('');
}

function initTimepicker(parent) {
	var parent = parent || $('body');
	$('.time-picker:visible',parent).each(function() {
		var options = {
			timeFormat: 'hh:mm p',
			interval: 15,
			scrollbar: true,
			dropdown: true,
			dynamic: false,
			change: function(time) {
				var obj = $(this);
				if(obj.hasClass('start-time'))
					startTime(obj);
				else if(obj.hasClass('end-time'))
					endTime(obj);
				else if(obj.hasClass('visit-start'))
					visitStartChange(obj);
			}
		};
		if ($(this).attr('min') !== undefined && $(this).attr('min') != '')
			options['minTime'] = $(this).attr('min');
		if ($(this).attr('max') !== undefined && $(this).attr('max') != '')
			options['maxTime'] = $(this).attr('max');
		if ($(this).attr('value') !== undefined && $(this).attr('value') != '')
			options['defaultTime'] = $(this).attr('value');
		$(this).timepicker(options);
		$(this).attr('placeholder','--:-- --');
	});
}

function split(val) {
  return val.split( /,\s*/ );
}

function extractLast(term) {
  return split(term).pop();
}

$(document).on('change','.user-filter', function(e) {
	var url = baseUrl + 'user/list';
	if($(this).val() != '')
		url += '/' + $(this).val();
	if(url != window.location.href)
		window.location.href = url;
});

$(document).on('change','.project-filter', function(e) {
	var url = baseUrl + 'project/list';
	if($(this).val() != '')
		url += '/' + $(this).val();
	if(url != window.location.href)
		window.location.href = url;
});

$(document).on('click','.btn-delete', function(e) {
	e.preventDefault();
	var obj = $(this);
	if(!window.confirm(obj.attr('data-message')))
		return false;
	$.ajax({
		url: obj.attr('data-href'),
		type: 'DELETE',
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				alert(res.error);
				return;
			}
			var table = obj.closest('table.table');
			table.dataTable().api().row(obj.parents('tr')).remove().draw();
		},
		complete: function() {
			obj.attr('disabled', false).html('<i class="fa fa-trash"></i>');
		}
	});
	return false;
});


$(document).on('change','.project-client', function(e) {
  var val = $(this).val();
  $('select#project_id option:not(:first)').addClass('hide');
  if(val != '')
    $('select#project_id option[data-client="' + val + '"]').removeClass('hide');
});

$(document).on('shown.bs.collapse','#collapseFilters', function(e) {
	if($('.chosen-select:visible').length > 0) {
		$('.chosen-select:visible').each(function() {
			if($(this).data('chosen') === undefined) {
				var options = {};
				if($(this).hasClass('deselect'))
					options['allow_single_deselect'] = true;
				$(this).chosen(options);
			}
		});
	}
});

$(document).on('change','.start-date', function(e) {
	var form = $(this).parents('form');
	if($('.end-date',form).length == 0)
		return;
	$('.end-date',form).attr('min',false);
	$('.end-date',form).attr('min',new Date($(this).val()).toISOString().split("T")[0]);
});

$(document).on('change','.end-date', function(e) {
	var form = $(this).parents('form');
	if($('.start-date',form).length == 0)
		return;
	$('.start-date',form).attr('max',false);
	$('.start-date',form).attr('max',new Date($(this).val()).toISOString().split("T")[0]);
});

$(document).on('click','.btn-resend-email', function(e) {
	e.preventDefault();
	var obj = $(this);
	$.ajax({
		url: obj.attr('data-href'),
		type: 'GET',
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				alert(res.error);
				return;
			}
			alert('Email sent successfully');
		},
		complete: function() {
			obj.attr('disabled', false).html('<i class="fa fa-envelope"></i>');
		}
	});
	return false;
});

$(document).on('click','.select_all_or_none .select_everyone', function(e) {
	e.preventDefault();
	var parent = $(this).parents('.recipients');
	$('input[type="checkbox"]',parent).attr('checked',($(this).data('behavior') == 'all' ? true : false));
	return false;
});

$(document).on('click','.btn-back',function(e) {
	e.preventDefault();
	window.history.back();
	return false;
});

$(document).on('change','input.start-time',function(e) {
	var obj = $(this);
	startTime(obj);
});

function startTime(obj) {
	var row = obj.parents('tr');
	var min = obj.attr('min');
	if(obj.val() != '')
		min = obj.val();
	if($('input.end-time',row).hasClass('time-picker'))
		$('input.end-time',row).timepicker('option','minTime',min);
	$('input.end-time',row).attr('min',min).trigger('change');
}

$(document).on('change','input.end-time',function(e) {
	var obj = $(this);
	endTime(obj);
});

function endTime(obj) {
	var row = obj.parents('tr');
	$('span.diff-hours',row).text('-');
	if($('input.start-time',row).val() == '' || obj.val() == '')
		return;
	var startTime = moment($('input.start-time',row).val(),'hh:mm A');
	var endTime = moment(obj.val(),'hh:mm A');
	var diff = endTime.diff(startTime,'minutes',true);
	if(diff < 0)
		return;
	$('span.diff-hours',row).removeClass('text-danger');
	$('.hours-error',row).remove();
	obj.parents('form').removeClass('validate-error');
	var minutes = diff % 60;
	var hours = (diff - minutes) / 60;
	$('span.diff-hours',row).text((hours + '').padStart(2,'0') + ':' + (minutes + '').padStart(2,'0')).attr('data-minutes',diff);
	var totalBreakdownMinutes = 0;
	if($('span.diff-hours[data-minutes]').length > 0) {
		$('span.diff-hours[data-minutes]').each(function() {
			totalBreakdownMinutes += parseInt($(this).attr('data-minutes'));
		});
	}
	var error = '';
	if(typeof maxBreakdownMinutes !== 'undefined' && maxBreakdownMinutes > 0 && totalBreakdownMinutes > maxBreakdownMinutes)
		error = 'Breakdown hours cannot exceed ' + (maxBreakdownMinutes / 60).toFixed(2) + ' hours';
	else if (typeof maxHours !== 'undefined' && maxHours > 0 && (diff / 60) > maxHours)
		error = 'Hours exceeding maximum daily time limit of ' + maxHours + ' hours';
	if(error != '') {
		$('span.diff-hours',row).after('<small class="text-danger d-block hours-error">' + error + '</small>');
		$('span.diff-hours',row).addClass('text-danger');
		obj.parents('form').addClass('validate-error');
		return false;
	}
	if($('.btn-save-timesheet').length > 0)
		$('.btn-save-timesheet').trigger('click',[true]);
}


$(document).on('change','.can-add-new',function(e) {
	var val = $(this).val();
	var parent = $(this).parents('.form-group');
	if($(this).parents('.add-group').length > 0)
		parent = $(this).parents('.add-group');
	var obj = $('.add-new',parent);
	var input = obj;
	if(obj.hasClass('input-group'))
		input = $('input[type="text"]',obj);
	input.val('').attr('required',false);
	obj.addClass('hide');
	if(val == -1) {
		obj.removeClass('hide')
		input.not('.not-required').attr('required',true);
	}
});

$(document).on('click','.groups-select .chosen-container-multi .group-result',function(){
	var parent = $(this).parents('.form-group.groups-select');
	var group = $(this).text();
	$('select.chosen-select optgroup[label="' + group + '"] option:not(.hide)',parent).each(function() {
		$(this).prop('selected','selected');
	});
	$('select.chosen-select',parent).trigger('change').trigger('chosen:updated');
});

$(document).on('change','select.chosen-select[multiple]',function(e) {
	removeDuplicateSelections($(this));
});

function removeDuplicateSelections(obj) {
	var val = obj.val();
	var duplicates = [...new Set(val.filter((value, index, self) => self.indexOf(value) !== index))];
	if(duplicates.length == 0)
		return;
	$.each(duplicates, function(i,duplicate) {
		$('option[value="' + duplicate + '"]',obj).attr('selected',false);
		$('option[value="' + duplicate + '"]:not(.hide):first',obj).attr('selected',true);
	});
	obj.trigger('chosen:updated');
}

$(document).on('change','select[name="delivery_type"]',function(e) {
	var val = $(this).val();
	$('[data-type]:not(button)').addClass('hide');
	$('[data-type="' + val + '"]').removeClass('hide');
	$('.non-api-field').attr('disabled',false);
	$('select.file-type').attr('name','file_type');
	$('input[type="hidden"][name="file_type"]').remove();
	if(val == 'web_api') {
		$('.non-api-field').attr('disabled',true);
		$('select.file-type').val('json').attr('name','').after('<input type="hidden" name="file_type" value="json" />');
	}
});

$(document).on('change','select[name="report"]',function(e) {
	$('.filters-dv').addClass('hide');
	var dv = $('.filters-dv[data-report="' + $(this).val() + '"]');
	dv.removeClass('hide');
	$('.chosen-select:not(.deselect)',dv).chosen();
	$('.chosen-select.deselect',dv).chosen({ allow_single_deselect: true });
});

$(document).on('click','.copy-url',function(e) {
	e.preventDefault();
	var parent = $(this).parents('.input-group');
	$('input[type="text"]',parent).select();
	document.execCommand("copy");
	$(this).attr('title','Copied to Clipboard');
	return false;
});

$(document).on('click','.copy-url-btn',function(e) {
	e.preventDefault();
	navigator.clipboard.writeText($(this).attr('data-url'));
	return false;
});

$(document).on('change','.date-filter',function(e) {
	var val = $(this).val();
	var parent = $(this).parents('.form-group');
	var input = $('input[type="number"]',parent);
	input.val('').addClass('hide');
	if(val == 'last_x_days')
		input.removeClass('hide')
});

$(document).on('change','select[name="user_type"]',function(e) {
	var val = $('option:selected',this).text().toLowerCase();
	$('.non-customer-field').removeClass('hide');
	$('.customer-field').addClass('hide');
	if(val == 'customer') {
		$('.customer-field').removeClass('hide');
		$('.non-customer-field').addClass('hide');
	}
});

function setFilterTags() {
  var html = '';
  $('form:not(.meta-filter-form) select, form:not(.meta-filter-form) input:not([type="hidden"]):not([type="radio"])').each(function(e) {
    var val = $(this).val();
    if(val == '')
      return;
    html += '<span class="badge badge-pill badge-primary mr-1 mb-1 p-1">';
    html += $(this).prev('label').text() + ' ';
    if($(this).is('select'))
      val = $('option[value="' + val + '"]',this).text();
    html += val;
    html += '</span>';
  });
  if($('input[name="is_awarded"]:checked').length > 0 && $('input[name="is_awarded"]:checked').val() != -1)
    html += '<span class="badge badge-pill badge-primary mr-1 mb-1 p-1">Awarded: ' + $('input[name="is_awarded"]:checked').siblings('.form-check-label').text();
  if(html != '')
    $('.filter-badges').html(html).removeClass('hide');
  else
    $('.filter-badges').html('').addClass('hide');
}

$(document).on('click','.clear-filters',function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form.customer-filter-form');
    form[0].reset();
    $('input[type="date"]',form).val('');
    $('.chosen-select',form).val('').trigger('chosen:updated');
    $('input[type="radio"][value="-1"]',form).trigger('click');
    $('select',form).val('');
    $('button[type="submit"]',form).trigger('click');
    return false;
});

$(document).on('click','.btn-select-all-columns',function(e) {
	$('.columns-select option').prop('selected',true)
	$('.columns-select').trigger('change').trigger('chosen:updated');
});

$(document).on('click','.btn-clear-all-columns',function(e) {
	$('.columns-select option').prop('selected',false)
	$('.columns-select').trigger('change').trigger('chosen:updated');
});

$(document).on('change','select.change-panorama',function(e) {
	e.preventDefault();
	if($(this).val() == '')
		return false;
	$.ajax({
		url: baseUrl + 'user/change_panorama/' + $(this).val(),
		dataType: 'json',
		type: 'POST',
		data: { name : $('option:selected',this).text() },
		success: function(res) {
			window.location.href = baseUrl + 'dashboard';
		}
	});
	return false;
});

$(document).on('blur','.date-range-picker',function(e) {
	if($(this).val() != '')
		return;
	clearRangePicker();
});