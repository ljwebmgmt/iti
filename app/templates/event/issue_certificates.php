<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
            </h6>
        </div>
        <div id="collapseFilters">
            <div class="card-body">
                <form class="reload-form action-form events-form" action="<?php echo HTTP_MAIN_SERVER; ?>event/issue_certificates">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="event">Select Sub-License: </label>
                            <?php echo CHtml::dropDownList('sub_license','',$aLicenses,array('class' => 'form-control chosen-select deselect','prompt' => '','required' => true)); ?>
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="event">Select Event: </label>
                            <?php echo CHtml::dropDownList('event','',$aEvents,array('class' => 'form-control chosen-select deselect','prompt' => '','required' => true)); ?>
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                      </div>
                      <div class="form-row">
                        <div class="form-group col-md-12">
                            <label>Upload Learners: </label>
                            <div class="custom-file custom-inventory-file drag-file">
                              <input type="file" name="file" class="custom-file-input learner-file" accept=".csv" data-href="event/issue_certificates/upload?issue-certificates=1">
                              <label class="custom-file-label" for="ticket_attachments">Drag/drop file here <br/>or<br/> Click to browse</label>
                              <div class="invalid-feedback">Only CSV file can be uploaded</div>
                            </div>
                            <a href="<?php echo HTTP_FILES; ?>/event_learners_issue_certificates_sample.csv" class="btn btn-link pl-1 lead" download="learners_sample.csv">Download Sample File</a>
                            <div class="alert alert-success upload-information active hide not-removable"></div>
                            <div class="alert alert-warning upload-information inactive hide not-removable"></div>
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="button" class="btn btn-light px-4 mr-2" onclick="window.location.reload();">Reset</button>
                        <button type="submit" class="btn btn-primary px-4" disabled>Process Uploaded Learners</button>                    
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade assignment-preview-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Learners Preview</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body"></div>
      <div class="modal-footer">
        <div class="text-center">
            <button type="button" class="btn btn-secondary reset-assignment">Cancel</button>
            <button type="button" class="btn btn-primary" data-dismiss="modal">Confirm</button>
        </div>
      </div>
    </div>
  </div>
</div>