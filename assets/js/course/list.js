var table = null;
var bLoading = false;
var listColumns = [];
$(function() {
	if($('#dataTable').length > 0) {
		var isMeta = $('#dataTable').hasClass('meta-table');
		var isCourses = $('#dataTable').hasClass('select-courses-table');
		var isMapping = $('#dataTable').hasClass('mapping-table');
		var isFile = $("#dataTable").hasClass('file-table');
		var isClientCourses = $("#dataTable").hasClass('client-courses');
		$.fn.dataTable.ext.errMode = 'none';
		var colDefs = [
			{'searchable': false, 'targets': '_all'}
		];
		if($('table th.col-actions').length > 0) {
			colDefs.push({'sortable': false, 'targets': [0]});
			colDefs.push({'className': 'text-center','targets':(isMeta ? [0] : (isCourses ? [0,5] : (isFile ? [2,3,4,5,6,7] : [0,5,6,7,8])))});
		}
		else if(isMapping)
			colDefs.push({'className':'text-center ti-course-col bg-light','targets': [$('.ti-course-col').index()]});
		else if(isClientCourses) {
			colDefs.push({'className':'text-center','targets': [0,3]});
			colDefs.push({'sortable': false, 'targets': [0,4,5,6]});
		}
		else if(!isMeta)
			colDefs.push({'className':'text-center','targets': [4,5,6,7]});
		var url = window.location.href;
		if(isMapping)
			url = baseUrl + 'course/mapping';
		else if(typeof $('#dataTable').attr('data-url') !== 'undefined')
			url = $('#dataTable').attr('data-url');
		var options = {
			'processing': true,
	        'serverSide': true,
	        'searching': true,
	        'ajax': {
	        	url: url,
	        	type: 'POST',
	        	data: function(data, settings) {
	        		data.filters = filterData();
	        	},
	        	beforeSend: function() {
	        		$('.alert:not(.persistent-alert)').remove();
		          	$('.btn-add-filter:visible').html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		        },
		        complete: function() {
		          	$('.btn-add-filter:visible').attr('disabled', false).html('Filter');
		          	setListFilterTags();
					bLoading = false;
					if(isMapping)
						$('.course-map').chosen({'allow_single_deselect': true});
						if($('.select-all-courses').length > 0)
	        				$('.select-all-courses').prop('checked',false);
		        },
		        dataSrc: function(data) {
		        	if(data.hasOwnProperty('error') && data.error != '') {
		        		var form = $('#collapseFilters form.filter-form').length > 0 ? $('#collapseFilters form.filter-form') : $('.card.shadow');
						$('html, body').animate({scrollTop: form.offset().top - 100});
						form.before('<div class="alert alert-danger">' + data.error + '</div>');
						setTimeout(function() {
						  $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
						},3000);
						return [];
					}
					return data.data;
		        }
	        },
			'pageLength': (isMapping ? 25 : (isMeta ? 50 : 10)),
			'columnDefs': colDefs,
			'order': [[(!isMapping ? 1 : 0),(isFile ? 'desc' : 'asc')]],
			'ordering': !isMeta && !isCourses,
			'autoWidth': false
		};
		if(isMeta) {
			options['dom'] = "<'table-responsive'tr><'row'<'col-sm-12 col-md-2'l><'col-sm-12 col-md-5 no-padding'i><'col-sm-12 col-md-5'p>>";
		}
		else {
			options['dom'] = "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
					"<'table-responsive'tr>" +
					"<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>";
		}
		$('.columns-select').trigger('change');
		table = $('#dataTable').DataTable(options);
	}
    setListFilterTags();
    if($('.columns-sortable').length > 0)
    	$('.columns-sortable').sortable({
    		update: function(e,ui) {
    			listColumns = [];
    			$('.columns-sortable span.badge').each(function() {
    				listColumns.push($(this).attr('data-slug'));
    			});
    		}
    	});
});

