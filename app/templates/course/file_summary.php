<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
        </div>
    	<div class="card-body">
            <div class="row mb-2">
                <div class="col-md-12">
                    <form class="meta-filter-form filter-form">
                        <div class="form-group row">
                            <label class="col-1 col-form-label"><i class="fa fa-filter"></i> Filters: </label>
                            <div class="col-3">
                                <?php 
                                    $filterFields = ['publisher' => 'Publisher','filename' => 'File Name','uploaded_at' => 'Uploaded At','mapped_rows' => 'Map Status']; 
                                    $dropdownFields = ['publisher' => 'aPublisher','mapped_rows' => 'aMapped'];
                                    $dateFields = ['uploaded_at'];
                                ?>
                                <select class="chosen-select form-control filter-select deselect" data-placeholder="Select Filter....">
                                    <option value=""></option>
                                    <?php foreach ($filterFields as $field => $label): ?>
                                        <option value="<?php echo $field; ?>"><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" class="selected-columns" value="<?php echo implode(',', $columns); ?>" />
                            </div>
                            <?php foreach ($filterFields as $field => $label): ?>
                                <div class="col-8 filter-wrapper hide" data-slug="<?php echo $field; ?>">
                                    <?php if(isset($dropdownFields[$field])): ?>
                                        <div class="input-group">
                                            <?php echo CHtml::dropDownList($field,(isset($filters[$field]) ? $filters[$field] : ''),${$dropdownFields[$field]},array('class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $label)); ?>
                                            <div class="input-group-append">
                                                <button class="btn btn-primary btn-add-filter">Filter</button>
                                            </div>
                                        </div>
                                    <?php else: 
                                        $type = in_array($field, $dateFields) ? 'date' : 'text';
                                    ?>
                                        <div class="row">
                                            <div class="col-3">
                                                <select name="<?php echo $field . '_operator'; ?>" class="form-control operator-select">
                                                    <?php 
                                                        $operators = ['=' => 'is equal to','!=' => 'is not equal to']; 
                                                        if($type == 'text')
                                                            $additional = ['LIKE' => 'contains','NOT LIKE' => 'does not contain'];
                                                        else
                                                            $additional = ['>=' => 'greater than or equal to','<=' => 'less than or equal to'];
                                                        $operators = array_merge($operators,$additional);
                                                        foreach($operators as $operator => $operatorLabel):
                                                    ?>
                                                    <option value="<?php echo $operator; ?>" <?php echo (isset($filters[$field . '_operator']) && $filters[$field . '_operator'] == $operator ? 'selected' : ''); ?>><?php echo $operatorLabel; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-9">
                                                <div class="input-group">
                                                    <input name="<?php echo $field; ?>" id="<?php echo $field; ?>" type="<?php echo $type; ?>" class="form-control filter-input" data-label="<?php echo $label; ?>" value="<?php echo (isset($filters[$field]) ? $filters[$field] :  ''); ?>" />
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
                    </form>
                </div>
            </div>
            <div class="filter-badges hide mb-2"></div>
            <div>
                <table class="table table-bordered table-sm ajax-grid file-table" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Uploaded At</th>
                            <th>Total Rows</th>
                            <th>Uploaded Rows</th>
                            <th>Failed Rows</th>
                            <th>Mapped Rows</th>
                            <th>Un-Mapped Rows</th>
                            <?php if($has_edit_permission): ?>
                                <th class="col-actions text-center">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>   
        </div>
	</div>
</div>