<?php 
    $dropdownFields = ['customer_id' => 'aCustomers','industry' => 'aIndustries','job_titles' => 'aTitles']; 
    $aFilters = ['customer_id' => 'Customer','industry' => 'Industry','job_titles' => 'Job Titles'];
?>
<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                Learning Path Builder - Submissions
                <button class="btn btn-info float-right export-submissions">Export Submissions</button>
            </h6>
        </div>
    	<div class="card-body">
            <form class="meta-filter-form filter-form" action="<?php echo HTTP_MAIN_SERVER; ?>lpb/submission/export" method="POST">
                <?php if($customer_id == 0): ?>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="form-group row">
                                <label class="col-1 col-form-label"><i class="fa fa-filter"></i> Filters: </label>
                                <div class="col-3">
                                    <select class="chosen-select form-control filter-select deselect" data-placeholder="Select Filter....">
                                        <option value=""></option>
                                        <?php foreach ($aFilters as $field => $fieldTitle): 
                                            if(!isset(${$dropdownFields[$field]}))
                                                continue;
                                        ?>
                                            <option value="<?php echo $field; ?>"><?php echo $fieldTitle; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php foreach ($dropdownFields as $field => $varName): 
                                    if(!isset(${$varName}))
                                        continue;
                                ?>
                                    <div class="col-8 filter-wrapper hide" data-slug="<?php echo $field; ?>">
                                        <div class="input-group">
                                            <?php $opts = ['class' => 'form-control chosen-select filter-input','prompt' => '','data-placeholder' => 'Select Option','data-label' => $aFilters[$field]];
                                            if($field != 'customer_id')
                                                $opts['multiple'] = true;
                                            ?>
                                            <?php echo CHtml::dropDownList($field . ($field != 'customer_id' ? '[]' : ''),'',${$varName},$opts); ?>
                                            <div class="input-group-append">
                                                <button class="btn btn-primary btn-add-filter">Filter</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="filter-badges mb-2"></div>
                <?php else: ?>
                    <input type="hidden" name="list_customer_id" value="<?php echo $customer_id; ?>">
                <?php endif; ?>
            </form>
            <div>
                <table class="table table-bordered table-sm <?php echo ($customer_id == 0 ? 'ajax-grid' : ''); ?>" <?php echo ($customer_id == 0 ? 'id="dataTable"' : ''); ?> width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <?php if($has_edit_permission || $customer_id > 0): ?>
                                <th class="col-actions text-center">Actions</th>
                            <?php endif; ?>
                            <?php if($customer_id == 0): ?>
                                <th>Customer Name</th>
                                <th>Company</th>
                                <th>Industry</th>
                            <?php endif; ?>
                            <th <?php echo ($customer_id > 0 ? 'style="width:20%;"' : ''); ?>>Job Title(s)</th>
                            <?php if($customer_id == 0): ?>
                                <th>Assigned To</th>
                                <th class="text-center">Status</th>
                            <?php endif; ?>
                            <th class="text-center">No. of Courses</th>
                            <th class="text-center">Duration (in mins.)</th>
                            <th class="text-center">Submitted On</th>
                            <th class="text-center">Learning Path Report</th>
                            <th class="text-center">Consolidated LPB Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($customer_id > 0):
                            foreach($submissions as $i => $submission): 
                                if($submission['title_names'] != '')
                                    $names = array_values(unserialize($submission['title_names']));
                                else
                                    $names = array_filter(explode(',', $submission['job_titles']));
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <a class="btn btn-primary btn-xs" href="<?php echo HTTP_MAIN_SERVER . 'lpb/submission/courses/' . $submission['submission_id'] . '?iframe=1&customer_id=' . $customer_id; ?>"><i class="fa fa-edit" title="Courses"></i></a>&nbsp;
                                        <a class="btn btn-danger btn-xs btn-delete" data-message="Are you sure you want to delete this submission?" href="#" data-href="<?php echo HTTP_MAIN_SERVER . 'lpb/submission/' . $submission['submission_id']; ?>"><i class="fa fa-trash"></i></a>
                                    </td>
                                    <td><?php echo implode('<br/>',$names); ?></td>
                                    <td class="text-center"><?php echo $submission['num_courses']; ?></td>
                                    <td class="text-center"><?php echo number_format($submission['duration']); ?></td>
                                    <td class="text-center"><?php echo date('m/d/Y h:i A',strtotime($submission['submitted_on'])); ?></td>
                                    <td class="text-center"><?php echo ($submission['consolidated_report'] != '' ? '<a class="text-info" href="' . HTTP_FILES . '/lpb/' . $submission['consolidated_report'] . '" download="' . $submission['consolidated_report'] . '" target="_blank">Download</a>' : ''); ?></td>
                                    <?php if($i == 0): ?>
                                        <td rowspan="<?php echo count($submissions); ?>" class="text-center align-middle"><?php echo ($submission['recommended_path_report'] != '' ? '<a class="text-info" href="' . HTTP_FILES . '/lpb/' . $submission['recommended_path_report'] . '" download="' . $submission['recommended_path_report'] . '" target="_blank">Download</a>' : ''); ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>   
        </div>
	</div>
</div>