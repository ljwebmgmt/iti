<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary"><?php echo ($id > 0 ? 'Edit' : 'Add'); ?> Customer</h6>
        </div>
        <div class="card-body">
            <form class="redirect-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>customer/list" method="POST">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name">Name: </label>
                        <input type="text" class="form-control" name="name" id="name" value="<?php echo (isset($customer['name']) ? $customer['name'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="panorama_name">Panorama (Thought Industries) Name: </label>
                        <input type="text" class="form-control" name="panorama_name" id="panorama_name" value="<?php echo (isset($customer['panorama_name']) ? $customer['panorama_name'] : ''); ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                        
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">Email: </label>
                        <input type="email" class="form-control" name="email" id="email" value="<?php echo (isset($customer['email']) ? $customer['email'] : ''); ?>" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="api_key">API Key: </label>
                        <input type="text" class="form-control" name="api_key" id="api_key" value="<?php echo (isset($customer['api_key']) ? $customer['api_key'] : ''); ?>" />
                    </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                        <label for="publisher">Country: </label>
                        <?php echo CHtml::dropDownList('country',(isset($customer['country']) ? $customer['country'] : $defaultCountry),$aCountries,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','required' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="publisher">Publishers: </label>
                        <?php echo CHtml::dropDownList('publisher[]',(isset($customer['publishers']) ? explode(',', $customer['publishers']) : []),$aPublisher,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','multiple' => true)); ?>
                    </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                        <label for="publisher">FCC Webhook: </label>
                        <input type="text" class="form-control" name="fcc_webhook" id="fcc_webhook" value="<?php echo (isset($customer['fcc_webhook']) ? $customer['fcc_webhook'] : ''); ?>" />
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
                <input type="hidden" name="id" class="customer-id" value="<?php echo $id; ?>">
            </form>
        </div>
    </div>
    <?php if($id > 0): ?>
        <div class="card shadow mb-4 coupon-box">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    Coupons
                    <button type="button" class="btn btn-info float-right btn-add-coupon">Add New Coupon</button>
                </h6>
            </div>
            <div class="card-body"><div class="coupons-wrapper"></div></div>
        </div>
    <?php endif; ?>
</div>
<?php if($id > 0): ?>
<div class="modal fade" id="coupon_modal">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Coupon</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <form class="form dont-scroll not-crud coupon-form" action="<?php echo HTTP_MAIN_SERVER; ?>coupon/<?php echo $id; ?>">
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2"><span class="required">Publisher</span></label>
            <?php echo CHtml::dropDownList('publisher','',$aPublisher,array('class' => 'form-control','prompt' => 'Select Option','required' => true)); ?>
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2">
              <span class="required">Code</span>
            </label>
            <input type="text" class="form-control" name="code" id="code" value="" required />
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2">
              <span class="required">% Amount</span>
            </label>
            <input type="number" step="0.01" min="5" max="99" class="form-control" name="amount" id="amount" value="" required />
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2">
              <span class="required">Starts On</span>
            </label>
            <input type="date" class="form-control" name="starts_on" id="starts_on" value="" required />
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2">
              <span class="required">Expires On</span>
            </label>
            <input type="date" class="form-control" name="expires_on" id="expires_on" value="" required />
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="text-center">
            <button type="reset" data-dismiss="modal" class="btn btn-light btn-sm mr-3">Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm"><span class="indicator-label">Submit</span></button>
            <input type="hidden" name="id" value="0">
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>