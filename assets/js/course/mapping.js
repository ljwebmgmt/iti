$(document).on('change','select[name="file"]',function(e) {
	var val = $(this).val();
	if(val == '')
		return;
	window.location.href = baseUrl + 'course/mapping/' + val;
});