<div class="container-fluid">
  	<div class="card shadow mb-4">
  		<div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary">Change Password</h6>
        </div>
    	<div class="card-body">
            <form method="POST" novalidate>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="staticEmail">Email</label>
                        <input type="text" readonly class="form-control-plaintext" id="staticEmail" value="<?php echo $aUser['email']; ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" class="form-control" id="current_password" required>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" class="form-control" id="new_password" required>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" id="confirm_password" required>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>  
                </div>
            </form>
    	</div>
	</div>
</div>