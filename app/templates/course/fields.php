<?php $fieldTypes = ['date' => 'Date','number' => 'Numeric','text' => 'Single Line Text','longtext' => 'Multiple Line Formatted Text']; ?>
<div class="container-fluid">
  	<div class="card shadow mb-4 project-list">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <button class="btn btn-primary btn-sm btn-add-field float-right">Add New Field</button>
            </h6>
        </div>
    	<div class="card-body">
            <div class="filter-badges hide mb-2"></div>
            <div>
                <table class="table table-bordered nowrap table-sm" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width: 50%;">Title</th>
                            <th style="width: 30%;">Slug</th>
                            <th>Data Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fields as $field): ?>
                            <tr>
                                <td><?php echo $field['title']; ?></td>
                                <td><?php echo $field['slug']; ?></td>
                                <td><?php echo $fieldTypes[$field['field_type']]; ?></td>
                                <td class="text-center">
                                    <button class="btn btn-primary btn-xs edit-field" data-obj='<?php echo htmlspecialchars(json_encode($field), ENT_QUOTES, 'UTF-8'); ?>'><i class="fa fa-edit"></i></button>
                                    <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $field['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>course/config/<?php echo $field['id']; ?>" data-message="Are you sure you want to remove this field?"><i class="fa fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>   
        </div>
	</div>
</div>
<div class="modal fade" id="field_modal">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Field</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <form class="form reload-form dont-scroll" action="<?php echo HTTP_MAIN_SERVER; ?>course/config">
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2">
              <span class="required">Title</span>
            </label>
            <input type="text" class="form-control" name="title" id="title" value="" required />
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="d-flex flex-column mb-3">
            <label class="d-flex align-items-center fs-6 fw-bold mb-2"><span class="required">Field Type</span></label>
            <?php echo CHtml::dropDownList('field_type','',$fieldTypes,array('class' => 'form-control','prompt' => 'Select Option','required' => true)); ?>
            <div class="invalid-feedback">This field is required</div>
          </div>
          <div class="text-center">
            <input type="hidden" name="id" value="0">
            <button type="reset" data-dismiss="modal" class="btn btn-light btn-sm mr-3">Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm"><span class="indicator-label">Submit</span></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>