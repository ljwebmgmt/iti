<div class="container-fluid">
  	<div class="card shadow mb-4">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <button class="btn btn-primary btn-sm float-right add-job-title">Add New Job Title</button>
            </h6>
        </div>
    	<div class="card-body">
          <div class="row mb-2">
                <div class="col-md-12">
                    <div class="form-group row">
                        <label class="col-1 col-form-label">Status:</label>
                        <div class="col-4">
                          <select class="form-control chosen-select job-title-status">
                            <?php foreach ($aStatus as $statusId => $statusTitle): ?>
                              <option value="<?php echo $statusId; ?>" <?php echo ($status == $statusId ? 'selected' : ''); ?>><?php echo ucfirst($statusTitle); ?></option>  
                            <?php endforeach; ?>
                          </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
      		    <table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Publishers</th>
                            <th class="text-center">Total Duration (Hours)</th>
                            <th class="text-center">No. of Courses</th>
                            <th class="text-center">Status</th>
                            <th>Added By</th>
                            <?php if($has_edit_permission): ?>
                                <th class="text-center">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($aTitles as $i => $aTitle):?>
                            <tr>
                                <td><?php echo $aTitle['title']; ?></td>
                                <td><?php echo implode(',',array_filter(explode(',', $aTitle['publishers']))); ?></td>
                                <td class="text-center"><?php echo ($aTitle['duration'] > 0 ? number_format(($aTitle['duration'] / 60),2) : ''); ?></td>
                                <td class="text-center"><?php echo ($aTitle['num_courses'] > 0 ? number_format($aTitle['num_courses']) : ' - '); ?></td>
                                <td class="text-center"><?php echo ucfirst($aTitle['status']); ?></td>
                                <td><?php echo ($aTitle['status'] == 'default' ? 'System Administrator' : $aTitle['customer']); ?></td>
                                <?php if($has_edit_permission): ?>
                                    <td class="text-center">
                                        <a class="btn btn-primary btn-xs" href="<?php echo HTTP_MAIN_SERVER . 'lpb/job_title/' . $aTitle['id']; ?>"><i class="fa fa-edit"></i></a>
                                         <?php if($aTitle['status'] == 'pending'): ?>
                                            <button class="btn btn-success btn-xs update-title-status" data-id="<?php echo $aTitle['id']; ?>" title="Approve Job Title" data-status="approved"><i class="fa fa-check-circle"></i></button>
                                            <button class="btn btn-warning btn-xs update-title-status" data-id="<?php echo $aTitle['id']; ?>" title="Reject Job Title" data-status="rejected"><i class="fa fa-times-circle"></i></button>
                                        <?php endif; ?>
                                        <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $aTitle['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>lpb/job_title/<?php echo $aTitle['id']; ?>" data-message="Are you sure you want to remove this job title?"><i class="fa fa-trash"></i></button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
              </table>
            </div>
	     </div>
	</div>
</div>
<?php if($has_edit_permission): ?>
  <div class="modal fade" id="job_title_modal">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Job Title</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <form class="form reload-form" action="<?php echo HTTP_MAIN_SERVER; ?>lpb/job_title">
            <div class="d-flex flex-column mb-3">
              <label class="d-flex align-items-center fs-6 fw-bold mb-2">
                <span class="required">Title</span>
              </label>
              <input type="text" class="form-control form-control-lg form-control-solid" name="title" id="title" value="" required />
              <div class="invalid-feedback">This field is required</div>
            </div>
            <div class="text-center">
              <input type="hidden" name="id" value="0">
              <button type="reset" data-dismiss="modal" class="btn btn-light btn-sm me-3">Cancel</button>
              <button type="submit" class="btn btn-primary btn-sm"><span class="indicator-label">Submit</span></button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>