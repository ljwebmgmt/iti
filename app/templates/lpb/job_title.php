<?php $dropdownFields = ['course_type' => 'aCourseType','publisher' => 'publishers']; ?>
<div class="container-fluid">
    <form class="reload-form" method="POST">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    Job Title
                    <button class="btn btn-secondary btn-back float-right">Cancel / Back</button>
                    <button type="submit" class="btn btn-primary float-right mr-2">Submit</button>                    
                </h6>
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name">Title: </label>
                        <input type="text" class="form-control" name="title" id="title" value="<?php echo (isset($job_title['title']) ? $job_title['title'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="category_id">Category: </label>
                        <?php echo CHtml::dropDownList('category_ids[]',(isset($job_title['category_ids']) ? explode(',',$job_title['category_ids']) : []),$categories,['class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','required' => true,'multiple' => true]); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-12">
                        <label for="description">Short Description: </label>
                        <textarea name="description" id="description" rows="2" class="form-control"><?php echo $job_title['description']; ?></textarea>
                    </div>
                    <div class="form-group col-md-12">
                        <label for="long_description">Long Description: </label>
                        <textarea name="long_description" id="long_description" rows="5" class="form-control wysihtml"><?php echo $job_title['long_description']; ?></textarea>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="publishers">Publishers: </label>
                        <?php echo CHtml::dropDownList('publishers[]',(isset($job_title['publishers']) ? explode(',', $job_title['publishers']) : []),$publishers,['class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','multiple' => true]); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file">Image: </label>
                        <div class="custom-file">
                            <input type="file" class="form-control custom-file-input" name="file" id="file" accept="image/*" />
                            <label class="custom-file-label">Choose file</label>
                        </div>
                        <?php if(isset($job_title['image']) && $job_title['image'] != '' && file_exists(DIR_FILES . '/job_titles/' . $job_title['image'])): ?>
                            <a href="<?php echo HTTP_FILES . '/job_titles/' . $job_title['image']; ?>" target="_blank">View Image</a>
                        <?php endif; ?>
                    </div>
                </div>
                <fieldset>
                    <legend>Select Recommended Courses</legend>
                    <br/>
                     <div>
                        <div class="filter-form">
                            <div>
                                <div class="row mb-2">
                                    <div class="col-md-12">
                                        <div class="form-group row">
                                            <label class="col-1 col-form-label"><i class="fa fa-filter"></i> Filters: </label>
                                            <div class="col-3">
                                                <select class="chosen-select form-control filter-select deselect" data-placeholder="Select Filter....">
                                                    <option value=""></option>
                                                    <?php foreach ($aFilters as $field): ?>
                                                        <option value="<?php echo $field['slug']; ?>"><?php echo $field['title']; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <?php foreach ($aFilters as $field): ?>
                                                <div class="col-8 filter-wrapper hide" data-slug="<?php echo $field['slug']; ?>">
                                                    <?php if(isset($dropdownFields[$field['slug']])): ?>
                                                        <?php echo CHtml::dropDownList($field['slug'],(isset($filters[$field['slug']]) ? $filters[$field['slug']] : ''),${$dropdownFields[$field['slug']]},array('class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $field['title'])); ?>
                                                    <?php else: 
                                                        $type = $field['field_type'] != 'longtext' ? strtolower($field['field_type']) : 'text';
                                                    ?>
                                                    <div class="row">
                                                        <div class="col-3">
                                                            <select name="<?php echo $field['slug'] . '_operator'; ?>" class="form-control operator-select">
                                                                <?php 
                                                                    $operators = ['=' => 'is equal to','!=' => 'is not equal to']; 
                                                                    if($type == 'text')
                                                                        $additional = ['LIKE' => 'contains','NOT LIKE' => 'does not contain'];
                                                                    else
                                                                        $additional = ['>=' => 'greater than or equal to','<=' => 'less than or equal to'];
                                                                    $operators = $type == 'text' ? array_merge($additional,$operators) : array_merge($operators,$additional);
                                                                    foreach($operators as $operator => $operatorLabel):
                                                                ?>
                                                                <option value="<?php echo $operator; ?>" <?php echo (isset($filters[$field['slug'] . '_operator']) && $filters[$field['slug'] . '_operator'] == $operator ? 'selected' : ''); ?>><?php echo $operatorLabel; ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-9">
                                                            <input name="<?php echo $field['slug']; ?>" id="<?php echo $field['slug']; ?>" type="<?php echo $type; ?>" class="form-control filter-input" data-label="<?php echo $field['title']; ?>" value="<?php echo (isset($filters[$field['slug']]) ? $filters[$field['slug']] :  ''); ?>" />
                                                            <?php if($field['slug'] == 'tags'): ?>
                                                                <small class="muted-text">Multiple tags can be entered separated by a comma.</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="help-text float-left"><i>Please click on 'Filter' button to apply filters on the courses listing.</i></div>
                                <button class="btn btn-primary btn-add-filter float-right">Filter</button>
                                <div class="clearfix"></div>
                                <div class="filter-badges mb-2"></div>
                                <hr/>
                            </div>
                        </div>
                    </div>
                    <h6 class="font-weight-bold border-bottom pb-1 mb-3">Administrator Learning Path</h6>
                    <div>
                        <div class="help-text"><i>You can drag & drop rows in the below table to set the order of the recommended courses</i></div>
                        <table class="table table-bordered table-sm selected-courses-table">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>Title</th>
                                    <th>Publisher</th>
                                    <th>Course Type</th>
                                    <th>Category</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($courses as $courseId): 
                                    if(!isset($courseTitles[$courseId]))
                                        continue;
                                ?>
                                    <tr data-id="<?php echo $courseId; ?>">
                                        <td class="text-center">
                                            <input type="checkbox" value="<?php echo $courseId; ?>" data-value="<?php echo $courseId; ?>">
                                            <i class="fa fa-copy text-primary ml-2 duplicate-course pointer" title="Duplicate Course" />
                                        </td>
                                        <?php echo $courseTitles[$courseId]; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-12">
                            <div class="courses-selection multiselect-transfer fullwidth-transfer revamped"></div>
                            <input type="hidden" name="courses" value="<?php echo implode(',', $courses); ?>">
                        </div>
                    </div>
                    <h6 class="font-weight-bold border-bottom pb-1 mb-3">Additional ITI Courses</h6>
                    <div class="iti-courses-wrapper">
                        <table class="table table-bordered table-sm ajax-grid select-courses-table" id="dataTable" width="100%" cellspacing="0" data-url="<?php echo HTTP_MAIN_SERVER; ?>course/lpb?admin=1">
                            <thead>
                                <tr>
                                    <th class="col-actions text-center"><input type="checkbox" class="select-all-courses" /></th>
                                    <th>Title</th>
                                    <th>Publisher</th>
                                    <th>Course Type</th>
                                    <th>Category</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </fieldset>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
            </div>
        </div>
    </form>
</div>