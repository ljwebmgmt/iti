<?php $dropdownFields = ['customer_id' => 'aCustomers','status' => 'aStatus','course_type' => 'aCourseType','publisher' => 'aPublisher','display_author' => 'aAuthor']; ?>
<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                Courses
                <button class="btn btn-info float-right export-courses">Export</button>
                <?php if($has_edit_permission): ?>
                    <a href="<?php echo HTTP_MAIN_SERVER; ?>course" class="btn btn-primary float-right add-new-course mr-2">Add Course</a>
                <?php endif; ?>
            </h6>
        </div>
    	<div class="card-body">
            <div class="row mb-2">
                <div class="col-md-12">
                    <div class="form-group row mb-0">
                        <label class="col-1 col-form-label"><i class="fa fa-table"></i> Columns: </label>
                        <div class="col-11">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <button class="btn btn-warning btn-clear-all-columns" type="button" title="Clear All"><i class="fa fa-times"></i></button>
                                    <button class="btn btn-info btn-select-all-columns" type="button" title="Select All"><i class="fa fa-check-square"></i></button>
                                </div>
                                <select class="chosen-select form-control columns-select" data-placeholder="Select Columns...." multiple>
                                    <option></option>
                                    <?php 
                                    $sCols = [];
                                    foreach ($aMetaFields as $field): 
                                        $bSelected = in_array($field['slug'], $columns);
                                        if($bSelected)
                                            $sCols[$field['slug']] = $field['title'];
                                    ?>
                                        <option value="<?php echo $field['slug']; ?>" <?php echo ($bSelected ? 'selected' : ''); ?>><?php echo $field['title']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group row mb-0 align-items-center">
                        <label class="col-1 col-form-label"><i class="fa fa-table"></i> Order:</label>
                        <div class="col-9">
                            <div class="columns-sortable">
                                <?php foreach ($sCols as $slug => $title): ?>
                                    <span class="badge badge-info mr-1 mb-2" data-slug="<?php echo $slug; ?>"><?php echo $title; ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-2"><button class="btn btn-primary btn-select-columns float-right">Apply</button></div>
                    </div>
                </div>
            </div>
            <div class="help-text mb-2"><i>Rearrange columns by dragging and dropping them into the desired order. Click the 'Apply' button to apply and save your changes.</i></div>
            <div class="row mb-2">
                <div class="col-md-12">
                    <form class="meta-filter-form filter-form" action="<?php echo HTTP_MAIN_SERVER; ?>course/export" method="POST">
                        <div class="form-group row mb-0">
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
                                        <div class="input-group">
                                            <?php echo CHtml::dropDownList($field['slug'],(isset($filters[$field['slug']]) ? $filters[$field['slug']] : ''),${$dropdownFields[$field['slug']]},array('class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $field['title'])); ?>
                                            <div class="input-group-append">
                                                <button class="btn btn-primary btn-add-filter">Filter</button>
                                            </div>
                                        </div>
                                    <?php else: 
                                        $type = $field['field_type'] != 'longtext' ? strtolower($field['field_type']) : 'text';
                                    ?>
                                    <div class="row">
                                        <div class="col-3">
                                            <select name="<?php echo $field['slug'] . '_operator'; ?>" class="form-control operator-select">
                                                <?php 
                                                    $operators = $field['slug'] != 'tags' ? ['=' => 'is equal to','!=' => 'is not equal to'] : []; 
                                                    if($type == 'text')
                                                        $additional = ['LIKE' => 'contains','NOT LIKE' => 'does not contain'];
                                                    else
                                                        $additional = ['>=' => 'greater than or equal to','<=' => 'less than or equal to'];
                                                    $operators = array_merge($operators,$additional);
                                                    foreach($operators as $operator => $operatorLabel):
                                                ?>
                                                <option value="<?php echo $operator; ?>" <?php echo (isset($filters[$field['slug'] . '_operator']) && $filters[$field['slug'] . '_operator'] == $operator ? 'selected' : ''); ?>><?php echo $operatorLabel; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-9">
                                            <div class="input-group">
                                                <input name="<?php echo $field['slug']; ?>" id="<?php echo $field['slug']; ?>" type="<?php echo $type; ?>" class="form-control filter-input" data-label="<?php echo $field['title']; ?>" value="<?php echo (isset($filters[$field['slug']]) ? $filters[$field['slug']] :  ''); ?>" />
                                                <div class="input-group-append">
                                                    <button class="btn btn-primary btn-add-filter">Filter</button>
                                                </div>
                                            </div>
                                            <?php if($field['slug'] == 'tags'): ?>
                                                <small class="muted-text">Multiple tags can be entered separated by a comma.</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="filter-badges mb-2"></div>
            <div>
                <table class="table table-bordered table-sm ajax-grid meta-table" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <?php if($has_edit_permission): ?>
                                <th class="col-actions text-center">Actions</th>
                            <?php endif; ?>
                            <?php foreach ($aColumns as $field): ?>
                                <th><?php echo $field['title']; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>   
        </div>
	</div>
</div>
<div class="modal fade course-meta-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body"></div>
    </div>
  </div>
</div>