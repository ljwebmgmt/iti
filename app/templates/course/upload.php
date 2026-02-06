<div class="container-fluid">
  	<div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
            </h6>
        </div>
        <div id="collapseFilters">
            <div class="card-body">
                <form class="not-crud reload-form flash-alert course-upload-form">
                    <div class="form-row">
                        <div class="form-group col-md-12">
                            <label for="frequency">Publisher: </label>
                            <?php echo CHtml::dropDownList('publisher','',$aPublishers,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Select Option','required' => true)); ?>
                            <input type="text" class="form-control hide mt-2" name="other_publisher" placeholder="Other Publisher Name..." />
                        </div>
                        <div class="form-group col-md-12">
                            <label>File: </label>
                            <div class="custom-file custom-inventory-file">
                              <input type="file" name="file" class="custom-file-input" id="customFile" accept=".csv" disabled>
                              <label class="custom-file-label" for="customFile">Choose file</label>
                              <div class="invalid-feedback">Only CSV files can be uploaded</div>
                            </div>
                        </div>
                        <div class="form-group col-md-12 preview-wrapper hide">
                            <div class="wrapper mb-3 hide">
                                <label>Primary Column to Map Course: </label>
                                <?php echo CHtml::dropDownList('course_column','',$fields['ti'],array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','required' => true)); ?>
                                <div class="invalid-feedback">This field is required</div>
                            </div>
                            <div class="table-responsive"></div>
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="button" class="btn btn-light" onclick="window.location.reload();">Reset</button>
                        <button type="submit" class="btn btn-primary" disabled>Upload File</button>                    
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="mapping_modal">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Map Column</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <form class="form reload-form dont-scroll" action="<?php echo HTTP_MAIN_SERVER; ?>course/config">
            <div class="form-group row">
                <label for="inputEmail3" class="col-sm-2 col-form-label">Column: </label>
                <div class="col-sm-10">
                    <input type="text" class="form-control-plaintext file-column" value="" />
                </div>
            </div>
            <div class="form-group row">
                <label for="inputEmail3" class="col-sm-2 col-form-label">Field: </label>
                <div class="col-sm-10">
                    <?php echo CHtml::dropDownList('meta_field','',$fields['meta'],array('class' => 'form-control','prompt' => '','data-placeholder' => 'Select Option')); ?>
                </div>
            </div>
            <div class="text-center mt-3">
              <button type="reset" data-dismiss="modal" class="btn btn-light btn-sm mr-3">Cancel</button>
              <button type="button" class="btn btn-primary btn-sm btn-map-field">Submit</button>
            </div>
          </form>
        </div>
      </div>
    </div>
</div>