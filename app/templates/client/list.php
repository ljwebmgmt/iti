<div class="container-fluid">
    <div class="card shadow mb-4">
        <a href="#collapseFilters" class="d-block card-header py-3 collapsed" data-toggle="collapse" role="button" aria-expanded="true" aria-controls="collapseFilters">
            <h6 class="m-0 font-weight-bold text-primary">
                Filter Customers
            </h6>
        </a>
        <div class="collapse" id="collapseFilters">
            <div class="card-body">
                <form class="customer-filter-form">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="name">Name: </label>
                            <input type="text" name="name" id="name" class="form-control" value="<?php echo (isset($filters['name']) ? $filters['name'] :  ''); ?>" />
                        </div>
                        <div class="form-group col-md-6">
                            <label for="frequency">Frequency: </label>
                            <?php echo CHtml::dropDownList('frequency',(isset($filters['frequency']) ? $filters['frequency'] : ''),array('daily' => 'Daily','weekly' => 'Weekly','monthly' => 'Monthly'),array('class' => 'form-control','prompt' => 'Select Option')); ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="delivery_type">Delivery Type: </label>
                            <?php echo CHtml::dropDownList('delivery_type',(isset($filters['delivery_type']) ? $filters['delivery_type'] : ''),array('email' => 'Email','sftp' => 'SFTP','web_hook' => 'Web Hook','web_api' => 'Web API'),array('class' => 'form-control chosen-select','prompt' => 'Select Option')); ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="file_type">File Type: </label>
                            <?php echo CHtml::dropDownList('file_type',(isset($filters['file_type']) ? $filters['file_type'] : ''),array('csv' => 'CSV','text' => 'Text','json' => 'JSON','xml' => 'XML'),array('class' => 'form-control chosen-select','prompt' => 'Select Option')); ?>
                        </div>
                    </div>
                    <div class="text-right">
                        <input type="hidden" name="has_edit_permission" value="<?php echo $has_edit_permission; ?>" />
                        <button type="button" class="btn btn-light clear-filters">Clear Filters</button>
                        <button type="submit" class="btn btn-primary">Filter</button>                  
                    </div>
                </form>
            </div>
        </div>
    </div>
  	<div class="card shadow mb-4 customer-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <a href="<?php echo HTTP_MAIN_SERVER; ?>customer" class="btn btn-primary btn-sm float-right">Add New Customer</a>
            </h6>
        </div>
    	<div class="card-body"></div>
	</div>
</div>