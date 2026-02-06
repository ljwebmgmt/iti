<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <button class="btn btn-primary btn-sm float-right add-category">Add New Category</button>
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Recipients</th>
                            <th class="text-center">No. of Job Titles</th>
                            <?php if($has_edit_permission): ?>
                                <th class="text-center">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($aCategories as $i => $category):?>
                            <tr>
                                <td><?php echo $category['title']; ?></td>
                                <td><?php echo $category['emails']; ?></td>
                                <td class="text-center"><?php echo ($category['num_titles'] > 0 ? number_format($category['num_titles']) : ' - '); ?></td>
                                <?php if($has_edit_permission): ?>
                                    <td class="text-center">
                                        <a class="btn btn-primary btn-xs edit-category" data-obj='<?php echo json_encode($category); ?>' href="#"><i class="fa fa-edit"></i></a>
                                        <?php if($category['num_titles'] == 0): ?>
                                            <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $category['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>lpb/category/<?php echo $category['id']; ?>" data-message="Are you sure you want to remove this category?"><i class="fa fa-trash"></i></button>
                                        <?php endif; ?>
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
  <div class="modal fade" id="category_modal">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Learning Path Category</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <form class="form reload-form" action="<?php echo HTTP_MAIN_SERVER; ?>lpb/category">
            <div class="d-flex flex-column mb-3">
              <label class="d-flex align-items-center fs-6 fw-bold mb-2">
                <span class="required">Title</span>
              </label>
              <input type="text" class="form-control form-control-lg form-control-solid" name="title" id="title" value="" required />
              <div class="invalid-feedback">This field is required</div>
            </div>
            <div class="d-flex flex-column mb-3">
              <label class="d-flex align-items-center fs-6 fw-bold mb-2">
                <span>Recipient Emails</span>
              </label>
              <input type="text" class="form-control form-control-lg form-control-solid" name="emails" id="emails" value="" />
              <small>Enter comma separated emails</small>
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