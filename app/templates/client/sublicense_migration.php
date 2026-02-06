<div class="container-fluid">
  	<div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
            </h6>
        </div>
        <div id="collapseFilters">
            <div class="card-body">
                <form class="reload-form action-form" action="<?php echo HTTP_MAIN_SERVER; ?>customer/assignment/<?php echo $customerId; ?>">
                    <fieldset>
                        <legend class="mb-4">Select Learners</legend>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="frequency">Select: </label>
                                <?php echo CHtml::dropDownList('learners[]','',$aLearners,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Select Learners','multiple' => true,'required' => true)); ?>
                                <div class="invalid-feedback">This field is required</div>
                            </div>
                        </div>
                    </fieldset>
                    <hr/>
                    <fieldset class="course-selection-wrapper">
                        <legend class="mb-4">Select Course/Learning Path/Sub-Licenses</legend>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <div class="file-input-wrapper">
                                    <label>Upload Course/Learning Path/Sub-License: </label>
                                    <div class="custom-file custom-inventory-file drag-file">
                                      <input type="file" name="course_file" class="custom-file-input" accept=".csv" data-href="customer/assignment/upload/courses" />
                                      <label class="custom-file-label">Drag/drop file here <br/>or<br/> Click to browse</label>
                                      <div class="invalid-feedback">Only CSV file can be uploaded</div>
                                    </div>
                                    <a href="<?php echo HTTP_FILES; ?>/courses_sample.csv" class="btn btn-link pl-1 lead" download="courses_sample.csv">Download Sample File</a>
                                </div>
                            </div>
                            <div class="col-md-12 text-center"><h5 class="font-weight-bold"> -- AND / OR -- </h5></div>
                            <div class="form-group col-md-12">
                                <label for="frequency">Course: </label>
                                <select class="form-control chosen-select deselect resource-dropdowns" name="courseIds[]" data-placeholder="Select Courses" multiple="" data-resource="courses">
                                    <option value=""></option>
                                    <?php foreach($aCourses as $resourceId => $resourceTitle): ?>
                                        <option value="<?php echo $resourceId; ?>" data-title="<?php echo strtolower($resourceTitle); ?>"><?php echo $resourceTitle; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <input type="hidden" class="form-check-input" name="replace_course_access" value="1" id="replace_course_access">
                            <div class="col-md-12 text-center"><h5 class="font-weight-bold"> -- AND/OR -- </h5></div>
                            <div class="form-group col-md-12">
                                <label for="frequency">Learning Path: </label>
                                <select class="form-control chosen-select deselect resource-dropdowns" name="learningPathIds[]" data-placeholder="Select Learning Paths" multiple="" data-resource="paths">
                                    <option value=""></option>
                                    <?php foreach($aPaths as $resourceId => $resourceTitle): ?>
                                        <option value="<?php echo $resourceId; ?>" data-title="<?php echo strtolower($resourceTitle); ?>"><?php echo $resourceTitle; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <input type="hidden" class="form-check-input" name="replace_path_access" value="1" id="replace_path_access">
                            <div class="col-md-12 text-center"><h5 class="font-weight-bold"> -- AND/OR -- </h5></div>
                            <div class="form-group col-md-12">
                                <label for="frequency">Sub-Licenses: </label>
                                <select class="form-control chosen-select deselect" name="licenseIds[]" data-placeholder="Select Sub-Licenses" multiple="">
                                    <option value=""></option>
                                    <?php foreach($aLicenses as $resourceId => $resourceTitle): ?>
                                        <option value="<?php echo $resourceId; ?>" data-title="<?php echo strtolower($resourceTitle); ?>"><?php echo $resourceTitle; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <input type="hidden" class="form-check-input" name="replace_license_access" value="1" id="replace_license_access">
                        </div>
                    </fieldset>
                    <div class="text-right">
                        <button type="button" class="btn btn-light px-4 mr-2" onclick="window.location.reload();">Reset</button>
                        <button type="submit" class="btn btn-primary px-4">Submit</button>                    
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