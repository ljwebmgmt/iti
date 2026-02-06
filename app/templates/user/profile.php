<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary">Edit Profile</h6>
        </div>
        <div class="card-body">
            <form>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name">Name: </label>
                        <input type="text" class="form-control" name="name" id="name" value="<?php echo (isset($user['name']) ? $user['name'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="email">Email: </label>
                        <input type="text" class="form-control" name="email" id="email" value="<?php echo (isset($user['email']) ? $user['email'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="phone">Phone: </label>
                        <input type="tel" class="form-control phone-field" name="phone" id="phone" value="<?php echo (isset($user['phone']) ? $user['phone'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="ssn_number">Tax ID / SSN #: </label>
                        <input type="tel" class="form-control" name="user_information[ssn_number]" id="ssn_number" value="<?php echo (isset($user['user_information']['ssn_number']) ? $user['user_information']['ssn_number'] : '');  ?>" />
                    </div>
                    <div class="form-group col-md-12">
                        <label for="calendar_ids">Google Calendar Ids: </label>
                        <input type="text" class="form-control" name="user_information[calendar_ids]" id="calendar_ids" value="<?php echo (isset($user['user_information']['calendar_ids']) ? $user['user_information']['calendar_ids'] : '');  ?>" placeholder="Enter Google Calendar Id (comma separated if multiple)" />

                    </div>
                    <div class="form-group col-md-6">
                        <label for="avatar">Avatar: </label>
                        <div class="custom-file">
                          <input type="file" class="custom-file-input" id="avatar" name="avatar">
                          <label class="custom-file-label" for="avatar">Choose file</label>
                        </div>
                        <?php if(isset($user['avatar']) && $user['avatar'] != '' && file_exists(DIR_FILES . '/avatars/' . $user['avatar'])): ?>
                            <img class="avatar-icon" width="96" height="96" src="<?php echo HTTP_FILES . '/avatars/' . $user['avatar']; ?>" >
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
                <input type="hidden" name="id" value="<?php echo $id; ?>">
            </form>
        </div>
    </div>
</div>