<?php $dropdownFields = ['course_type' => 'aCourseType','filter_job_title' => 'aJobTitles','publisher' => 'aPublishers','category' => 'aCategory']; ?>
<div>
    <div class="submission-summary row hide"></div>
  	<div class="card border-0 project-list shadow">
    	<div class="card-body">
            <form class="meta-filter-form filter-form course-lpb-form" method="POST">
                <div class="job-title-wrapper" data-index="0">
                    <input type="hidden" name="job_title" value="<?php echo implode(',', $aTitles); ?>">
                    <?php if($is_custom): ?>
                        <div class="row mb-2 custom-job-title-wrapper">
                            <div class="form-group col-md-12">
                                <label>New Learning Path Name</label>
                                <input type="text" class="form-control form-input" name="other_job_title" required />
                                <div class="invalid-feedback">This field is required</div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="row mb-2 another-job-title-wrapper hide">
                        <div class="col-md-12">
                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label>Start with Existing Learning Path</label>
                                    <select class="chosen-select form-control columns-select title-select form-input chosen-select" data-placeholder="Select Job Title...." data-name="job_title">
                                        <option></option>
                                        <?php 
                                        foreach ($aJobTitles as $titleId => $jobTitle): 
                                            $bSelected = in_array($titleId, $aTitles);
                                        ?>
                                            <option value="<?php echo $titleId; ?>" <?php echo ($bSelected ? 'selected' : ''); ?>><?php echo $jobTitle; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-1 text-center"><label></label><h4>OR</h4></div>
                                <div class="form-group col-md-6">
                                    <label>Start from Scratch, Enter New Learning Path Name</label>
                                    <input type="text" class="form-control form-input" data-name="other_job_title" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <div class="accordion">
                            <div class="card">
                                <div class="card-header py-0 bg-primary">
                                    <button type="button" class="btn no-hover px-0 py-2 text-white w-100 text-left position-relative" data-toggle="collapse" data-target="#collapse_selected" aria-expanded="true" aria-controls="collapse_selected">
                                        <i class="fa fa-chevron-up fa-2x position-absolute" style="top: 30%;right: 0;"></i>
                                        <h5 class="mb-0">Current Courses in the Learning Path</h5>
                                        <div class="help-text mb-2"><i>Drag, drop and/or delete rows to customize the learning path. You will be able to add Additional Courses below.</i></div>
                                    </button>
                                </div>
                                <div id="collapse_selected" class="collapse show" data-parent=".accordion">
                                    <div class="card-body">
                                        <div class="selected-courses-wrapper">
                                            <div class="courses-table-wrapper">
                                                <table class="table table-bordered table-sm selected-courses-table">
                                                    <thead>
                                                        <tr>
                                                            <th></th>
                                                            <th class="text-center" style="width: 200px;">Image</th>
                                                            <th class="text-center" style="width: 60%;">Title</th>
                                                            <th class="text-center">Course Type</th>
                                                            <th class="text-center">Discipline</th>
                                                            <th class="text-center">Duration (mins.)</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if(isset($selectedCourses) && !empty($selectedCourses)):
                                                            foreach($selectedCourses as $course): 
                                                                $fields = explode('$;$', $course['meta_fields']);
                                                                $meta = [];
                                                                foreach ($fields as $field) {
                                                                    $parts = explode('|;', $field);
                                                                    if(isset($aMeta[$parts[0]]))
                                                                        $meta[$aMeta[$parts[0]]] = $parts[1];
                                                                }
                                                            ?>
                                                                <tr data-id="<?php echo $course['id']; ?>">
                                                                    <td class="text-center align-middle">
                                                                        <i class="fa fa-arrows-alt text-primary"></i>
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <?php if($course['image'] != ''): ?>
                                                                            <img src="<?php echo $course['image']; ?>" width="200" />
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td>
                                                                        <?php echo $course['title']; ?>
                                                                        <?php if($course['description'] != ''): ?>
                                                                            <div><small class="font-weight-italic"><?php echo $course['description']; ?></small></div>
                                                                        <?php endif; ?>        
                                                                    </td>
                                                                    <td class="text-center"><?php echo $course['course_type']; ?></td>
                                                                    <td class="text-center"><?php echo (isset($meta['category']) ? $meta['category'] : ''); ?></td>
                                                                    <td class="text-center"><?php echo (isset($meta['duration']) ? $meta['duration'] : ''); ?></td>
                                                                    <td class="text-center align-middle">
                                                                        <i class="fa fa-copy text-primary mr-2 duplicate-course pointer" title="Duplicate Course" />
                                                                        <button class="btn text-default p-0 remove-selected-course" title="Remove Course"><i class="fa fa-trash"></i></button>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <tr class="no-courses"><th class="text-center" colspan="<?php echo count($aColumns) + 3; ?>">No Courses selected yet</th></tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header py-0 bg-primary">
                                    <button type="button" class="btn no-hover px-0 py-2 w-100 text-white text-left position-relative" data-toggle="collapse" data-target="#collapse_additional" aria-expanded="true" aria-controls="collapse_additional">
                                        <i class="fa fa-chevron-down fa-2x position-absolute" style="top: 30%;right: 0;"></i>
                                        <h5 class="mb-0">Add More Courses to the Learning Path</h5>
                                        <div class="help-text mb-2"><i>Filter, search and add.</i></div>
                                    </button>
                                </div>
                                <div id="collapse_additional" class="collapse" data-parent=".accordion">
                                    <div class="card-body">
                                        <div class="row mb-2">
                                            <div class="col-md-12">
                                                <div class="form-group row">
                                                    <label class="col-1 col-form-label"><i class="fa fa-filter"></i> Filters: </label>
                                                    <div class="col-3">
                                                        <select class="form-control filter-select" data-placeholder="Select Filter....">
                                                            <option value="">Select Field</option>
                                                            <?php foreach ($aFilters as $field): ?>
                                                                <option value="<?php echo $field['slug']; ?>"><?php echo ($field['slug'] == 'category' ? 'Discipline' : $field['title']); ?></option>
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
                                        <div class="iti-courses-wrapper">
                                            <table class="table table-bordered table-sm ajax-grid select-courses-table mb-4" id="dataTable" width="100%" cellspacing="0">
                                                <thead>
                                                    <tr>
                                                        <th class="col-actions text-center"><input type="checkbox" class="select-all-courses" /></th>
                                                        <th class="text-center" style="width: 200px;">Image</th>
                                                        <th class="text-center" style="width: 60%;">Title</th>
                                                        <th class="text-center">Course Type</th>
                                                        <th class="text-center">Discipline</th>
                                                        <th class="text-center">Duration (mins.)</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="actions-row text-right mt-2">
                    <button type="button" class="btn btn-info btn-submit-courses add-another-job-title mr-2">Save & New</button>
                    <button type="button" class="btn btn-primary btn-submit-courses">Save</button>
                    <div class="clearfix"></div>
                </div>
                <input type="hidden" name="lpb_customer_id" value="<?php echo $lpb_customer_id; ?>">
                <?php if(isset($submission_id) && $submission_id > 0): ?>
                    <input type="hidden" name="submission_id" value="<?php echo $submission_id; ?>">
                <?php endif; ?>
            </form>
        </div>
	</div>
</div>