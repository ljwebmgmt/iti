$(document).ready(function() {
	if(localStorage.getItem('iti_username') !== null) {
		$('input[name="email"]').val(localStorage.getItem('iti_username'));
		$('input[name="remember_me"]').attr('checked',true);
	}
	if(localStorage.getItem('iti_password') !== null)
		$('input[name="password"]').val(localStorage.getItem('iti_password'));
});

$(document).on('click','.btn-submit', function(e) {
	e.preventDefault();
	var obj = $(this);
	var form = $('.user');
	try {
		
		if($('input[name="email"]',form).val() == '')
			throw 'Please enter your email address';
		if($('input[name="password"]',form).val() == '')
			throw 'Please enter your password';
		var error = '';
		$.ajax({
			url: baseUrl + 'login',
			type: 'POST',
			data: form.serialize(),
			async: false,
			dataType: 'json',
			beforeSend: function() {
				obj.attr('disabled',true).html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>');
			},
			success: function(res) {
				if(res.hasOwnProperty('error') && res.error != '') {
					error = res.error;
					return;
				}
				localStorage.removeItem('iti_username');
				localStorage.removeItem('iti_password');
				if($('input[name="remember_me"]').is(':checked')) {
					localStorage.setItem('iti_username', $('input[name="email"]',form).val());
					localStorage.setItem('iti_password', $('input[name="password"]',form).val());
				}
				window.location.href = res.url;
			},
			complete: function() {
				obj.attr('disabled', false).html('Login');
			}
		});
		if(error != '')
			throw error;
	}
	catch(ex) {
		form.before('<div class="alert alert-danger">' + ex + '</div>');
		setTimeout(function() {
			$('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
		},3000);
	}
	return false;
});