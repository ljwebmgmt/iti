<div class="container-fluid">
  	<div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $header_title; ?>
                <div class="float-right font-weight-light">Need more information about using this page or the available roles? Click here to read our <a href="https://www.iti.com/help/assign-dual-role" class="text-link" target="_blank">Help Center Article</a>.</div>
            </h6>
        </div>
        <div id="collapseFilters">
            <div class="card-body">
                <form class="reload-form">
                    <fieldset>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="frequency">Learners: </label>
                                <?php echo CHtml::dropDownList('learners[]','',$aLearners,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Select Learners','multiple' => true,'required' => true)); ?>
                                <div class="invalid-feedback">This field is required.</div>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="frequency">Roles: </label>
                                <?php echo CHtml::dropDownList('role','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Select Role','required' => true)); ?>
                                <div class="invalid-feedback">This field is required.</div>
                            </div>
                        </div>
                    </fieldset>
                    <div class="text-right">
                        <button type="button" class="btn btn-light px-4 mr-2" onclick="window.location.reload();">Reset</button>
                        <button type="submit" class="btn btn-primary px-4 next-step">Submit</button>                    
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>