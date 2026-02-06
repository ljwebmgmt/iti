<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                Add New Configuration
                <div class="float-right font-weight-light">Need help using this page? Click here to read our <a href="https://www.iti.com/help/api-report-configs" class="text-link" target="_blank">Help Center Article</a>.</div>
            </h6>
        </div>
        <div class="card-body">
            <form class="redirect-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>customer/config/<?php echo $id; ?>">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="frequency">Report Type: </label>
                        <?php echo CHtml::dropDownList('report','',$aReports,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Select Option','required' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="frequency">Title: </label>
                        <input type="text" name="title" class="form-control" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="delivery_type">Delivery Type: </label>
                        <?php echo CHtml::dropDownList('delivery_type','',array('email' => 'Email','sftp' => 'SFTP','web_hook' => 'Web Hook','web_api' => 'Web API'),array('class' => 'form-control','prompt' => 'Select Option','required' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">File Type: </label>
                        <?php echo CHtml::dropDownList('file_type','',array('csv' => 'CSV','json' => 'JSON','pdf' => 'PDF'),array('class' => 'form-control file-type non-api-field','prompt' => 'Select Option','required' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="frequency">Frequency: </label>
                        <?php echo CHtml::dropDownList('frequency','',array('daily' => 'Daily','weekly' => 'Weekly','monthly' => 'Monthly'),array('class' => 'form-control non-api-field','prompt' => 'Select Option','required' => true)); ?>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="time">Time: </label>
                        <input type="text" class="form-control time-picker non-api-field" name="time" id="time" value="" autocomplete="off" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-12 hide" data-type="email">
                        <label for="emails">Emails: </label>
                        <input type="text" class="form-control" name="emails" placeholder="Enter comma separated emails" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <?php $sftpFields = array('host','port','username','password','directory_path'); ?> 
                    <?php foreach($sftpFields as $field): ?>
                        <div class="form-group col-md-6 hide" data-type="sftp">
                            <label for="file_type"><?php echo ucwords(str_replace('_', ' ', $field)); ?>: </label>
                            <input type="text" class="form-control" name="<?php echo $field; ?>" <?php echo ($field != 'directory_path' ? 'required' : ''); ?> />
                            <div class="invalid-feedback">This field is required.</div> 
                        </div>
                    <?php endforeach; ?>
                    <div class="form-group col-md-2 hide" data-type="sftp">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-primary btn-sm btn-check-sftp btn-test-type btn-block form-control" disabled>Check SFTP Connection</button>
                    </div>
                    <div class="form-group col-md-6 hide" data-type="web_hook">
                        <label for="file_type">Hook URL: </label>
                        <input type="text" class="form-control" name="hook_url" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-2 hide" data-type="web_hook">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-primary btn-sm btn-check-web_hook btn-test-type btn-block form-control" disabled>Check URL</button>
                    </div>
                    <div class="form-group col-md-6 hide" data-type="web_api">
                        <label for="file_type">API URL: </label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text pointer copy-url" data-toggle="tooltip" title="Copy to Clipboard"><i class="fa fa-copy"></i></span>
                            </div>
                            <?php $apiKey = uniqid(); ?>
                            <input type="text" readonly class="form-control api-key" data-base="<?php echo HTTP_MAIN_SERVER; ?>api/v1/" value="<?php echo HTTP_MAIN_SERVER; ?>api/v1/<?php echo $apiKey; ?>" />
                            <input type="hidden" name="api_key" value="<?php echo $apiKey; ?>">
                        </div>
                    </div>
                </div>
                <hr class="separator" />
                <?php 
                    $aDates = array('last_x_days' => 'Last X Days','this_day' => 'This Day','this_week' => 'This Week','this_month' => 'This Month','this_year' => 'This Year','previous_day' => 'Previous Day','previous_week' => 'Previous Week','previous_month' => 'Previous Month','previous_year' => 'Previous Year'); 
                    $aRoles = array('learner' => 'Learner','manager' => 'Manager');
                ?>
                <div class="form-row filters-dv hide" data-report="content_actions">
                    <div class="form-group col-md-6">
                        <label for="frequency">Date: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[content_actions][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][content][]','',$aContent,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content Type: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][content_type][]','',$aContentType,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Type: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][type][]','',$aType,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Source: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][source][]','',$aSource,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learner: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][learner][]','',$aLearners,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[content_actions][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="certificate_log">
                    <div class="form-group col-md-6">
                        <label for="frequency">Issue Date: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][issue_date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[certificate_log][issue_num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="frequency">Expiration Date: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][expiration_date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[certificate_log][expiration_num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="frequency">Content Type: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][content_type]','',array('course' => 'Course','learningPath' => 'Learning Path'),array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Source: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][source][]','',$aCertSources,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Course: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][course][]','',$aCertCourses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learning Path: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][learning_path][]','',$aCertLearningPath,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[certificate_log][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="assesment_results">
                    <div class="form-group col-md-6">
                        <label for="frequency">Date: </label>
                        <?php echo CHtml::dropDownList('filters[assesment_results][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[assesment_results][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Page: </label>
                        <?php echo CHtml::dropDownList('filters[assesment_results][page][]','',$aPages,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Course: </label>
                        <?php echo CHtml::dropDownList('filters[assesment_results][course][]','',$aAssesmentCourses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learner: </label>
                        <?php echo CHtml::dropDownList('filters[assesment_results][learner][]','',$aLearners,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[assesment_results][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="awards">
                    <div class="form-group col-md-6">
                        <label for="frequency">Date: </label>
                        <?php echo CHtml::dropDownList('filters[awards][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[awards][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Award Type: </label>
                        <?php echo CHtml::dropDownList('filters[awards][award_type][]','',$aAwardTypes,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learner: </label>
                        <?php echo CHtml::dropDownList('filters[awards][learner][]','',$aLearners,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[awards][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="content_usage">
                    <div class="form-group col-md-6">
                        <label for="frequency">Date: </label>
                        <?php echo CHtml::dropDownList('filters[content_usage][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[content_usage][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content Type: </label>
                        <?php echo CHtml::dropDownList('filters[content_usage][content_type][]','',$aContentType,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">License: </label>
                        <?php echo CHtml::dropDownList('filters[content_usage][license][]','',$aLicenses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="learner_content_progress">
                    <div class="form-group col-md-6">
                        <label for="file_type">Content: </label>
                        <?php echo CHtml::dropDownList('filters[learner_content_progress][content][]','',$aLearnerContent,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">License: </label>
                        <?php echo CHtml::dropDownList('filters[learner_content_progress][license][]','',$aLicenses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learner: </label>
                        <?php echo CHtml::dropDownList('filters[learner_content_progress][learner][]','',$aLearners,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_content_progress][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="learner_log">
                    <div class="form-group col-md-6">
                        <label>Last Active Date: </label>
                        <?php echo CHtml::dropDownList('filters[learner_log][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[learner_log][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">License: </label>
                        <?php echo CHtml::dropDownList('filters[learner_log][license][]','',$aLicenses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_log][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="learner_status_log">
                    <div class="form-group col-md-6">
                        <label>Last Active Date: </label>
                        <?php echo CHtml::dropDownList('filters[learner_status_log][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[learner_status_log][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content: </label>
                        <?php echo CHtml::dropDownList('filters[learner_status_log][content][]','',$aContent,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_status_log][content_type][]','',$aContentType,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">License: </label>
                        <?php echo CHtml::dropDownList('filters[learner_status_log][license][]','',$aLicenses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_status_log][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="learner_usage_overview">
                    <div class="form-group col-md-6">
                        <label>Last Active Date: </label>
                        <?php echo CHtml::dropDownList('filters[learner_usage_overview][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[learner_usage_overview][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">License: </label>
                        <?php echo CHtml::dropDownList('filters[learner_usage_overview][license][]','',$aLicenses,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_usage_overview][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="learning_path_actions_log">
                    <div class="form-group col-md-6">
                        <label>Last Active Date: </label>
                        <?php echo CHtml::dropDownList('filters[learning_path_actions_log][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[learning_path_actions_log][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learning Path: </label>
                        <?php echo CHtml::dropDownList('filters[learning_path_actions_log][learning_path][]','',$aLearningPath,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Type: </label>
                        <?php echo CHtml::dropDownList('filters[learning_path_actions_log][type][]','',$aLearningPathType,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Source: </label>
                        <?php echo CHtml::dropDownList('filters[learning_path_actions_log][source][]','',$aLearningPathSource,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[learner_usage_overview][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="form-row filters-dv hide" data-report="testimonial_log">
                    <div class="form-group col-md-6">
                        <label>Last Active Date: </label>
                        <?php echo CHtml::dropDownList('filters[testimonial_log][date]','',$aDates,array('class' => 'form-control chosen-select date-filter deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                        <input type="number" min="1" name="filters[testimonial_log][num_days]" class="form-control hide mt-2" placeholder="Number of Days" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Content Group: </label>
                        <?php echo CHtml::dropDownList('filters[testimonial_log][content_group][]','',$aContentGroup,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Learner: </label>
                        <?php echo CHtml::dropDownList('filters[testimonial_log][learner][]','',$aLearners,array('class' => 'form-control chosen-select','prompt' => '','data-placeholder' => 'Is Any Value','multiple' => true)); ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_type">Role Type: </label>
                        <?php echo CHtml::dropDownList('filters[testimonial_log][role_type]','',$aRoles,array('class' => 'form-control chosen-select deselect','prompt' => '','data-placeholder' => 'Is Any Value')); ?>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
                <input type="hidden" name="id" value="0">
            </form>
        </div>
    </div>
    <div class="card shadow mb-4 customer-list">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
        </div>
        <div class="card-body">
            <table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Report Type</th>
                        <th>Frequency</th>
                        <th>Time</th>
                        <th>Delivery Type</th>
                        <th>File Type</th>
                        <?php if($has_edit_permission): ?>
                            <th class="text-center">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($aConfigs as $i => $config):?>
                        <tr>
                            <td><?php echo $config['title']; ?></td>
                            <td><?php echo $aReports[$config['report']]; ?></td>
                            <td><?php echo ucfirst($config['frequency']); ?></td>
                            <td><?php echo ($config['time'] != '' ? date('h:i A',strtotime($config['time'])) : ''); ?></td>
                            <td><?php echo strtoupper(str_replace('_',' ',$config['delivery_type'])); ?></td>
                            <td><?php echo strtoupper($config['file_type']); ?></td>
                            <?php if($has_edit_permission): ?>
                                <td class="text-center">
                                    <a class="btn btn-primary btn-xs edit-report" href="#" data-obj='<?php echo json_encode($config); ?>' data-filter='<?php echo (isset(${$config['report'] . '_filters'}[$config['id']]) ? json_encode(${$config['report'] . '_filters'}[$config['id']]) : ''); ?>'><i class="fa fa-edit"></i></a>
                                    <button class="btn btn-success btn-xs btn-trigger-report download-report" data-id="<?php echo $config['id']; ?>" data-type="<?php echo $config['report']; ?>" title="Download <?php echo strtoupper($config['file_type']); ?>"><i class="fa fa-download"></i></button>
                                    <?php if($config['delivery_type'] != 'web_api'): ?>
                                        <button class="btn btn-info btn-xs btn-trigger-report" data-id="<?php echo $config['id']; ?>" data-type="<?php echo $config['report']; ?>" title="Send Now"><i class="fa fa-paper-plane"></i></button>
                                    <?php else: ?>
                                        <button class="btn btn-info btn-xs copy-url-btn" data-url="<?php echo HTTP_MAIN_SERVER; ?>api/v1/<?php echo $config['api_key']; ?>" title="Copy Endpoint"><i class="fa fa-copy"></i></button>
                                    <?php endif; ?>
                                    <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $config['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>customer/config/<?php echo $config['id']; ?>" data-message="Are you sure you want to remove this report configuration?"><i class="fa fa-trash"></i></button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>