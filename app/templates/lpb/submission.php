<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
        </div>
        <div class="card-body">
            <form class="redirect-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>lpb/submission/all" method="POST">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Name: </label>
                        <input type="text" class="form-control" value="<?php echo $submission['full_name']; ?>" readonly />
                    </div>
                    <div class="form-group col-md-6">
                        <label>Company Name: </label>
                        <input type="text" class="form-control" value="<?php echo $submission['company_name']; ?>" readonly />
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Email: </label>
                        <input type="text" class="form-control" value="<?php echo $submission['email']; ?>" readonly />
                    </div>
                    <div class="form-group col-md-6">
                        <label>Phone Number: </label>
                        <input type="text" class="form-control" value="<?php echo $submission['phone_number']; ?>" readonly />
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Industry: </label>
                        <textarea class="form-control" readonly><?php echo str_replace(',', '&#013;', $submission['industry']); ?></textarea>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Phone Number: </label>
                        <textarea class="form-control" readonly><?php echo str_replace(',', '&#013;', $submission['training']); ?></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-12">
                        <label>Job Titles: </label>
                        <?php echo CHtml::dropDownList('job_title[]',explode(',', $submission['job_titles']),$aTitles,['class' => 'form-control chosen-select','prompt' => '','multiple' => true]); ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Assign Submission To: </label>
                        <?php echo CHtml::dropDownList('assigned_to',$submission['assigned_to'],$users,['class' => 'form-control chosen-select','prompt' => '']); ?>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
            </form>
        </div>
    </div>
</div>