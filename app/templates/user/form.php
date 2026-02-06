<?php
    $app = \Slim\Slim::getInstance();
    $isCustomer = isset($user['panorama_ids']) && $user['panorama_ids'] != '';
?>
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary"><?php echo ($id > 0 ? 'Edit' : 'Add'); ?> User</h6>
        </div>
        <div class="card-body">
            <form class="redirect-form user-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>user/list<?php echo ($iType > 0 ? '/' . $iType : ''); ?>">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name">Name: </label>
                        <input type="text" class="form-control" name="name" id="name" value="<?php echo (isset($user['name']) ? $user['name'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="user_type">Type: </label>
                        <?php
                            $options = array('class' => 'form-control','prompt' => 'Select Option','required' => 'required');
                            if($iType > 0) {
                                echo '<input type="hidden" name="user_type" value="' . $iType . '" />';
                                $options['disabled'] = true;
                            }
                            echo CHtml::dropDownList('user_type',($iType > 0 ? $iType : $user['user_type']),$aTypes,$options);
                        ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">Email: </label>
                        <input type="text" class="form-control" name="email" id="email" value="<?php echo (isset($user['email']) ? $user['email'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="phone">Phone: </label>
                        <input type="tel" class="form-control phone-field" name="phone" id="phone" value="<?php echo (isset($user['phone']) ? $user['phone'] : ''); ?>" />
                    </div>
                </div>
                <?php $bAdmin = $_SESSION['is_administrator'] == 1; ?>
                <?php if(($id == 0 || $bAdmin)): ?>
                    <?php if($id > 0): ?>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <button type="button" class="btn btn-link no-padding btn-change-password">Change Password</button>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="form-row <?php echo $id > 0 ? 'hide' : ''; ?> password-form">
                        <div class="form-group col-md-6">
                            <label for="password">Password: </label>
                            <input type="password" class="form-control" name="password" id="password" <?php echo ($id == 0 ? 'required' : ''); ?> />
                            <div class="invalid-feedback">This field is required.</div>

                        </div>
                        <div class="form-group col-md-6">
                            <label for="confirm_password">Confirm Password: </label>
                            <input type="password" class="form-control" name="confirm_password" id="confirm_password" <?php echo ($id == 0 ? 'required' : ''); ?> />
                            <div class="invalid-feedback">This field is required.</div>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="form-row">
                    <div class="form-group col-md-6 non-customer-field <?php echo ($isCustomer ? 'hide' : ''); ?>">
                        <label for="avatar">Avatar: </label>
                        <div class="custom-file">
                          <input type="file" class="custom-file-input" id="avatar" name="avatar">
                          <label class="custom-file-label" for="avatar">Choose file</label>
                        </div>
                        <?php if(isset($user['avatar']) && $user['avatar'] != '' && file_exists(DIR_FILES . '/avatars/' . $user['avatar'])): ?>
                            <img class="avatar-icon" width="96" height="96" src="<?php echo HTTP_FILES . '/avatars/' . $user['avatar']; ?>" >
                        <?php endif; ?>
                    </div>
                    <div class="form-group col-md-6 customer-field <?php echo (!$isCustomer ? 'hide' : ''); ?>">
                        <label for="avatar">Panorama(s): </label>
                        <?php echo CHtml::dropDownList('panorama_ids[]',(isset($user['panorama_ids']) ? explode(',',$user['panorama_ids']) : []),$aPanoramas,array('class' => 'form-control chosen-select','required' => 'required','multiple' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <?php if($id == 0): ?>
                        <div class="form-group col-md-6">
                            <label>Send Email: </label>
                            <div class="form-control">
                                <div class="form-check form-check-inline">
                                  <input class="form-check-input" type="radio" name="send_email" id="send_email_yes" value="1" checked="true">
                                  <label class="form-check-label" for="send_email_yes">Yes</label>
                                </div>
                                <div class="form-check form-check-inline">
                                  <input class="form-check-input" type="radio" name="send_email" id="send_email_no" value="0">
                                  <label class="form-check-label" for="send_email_no">No</label>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
                <input type="hidden" name="id" value="<?php echo $id; ?>">
            </form>
        </div>
    </div>
</div>