function filterData() {
	var filters = {};
	var form = $('form.filter-form');
	var filterData = {};
	if(form.length > 0)
   		filterData = form.serializeArray();
   	else if($('.filter-form').length > 0)
   		filterData = $('.filter-form :input').serializeArray();
    filterData.push({name: 'show_actions',value: $('table th.col-actions').length > 0});
	$.each(filterData,function(i,val) {
		var name = val.name;
		var isArray = false;
		if(name.indexOf('[]') !== -1) {
			name = name.substring(0,name.indexOf('[]'));
			isArray = true;
			if(!filters.hasOwnProperty(name))
				filters[name] = [];
		}
		if(isArray)
			filters[name].push(val.value);
		else
        	filters[name] = val.value;
    });
    return filters;
}

$(document).on('click','form.filter-form button[type="submit"]', function(e) {
	e.preventDefault();
	if(table != null)
    	table.ajax.reload();
	return false;
});

$(document).on('click','.clear-filters',function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form.filter-form');
  	form[0].reset();
  	$('input[type="date"],input[type="number"],input[type="text"]',form).val('');
  	$('.chosen-select',form).val('').trigger('chosen:updated');
  	$('input[type="radio"]',form).attr('checked',false);
  	$('select',form).val('');
  	$('button[type="submit"]',form).trigger('click');
    return false;
});

$(document).on('change','.columns-select:not(.title-select)',function(e) {
	var items = $(this).val();
	$.each(items,function(i,item) {
		if($.inArray(item,listColumns) == -1)
			listColumns.push(item);
	});
	var diff = $(listColumns).not(items).get();
	$.each(diff,function(i,item) {
		listColumns.splice($.inArray(item, listColumns),1);
	});
	setColumnsList();
});

function setColumnsList() {
	var html = '';
	$.each(listColumns,function(i,col) {
		html += '<span class="badge badge-info mr-1 mb-2" data-slug="' + col + '">' + $('select.columns-select option[value="' + col + '"]').text() + '</span>';
	});
	$('.columns-sortable').html(html);
}

$(document).on('click','.btn-select-columns',function(e) {
	e.preventDefault();
	if(listColumns.length == 0)
		return false;
	const d = new Date();
  	d.setTime(d.getTime() + 31536000000);
	document.cookie = ($('#dataTable').hasClass('mapping-table') ? 'mapping' : 'meta') + '_columns_' + userId + '=' + listColumns.join(',') + ";expires=" + d.toUTCString() + ';';
	window.location.reload();
	return false;
});

$(document).on('change','.filter-select',function(e) {
	$('.filter-wrapper').addClass('hide');
	var slug = $(this).val();
	if(slug != '') {
		var wrapper = $('.filter-wrapper[data-slug="' + slug + '"]');
		wrapper.removeClass('hide');
		if($('.chosen-select',wrapper).length > 0)
			$('.chosen-select',wrapper).chosen();
	}
});

function setListFilterTags() {
  var html = '';
  $('form .filter-input').each(function(e) {
    var val = $(this).val();
    var name = $(this).attr('name');
    if(val == '')
      return;
  	if($(this).is('select'))
  		val = $('option:selected',this).text();
  	var operator = $('[name="' + name + '_operator"]').length > 0 ? $('[name="' + name + '_operator"]').val() : '=';
  	var text = $(this).attr('data-label') + ' ' + operator + ' ' + val;
    html += '<span class="badge badge-pill badge-light badge-filter mr-1 mb-1 p-2" data-slug="' + $(this).attr('name') + '"><span class="filter-text pointer" title="' + text + '" data-toggle="tooltip">' + text + '</span><span class="filter-remove ml-2"><i class="fa fa-times pointer"></i></span></span>';
  });
  if(html != '')
    $('.filter-badges').html(html).removeClass('hide');
  else
    $('.filter-badges').html('').addClass('hide');
  $('.filter-text[data-toggle="tooltip"]').tooltip();
}

$(document).on('click','.btn-add-filter',function(e) {
	e.preventDefault();
	if(table != null)
    	table.ajax.reload();
	return false;
});

$(document).on('click','.filter-badges .badge[data-slug] .filter-text',function(e) {
	e.preventDefault();
	var slug = $(this).parent('.badge').attr('data-slug');
	$('.filter-select').val(slug).trigger('chosen:updated').trigger('change');
	return false;
});

