<div class="container-fluid">
    <div class="card shadow mb-4">
        <a href="#collapseGenerator" class="d-block card-header py-3" data-toggle="collapse" role="button" aria-expanded="true" aria-controls="#collapseGenerator">
            <h6 class="m-0 font-weight-bold text-primary">
                Setup XML Generator
            </h6>
        </a>
        <div id="collapseGenerator">
            <div class="card-body">
                <form class="action-form no-alert dont-scroll insert-response" action="<?php echo HTTP_MAIN_SERVER; ?>simulator/xml_generator/setup">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="course_name">Course Name: </label>
                            <input type="text" name="course_name" id="course_name" class="form-control" value="" required />
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="frequency">Cranes: </label>
                            <?php echo CHtml::dropDownList('cranes[]','',$aCranes,array('class' => 'form-control chosen-select deselect','prompt' => '','multiple' => true,'required' => true)); ?>
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                        <div class="form-group col-md-12">
                            <label for="course_types">Course Types: </label>
                            <div class="input-group">
                            <div class="input-group-prepend">
                                    <button class="btn btn-warning btn-clear-all-columns" type="button" title="Clear All"><i class="fa fa-times"></i></button>
                                    <button class="btn btn-info btn-select-all-columns" type="button" title="Select All"><i class="fa fa-check-square"></i></button>
                                </div>
                                <?php echo CHtml::dropDownList('course_types[]','',$aCourseTypes,array('class' => 'form-control chosen-select deselect columns-select','prompt' => '','multiple' => true,'required' => true)); ?>
                            </div>
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                        <div class="form-group col-md-12">
                            <label for="chapters">Chapters: </label>
                            <input type="text" name="chapters" id="chapters" class="form-control" required>
                            <div class="invalid-feedback">This field is required</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <input type="hidden" name="has_edit_permission" value="<?php echo $has_edit_permission; ?>" />
                        <button type="button" class="btn btn-light clear-filters">Reset</button>
                        <button type="submit" class="btn btn-primary">Setup</button>                  
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary">XML Generator</h6>
        </div>
        <div class="card-body">
            <div class="response-wrapper hide"></div>
        </div>
    </div>
</div>