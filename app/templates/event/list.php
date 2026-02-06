<?php 
    $dropdownFields = ['courses' => 'aCourses','locations' => 'aLocations']; 
    $aFilters = ['start_date' => 'Start Date','end_date' => 'End Date','courses' => 'Courses','locations' => 'Locations'];
?>
<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Events</h6>
        </div>
    	<div class="card-body">
            <form class="meta-filter-form filter-form" method="POST">
                <div class="row mb-2">
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-1 col-form-label"><i class="fa fa-filter"></i> Filters: </label>
                            <div class="col-3">
                                <select class="chosen-select form-control filter-select deselect" data-placeholder="Select Filter....">
                                    <option value=""></option>
                                    <?php foreach ($aFilters as $field => $fieldTitle): ?>
                                        <option value="<?php echo $field; ?>"><?php echo $fieldTitle; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-8">
                                <?php foreach ($aFilters as $field => $fieldTitle): ?>
                                    <div class="filter-wrapper hide" data-slug="<?php echo $field; ?>">
                                        <?php if(isset($dropdownFields[$field])) : 
                                            $varName = $dropdownFields[$field];
                                            if(!isset(${$varName})) {
                                                echo '</div>';
                                                continue;
                                            }
                                        ?>
                                            <div class="input-group">
                                                <?php echo CHtml::dropDownList($field . ($field != 'customer_id' ? '[]' : ''),'',${$varName},['class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $aFilters[$field],'multiple' => true]); ?>
                                                <div class="input-group-append">
                                                    <button class="btn btn-primary btn-add-filter">Filter</button>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="row">
                                                <div class="col-3">
                                                    <select name="<?php echo $field . '_operator'; ?>" class="form-control operator-select">
                                                        <?php  foreach(['>=' => 'greater than or equal to','<=' => 'less than or equal to'] as $operator => $operatorLabel): ?>
                                                        <option value="<?php echo $operator; ?>" <?php echo (isset($filters[$field . '_operator']) && $filters[$field . '_operator'] == $operator ? 'selected' : ''); ?>><?php echo $operatorLabel; ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-9">
                                                    <div class="input-group">
                                                        <input name="<?php echo $field; ?>" id="<?php echo $field; ?>" type="date" class="form-control filter-input" value="<?php echo (isset($filters[$field]) ? $filters[$field] :  ''); ?>" />
                                                        <div class="input-group-append">
                                                            <button class="btn btn-primary btn-add-filter">Filter</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="filter-badges mb-2"></div>
            </form>
            <div>
                <table class="table table-bordered table-sm ajax-grid dataTable" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Course</th>
                            <th>Location</th>
                            <th>Instructor</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                        </tr>
                    </thead>
                </table>
            </div>   
        </div>
	</div>
</div>