$(document).on('click','.filter-badges .badge[data-slug] .filter-remove',function(e) {
	e.preventDefault();
	var slug = $(this).parent('.badge').attr('data-slug');
	$('[name="' + slug + '"]').val('').trigger('chosen:updated').trigger('change');
	if($('select[name="' + slug + '_operator' + '"]').length > 0)
		$('select[name="' + slug + '_operator' + '"]').val('=');
	if($('.filter-select').val() == slug)
		$('.filter-select').val('').trigger('chosen:updated').trigger('change');
	$(this).parent('.badge').remove();	
	if(table != null)
    	table.ajax.reload();
	return false;
});

$(document).on('click','.export-courses',function(e) {
	e.preventDefault();
	var obj = $(this);
	obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
	if($('.dataTables_filter input[type="search"]').length > 0)
		$('form.filter-form').append('<input type="hidden" name="wildcard_search" value="' + $('.dataTables_filter input[type="search"]').val() + '" />');
	$('form.filter-form').trigger('submit');
	$('input[name="wildcard_search"]').remove();
	obj.attr('disabled', false).html('Export');
	return false;
});

$(document).on('click','.view-course-meta',function(e) {
	e.preventDefault();
	var obj = $(this);
	$.ajax({
        url: obj.attr('data-href'),
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-html',obj.html());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
        	if(res.hasOwnProperty('error') && res.error != '') {
        		$('.card').before('<div class="alert alert-danger">' + res.error + '</div>');
        		setTimeout(function() { $('.alert-danger').remove(); }, 2000);
        	}
        	var modal = $('.course-meta-modal');
        	if(res.hasOwnProperty('html') && res.html != '')
        		$('.modal-body',modal).html(res.html);
        	$('.modal-title',modal).html(obj.attr('data-title'));
        	modal.modal('show');
        },
        complete: function() {
          obj.attr('disabled', false).html(obj.attr('data-html'));
        }
    });
	return false;
});

$(document).on('click','.btn-select-course',function(e) {
	var obj = $(this);
	var bSelect = obj.is(':checked');
	$.ajax({
        url: baseUrl + 'customer/courses/' + (bSelect ? 'select' : 'unselect') + '/' + $('.customer_id').val(),
        type: 'POST',
        data: { courseId: obj.attr('data-id') },
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-html',obj.html());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
        	obj.attr('disabled', false);
        	if(res.hasOwnProperty('error') && res.error != '') {
        		$('.card').before('<div class="alert alert-danger">' + res.error + '</div>');
        		setTimeout(function() { $('.alert-danger').remove(); }, 2000);
        		obj.html(obj.attr('data-html'));
        		return;
        	}
        	if(bSelect)
        		obj.html('<i class="fa fa-minus"></i>').attr('data-select',0).removeClass('btn-primary').addClass('btn-danger').attr('title','Un-Select Course');
        	else
        		obj.html('<i class="fa fa-check"></i>').attr('data-select',1).removeClass('btn-danger').addClass('btn-primary').attr('title','Select Course');
        }
    });
});

$(document).on('click','.btn-action-all',function(e) {
	e.preventDefault();
	var obj = $(this);
	var bSelect = obj.attr('data-action') == 'publish';
	var data = $('form.filter-form').serializeArray();
	if($('.dataTables_filter input[type="search"]').val() != '')
		data.push({ name:'search', value:$('.dataTables_filter input[type="search"]').val() });
	$.ajax({
        url: baseUrl + 'customer/courses/' + (bSelect ? 'select' : 'unselect') + '/' + $('.customer_id').val(),
        type: 'POST',
        data: data,
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-html',obj.html());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
        	obj.attr('disabled', false);
        	if(res.hasOwnProperty('error') && res.error != '') {
        		$('.card').before('<div class="alert alert-danger">' + res.error + '</div>');
        		setTimeout(function() { $('.alert-danger').remove(); }, 2000);
        		return;
        	}
        	if(table != null)
    			table.ajax.reload();
        },
        complete: function() {
        	obj.html(obj.attr('data-html'));
        }
    });
	return false;
});