<!DOCTYPE html>
<html>
<body>
	<p>Hello <?php echo $name; ?>,</p>
	<p>Your account has been created on Industrial Training International (ITI) portal and your login credentials are listed below:</p>
	<p><strong>Username: </strong><?php echo $email; ?></p>
	<p><strong>Password: </strong><?php echo isset($confirm_password) && $confirm_password != '' ? $confirm_password : 'If you do not remember your password you can reset it by <a href="' . HTTP_MAIN_SERVER . 'forgot_password?email=' . $email . '">clicking here</a>'; ?></p>
	<p>To sign in to your account, please visit http://api.iti.com/login or <a href="http://api.iti.com/login">click here</a></p>
	<?php if(isset($confirm_password) && $confirm_password != ''): ?>
		<p>For your security, we recommend that you reset your password after your initial login.</p>
	<?php endif; ?>
	<p>If you have any questions about your account or need more information, please don't hesitate to contact us.</p>
	{FOOTER}
</body>
</html>