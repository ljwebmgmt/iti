<div class="container-fluid">
    <div class="card shadow mb-4">
        <a href="#collapseFilters" class="d-block card-header py-3 collapsed" data-toggle="collapse" role="button" aria-expanded="true" aria-controls="collapseFilters">
            <h6 class="m-0 font-weight-bold text-primary">
                Filter Orders
            </h6>
        </a>
        <div class="collapse" id="collapseFilters">
            <div class="card-body">
                <form class="filter-form" action="<?php echo HTTP_MAIN_SERVER; ?>participant/orders/export" method="POST">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="date">Date Range: </label>
                            <input type="text" id="date" class="form-control date-range-picker" start="<?php echo $start; ?>" end="<?php echo $end; ?>" autocomplete="off" value="<?php echo date('m/d/Y',strtotime($start)) . ' - ' . date('m/d/Y',strtotime($end)); ?>" />
                            <input type="hidden" name="start_date" value="<?php echo $start; ?>" />
                            <input type="hidden" name="end_date" value="<?php echo $end; ?>" />
                        </div>
                        <div class="form-group col-md-6">
                            <label for="frequency">Payment Status: </label>
                            <?php echo CHtml::dropDownList('paid_status','',$aStatus,array('class' => 'form-control chosen-select deselect','prompt' => '')); ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="delivery_type">Customer: </label>
                            <?php echo CHtml::dropDownList('customer_name','',$aCustomers,array('class' => 'form-control chosen-select deselect','prompt' => '')); ?>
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
            <div class="float-right">Orders within: <span class="daterange-text font-weight-bold text-primary"></span></div>
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
            </h6>
        </div>
    	<div class="card-body">
            <button class="btn btn-info float-right export-orders hide">Export Orders</button>
            <table class="table table-bordered table-sm ajax-grid" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>Order No.</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Payment Status</th>
                        <th>Order Total ($)</th>
                        <th>No. of Products</th>
                        <th>No. of Seats</th>
                        <th>Seats Utilized</th>
                        <th>Created On</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>   
        </div>
	</div>
</div>
<div id="details-modal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order # <span class="order-number"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <iframe id="details-iframe" style="width: 100%;" height="650" frameborder="0" allowfullscreen=""></iframe>
            </div>
        </div>
    </div>
</div>