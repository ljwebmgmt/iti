<div class="container-fluid">
  	<div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <div class="float-right font-weight-light">Need help using this page? Click here to read our <a href="https://www.iti.com/help/bulk-import-learners" class="text-link" target="_blank">Help Center Article</a>.</div>
            </h6>
        </div>
        <div id="collapseFilters">
            <div class="card-body">
                <form class="reload-form">
                    <fieldset>
                        <legend class="mb-4">Upload Learners</legend>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label>Upload: </label>
                                <div class="custom-file custom-inventory-file drag-file">
                                  <input type="file" name="file" class="custom-file-input learner-file" id="ticket_attachments" accept=".csv" data-href="customer/learners/upload/<?php echo $customerId; ?>">
                                  <label class="custom-file-label" for="ticket_attachments">Drag/drop file here <br/>or<br/> Click to browse</label>
                                  <div class="invalid-feedback">Only CSV file can be uploaded</div>
                                </div>
                                <a href="<?php echo HTTP_FILES; ?>/learners_sublicense_sample.csv" class="btn btn-link pl-1 lead" download="learners_sublicense_sample.csv">Download Sample File</a>
                                <div class="alert alert-success upload-information active hide"></div>
                                <div class="alert alert-warning upload-information inactive hide"></div>
                            </div>
                        </div>
                    </fieldset>
                    <div class="text-right">
                        <button type="button" class="btn btn-light px-4 mr-2" onclick="window.location.reload();">Reset</button>
                        <button type="submit" class="btn btn-primary px-4" disabled>Submit</button>                    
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