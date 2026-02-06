$(function() {
	$('.daterange-picker').daterangepicker();
	if($('.lpb-dashboard-range a[data-month].active').length > 0 && $('.lpb-dashboard-range a[data-month].active').attr('data-month') == 'custom')
		triggerDateRange();
});

$(document).on('click','.lpb-dashboard-range a[data-month]',function(e) {
	e.preventDefault();
	var month = $(this).attr('data-month');
	$('.dropdown-menu.lpb-dashboard-range .active').removeClass('active');
	if(month == 'custom') {
		$(this).addClass('active');
		$('.lpb-dashboard-range').dropdown('toggle');
		triggerDateRange();
	}
	else {
		$('.daterange-wrapper').addClass('hide');
		const d = new Date();
	  	d.setTime(d.getTime() + (60 * 1000));
		document.cookie = 'lpb_dashboard_month=' + month + ';expires="' + d.toUTCString() + '";';
		window.location.reload();
	}
	return false;
});

function triggerDateRange() {
	$('.daterange-wrapper').removeClass('hide');
	$('.dropdown-toggle').text('Custom Date Range');
}

$(document).on('click','.btn-date-apply',function(e) {
	e.preventDefault();
	var dateRange = $('.daterange-picker').val();
	if(dateRange == '')
		return false;
	const d = new Date();
  	d.setTime(d.getTime() + (60 * 1000));
	document.cookie = 'lpb_dashboard_month=custom;expires="' + d.toUTCString() + '";';
	document.cookie = 'lpb_dashboard_range=' + dateRange + ';expires="' + d.toUTCString() + '";';
	window.location.reload();
	return false;
});