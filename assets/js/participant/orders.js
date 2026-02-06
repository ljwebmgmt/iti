var table = null;
var bLoading = false;
$(function() {
	if($('#dataTable').length > 0) {
		$.fn.dataTable.ext.errMode = 'none';
		var colDefs = [
			{'searchable': false, 'targets': '_all'},
			{'className': 'text-center','targets': [0,2,5,6,7,8] },
			{'className': 'text-right','targets': [4] },
			{'className': 'text-center text-capitalize','targets': [3] }
		];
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
	        		$('.alert:not(.persistent-alert)').remove();
		          	$('.btn-add-filter:visible').html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
					$('.export-orders').addClass('hide');
		        },
		        complete: function(data) {
		          	$('.btn-add-filter:visible').attr('disabled', false).html('Filter');
					bLoading = false;
					var dateText = $('.date-range-picker').val();
					$('.daterange-text').text((dateText == '' ? 'All Dates' : dateText));
					if(data['responseJSON'].recordsFiltered > 0)
						$('.export-orders').removeClass('hide');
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
			'pageLength': 50,
			'columnDefs': colDefs,
			'order': [[8,'desc']],
			'autoWidth': false
		};
		table = $('#dataTable').DataTable(options);
	}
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
  	$('input[name="start_date"],input[name="end_date"],input[type="number"],input[type="text"]',form).val('');
  	$('.chosen-select',form).val('').trigger('chosen:updated');
  	$('select',form).val('');
  	$('button[type="submit"]',form).trigger('click');
    return false;
});

$(document).on('click','.export-orders',function(e) {
	e.preventDefault();
	var obj = $(this);
	obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
	if($('.dataTables_filter input[type="search"]').length > 0)
		$('form.filter-form').append('<input type="hidden" name="wildcard_search" value="' + $('.dataTables_filter input[type="search"]').val() + '" />');
	$('form.filter-form').trigger('submit');
	$('input[name="wildcard_search"]').remove();
	obj.attr('disabled', false).html('Export Orders');
	return false;
});

$(document).on('click','.open-details',function(e) {
	e.preventDefault();
	var modal = $('#details-modal');
	$('.order-number',modal).text($(this).attr('data-order'));
	modal.modal('show');
	$('#details-iframe',modal).attr('src',$(this).attr('href'));
	return false;
});

$(document).on('hidden.bs.modal','#details-modal',function(e) {
	$('#details-iframe').removeAttr('src');
});

$(document).on('change','select[name="customer_name"]',function(e) {
	if($(this).val() == '')
		return;
	$('.date-range-picker').val('');
	clearRangePicker();
});