var table = null;
var bLoading = false;
var listColumns = [];
var center = [];
$(function() {
	if(typeof isEvent !== undefined && isEvent == 1) {
		var order = [1,'desc'];
		center = [4,5,6];
	}
	else {
		var order = [9,'desc'];
		if(customerId == 0)
			center = [0,6,7,8,9,10,11];
		else {
			center = [0,2,3,4,5,6]; 
			order = [4,'desc'];
		}
	}

	if($('#dataTable').length > 0) {
		$.fn.dataTable.ext.errMode = 'none';
		var colDefs = [
			{'searchable': false, 'targets': '_all'},
			{'className': 'text-center','targets': center }
		];
		if($('table th.col-actions').length > 0) {
			colDefs.push({'sortable': false, 'targets': [0]});			
		}
		var options = {
			'dom':  "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
					"<'table-responsive'tr>" +
					"<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
			'processing': true,
	        'serverSide': true,
	        'searching': true,
	        'ajax': {
	        	url: window.location.href,
	        	type: 'POST',
	        	data: function(data, settings) {
	        		data.filters = filterData();
	        	},
	        	beforeSend: function() {
	        		$('.alert').remove();
		          	$('.btn-add-filter:visible').html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		        },
		        complete: function() {
		          	$('.btn-add-filter:visible').attr('disabled', false).html('Filter');
		          	setListFilterTags();
					bLoading = false;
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
			'pageLength': 25,
			'columnDefs': colDefs,
			'autoWidth': false,
			'order': [order]
		};
		table = $('#dataTable').DataTable(options);
	}
    setListFilterTags();
});

function filterData() {
	var filters = {};
	var form = $('form.filter-form');
    var filterData = form.serializeArray();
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
  	if($(this).is('select')) {
  		vals = [];
  		$('option:selected',this).each(function() {
  			vals.push($(this).text());
  		});
  		if(vals.length > 0)
  			val = vals.join(' OR ');
  	}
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

$(document).on('click','.btn-clone-submission',function(e) {
	e.preventDefault();
	if(!window.confirm('Are you sure you want to clone this submission?'))
		return false;
	var obj = $(this);
	$.ajax({
		url: obj.attr('data-href'),
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				alert(res.error);
				return;
			}
			window.location.href = res.url;
		},
		complete: function() {
			obj.attr('disabled', false).html('<i class="fa fa-copy"></i>');
		}
	});
	return false;
});


$(document).on('click','.btn-consolidated-generate',function(e) {
	e.preventDefault();
	var obj = $(this);
	$.ajax({
		url: baseUrl + 'lpb/submission/consolidated_report/' + obj.attr('data-id'),
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				alert(res.error);
				return;
			}
			window.location.reload();
		},
		complete: function() {
			obj.attr('disabled', false).html('Generate');
		}
	});
	return false;
});

$(document).on('click','.btn-recommended-path-generate',function(e) {
	e.preventDefault();
	var obj = $(this);
	$.ajax({
		url: baseUrl + 'lpb/submission/recommended_path/' + obj.attr('data-id'),
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				alert(res.error);
				return;
			}
			window.location.reload();
		},
		complete: function() {
			obj.attr('disabled', false).html('Generate');
		}
	});
	return false;
});

$(document).on('click','.export-submissions',function(e) {
	e.preventDefault();
	var obj = $(this);
	obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
	if($('.dataTables_filter input[type="search"]').length > 0)
		$('form.filter-form').append('<input type="hidden" name="wildcard_search" value="' + $('.dataTables_filter input[type="search"]').val() + '" />');
	$('form.filter-form').trigger('submit');
	$('input[name="wildcard_search"]').remove();
	obj.attr('disabled', false).html('Export Submissions');
	return false;
});

$(document).on('click','.sync-events',function(e) {
	e.preventDefault();
	var obj = $(this);
	$.ajax({
		url: baseUrl + 'event/sync',
		dataType: 'json',
		beforeSend: function() {
			obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
		},
		success: function(res) {
			var alert = '';
			if(res.success)
				alert = '<div class="alert alert-success removeable-alert">' + res.success + '</div>';
			else
				alert = '<div class="alert alert-danger removeable-alert">' + res.error + '</div>';
			$('.card').before(alert);
			setTimeout(function() { $('.removeable-alert').remove(); }, 3000);
		},
		complete: function() {
			obj.remove();
		}
	});
	return false;
});