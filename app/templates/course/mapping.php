<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Courses Mapping</h6>
        </div>
    	<div class="card-body">
            <form class="meta-filter-form filter-form not-crud">
                <div class="row mb-2">
                    <div class="col-md-<?php echo ($file == 0 ? 12 : 6); ?>">
                        <div class="form-group row">
                            <label class="col-<?php echo ($file == 0 ? 1 : 2); ?> col-form-label"><i class="fa fa-filter"></i> File: </label>
                            <div class="col-<?php echo ($file == 0 ? 11 : 10); ?>">
                                <select name="file" class="form-control chosen-select">
                                    <option></option>
                                    <?php foreach ($aFiles as $aFile): ?>
                                        <option value="<?php echo $aFile['id']; ?>" data-columns="<?php echo $aFile['mapped_columns']; ?>" <?php echo ($file == $aFile['id'] ? 'selected' : ''); ?>><?php echo $aFile['publisher'] . ' - ' . $aFile['filename'] . ' - ' . date('m/d/Y h:i A',strtotime($aFile['uploaded_at'])); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php if($file > 0): ?>
                            <div class="form-group row">
                                <label class="col-<?php echo ($file == 0 ? 1 : 2); ?> col-form-label"><i class="fa fa-table"></i> Columns: </label>
                                <div class="col-<?php echo ($file == 0 ? 11 : 10); ?>">
                                    <div class="input-group">
                                        <?php echo CHtml::dropDownList('columns[]',$columns,$aMetaFields,['class' => 'chosen-select form-control columns-select','prompt' => '','data-placeholder' => 'Select Columns...','multiple' => true]); ?>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-primary btn-select-columns">Show</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if($file > 0): ?>
                        <div class="col-md-6 bg-light">
                            <div class="form-group row">
                                <label class="col-2 col-form-label"><i class="fa fa-filter"></i> TI Course: </label>
                                <div class="col-10">
                                    <select class="chosen-select form-control filter-select deselect" data-placeholder="Select Filter....">
                                        <option value=""></option>
                                        <?php foreach ($courseFields as $field => $label): ?>
                                            <option value="<?php echo $field; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php foreach ($courseFields as $field => $label): ?>
                                        <div class="mt-3 filter-wrapper hide" data-slug="<?php echo $field; ?>">
                                            <div class="input-group">
                                                <?php echo CHtml::dropDownList($field,'',${$field},array('class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $label)); ?>
                                                <div class="input-group-append">
                                                    <button class="btn btn-primary btn-add-filter">Filter</button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="filter-badges mb-2"></div>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
            <?php if($file > 0): ?>
                <div>
                    <form class="mapping-form table-reload">
                        <button type="submit" class="btn btn-primary float-right">Save Mapping</button>
                        <div class="clearfix mb-3"></div>
                        <table class="table table-bordered table-sm nowrap ajax-grid mapping-table" id="dataTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $col): ?>
                                        <th><?php echo $aMetaFields[$col]; ?></th>
                                    <?php endforeach; ?>
                                    <th class="ti-course-col bg-secondary">TI Course</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </form>
                </div>   
            <?php endif; ?>
        </div>
	</div>
</div>