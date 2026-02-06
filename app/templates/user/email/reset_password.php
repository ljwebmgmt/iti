<!DOCTYPE html>
<html>
<body>
	<p>Hello <?php echo $name; ?>,</p>
	<p>You recently requested to reset your password for your Industrial Training International (ITI) Portal account, below is your new system generated temporary password:</p>
	<p><strong>Temporary Password: </strong><?php echo $password; ?></p>
	<p>For your security, we recommend that you reset your password after your initial login.<br/>To sign in to your account, please visit http://api.iti.com/login or <a href="http://api.iti.com/login">click here</a></p>
	<p>If you have any questions about your account, please don’t hesitate to contact us.</p>
	{FOOTER}
</body>
</html>