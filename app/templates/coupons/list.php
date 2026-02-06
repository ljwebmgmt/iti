<div class="container-fluid">
    <div class="card shadow mb-4">
        <a href="#collapseFilters" class="d-block card-header py-3 collapsed" data-toggle="collapse" role="button" aria-expanded="true" aria-controls="collapseFilters">
            <h6 class="m-0 font-weight-bold text-primary">
                Filter Coupons
            </h6>
        </a>
        <div class="collapse" id="collapseFilters">
            <div class="card-body">
                <form class="customer-filter-form">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="name">Customer: </label>
                            <?php echo CHtml::dropDownList('customer_id',(isset($filters['customer_id']) ? $filters['customer_id'] : ''),$aCustomers,array('class' => 'form-control chosen-select deselect','prompt' => '')); ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="frequency">Publisher: </label>
                            <?php echo CHtml::dropDownList('publisher',(isset($filters['publisher']) ? $filters['publisher'] : ''),$aPublishers,array('class' => 'form-control chosen-select deselect','prompt' => '')); ?>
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
            </h6>
        </div>
    	<div class="card-body"></div>
	</div>
</div>