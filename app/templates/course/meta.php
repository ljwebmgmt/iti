<div class="container-fluid">
    <form class="<?php echo ($id == '' ? 'redirect-form' : 'reload-form'); ?>" method="POST" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>course/list">
      	<div class="card shadow mb-4 project-list">
      		<div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <?php echo $header_title; ?>
                    <button type="submit" class="btn btn-primary float-right">Submit</button>
                    <button type="button" class="btn btn-secondary float-right mr-2 btn-back">Cancel</button>
                </h6>
            </div>
        	<div class="card-body">
                <div>
                    <?php if($id != ''): ?>
                        <fieldset>
                            <legend>Thought Industries Field</legend>
                        </fieldset>
                        <table class="table table-sm table-bordered table-striped" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">Field</th>
                                    <th>Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fields['ti'] as $field): ?>
                                    <tr>
                                        <td><?php echo $field['title']; ?></td>
                                        <td><?php echo (isset($courseValues[$field['slug']]) ? $courseValues[$field['slug']] : (isset($customValues[$field['slug']]) ? $customValues[$field['slug']] : '')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <hr/>
                    <?php endif; ?>
                    <?php if($id == '' || $courseValues['manual_add'] == 1): ?>
                        <div class="form-row">
                            <?php if($id == ''): ?>
                                <div class="form-group col-md-6">
                                    <label>Course ID: <span class="text-danger">*</span></label>
                                    <input name="course[id]" type="text" class="form-control" required />
                                    <div class="invalid-feedback">This field is required</div>
                                </div>
                            <?php endif; ?>
                            <div class="form-group col-md-6">
                                <label>Title: <span class="text-danger">*</span></label>
                                <input name="course[title]" type="text" class="form-control" value="<?php echo (isset($courseValues['title']) ? $courseValues['title'] : ''); ?>" required />
                                <div class="invalid-feedback">This field is required</div>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Customer:</label>
                                <?php echo CHtml::dropDownList('course[customer_id]',(isset($courseValues['customer']) ? $courseValues['customer'] : ''),$aCustomers,['class' => 'form-control chosen-select','prompt' => '']); ?>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Publisher:</label>
                                <input name="course[publisher]" type="text" class="form-control" value="<?php echo (isset($courseValues['publisher']) ? $courseValues['publisher'] : ''); ?>" />
                            </div>
                            <div class="form-group col-md-6">
                                <label>Image:</label>
                                <div class="custom-file">
                                  <input type="file" name="file" class="custom-file-input" accept="image/*">
                                  <label class="custom-file-label">Click to browse</label>
                                </div>
                                <?php if(isset($courseValues['image']) && $courseValues['image'] != '' && file_exists(str_replace(HTTP_FILES, DIR_FILES, $courseValues['image']))): ?>
                                    <a href="<?php echo $courseValues['image']; ?>" target="_blank">View Image</a>
                                    <input type="hidden" name="course[image]" value="<?php echo $courseValues['image']; ?>">
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="course[manual_add]" value="1">
                        </div>
                    <?php endif; ?>
                    <fieldset>
                        <legend>Meta Fields</legend>
                         <div class="form-row">
                            <?php foreach ($fields['meta'] as $field): 
                                $val = isset($metaValues[$field['id']]) ? $metaValues[$field['id']] : '';
                            ?>
                                <div class="form-group col-md-<?php echo ($field['field_type'] == 'longtext' ? '12' : '6'); ?>">
                                     <label for="<?php echo $field['slug']; ?>"><?php echo $field['title']; ?>: </label>
                                    <?php if($field['field_type'] != 'longtext'): ?>
                                        <input name="fields[<?php echo $field['id']; ?>]" type="<?php echo strtolower($field['field_type']); ?>" class="form-control" value="<?php echo $val; ?>" />
                                    <?php else: ?>
                                        <textarea name="fields[<?php echo $field['id']; ?>]" class="form-control wysihtml" rows="3"><?php echo $val; ?></textarea>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="text-right">
                        <button type="button" class="btn btn-light btn-back">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit</button>                    
                    </div>
                </div>   
            </div>
    	</div>
    </form>
</div>