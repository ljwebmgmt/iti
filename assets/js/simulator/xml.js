$(document).ready(function() {
	$('input[name="chapters"]').tagsinput({
		confirmKeys: [9, 13, 188]
	});
	$('input[name="chapters"]').on('itemAdded',function(e) {
		$('input[name="chapters"]').tagsinput('focus');
	});
});

$(document).on('click','.btn-filter-course-types',function(e) {
	e.preventDefault();
	var types = $('select[name="course_types[]"]').val();
	if(types.length == 0)
		return false;
	const d = new Date();
  	d.setTime(d.getTime() + 31536000000);
	document.cookie = 'simulator_course_types_' + userId + '=' + types.join(',') + ";expires=" + d.toUTCString() + ';';
	window.location.reload();
	return false;
});

$(document).on('click','.scenario-select',function(e) {
	$('input[type="checkbox"][name^="' + $(this).attr('data-name') + '"][value="' + $(this).val() + '"]').attr('checked',$(this).is(':checked'));
});

$(document).on('click','.popover-body .close[id]',function(e) {
	var ele = $('i.scenario-popover[data-id="' + $(this).attr('id') + '"]');
	if(ele.length == 0)
		return;
	ele.popover('hide');
});