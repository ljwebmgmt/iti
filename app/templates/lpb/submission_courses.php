<?php $bIframe = isset($iframe) && $iframe; ?>
<div class="<?php echo (!$bIframe ? 'container-fluid' : 'mt-2'); ?>">
    <div class="card <?php echo (!$bIframe ? 'shadow' : 'border-0'); ?>">
        <?php if(!$bIframe): ?>
            <div class="card-header py-3">
              <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
            </div>
        <?php endif; ?>
        <div class="card-body">
            <form class="reload-form" method="POST">
                <?php if(!$bIframe): ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Name: </label>
                            <input type="text" class="form-control" value="<?php echo $customer['full_name']; ?>" readonly />
                        </div>
                        <div class="form-group col-md-6">
                            <label>Company Name: </label>
                            <input type="text" class="form-control" value="<?php echo $customer['company_name']; ?>" readonly />
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Email: </label>
                            <input type="text" class="form-control" value="<?php echo $customer['email']; ?>" readonly />
                        </div>
                        <div class="form-group col-md-6">
                            <label>Phone Number: </label>
                            <input type="text" class="form-control" value="<?php echo $customer['phone_number']; ?>" readonly />
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Industry: </label>
                            <textarea class="form-control" readonly><?php echo str_replace(',', '&#013;', $customer['industry']); ?></textarea>
                        </div>
                    </div>
                <?php endif; ?>
                <div id="accordion">
                    <?php foreach($jobTitles as $i => $jobTitle): 
                    $collapseId = 'collapse' . $jobTitle['id'];
                    $titleName = (isset($customer['title_names'][$jobTitle['id']]) && $customer['title_names'][$jobTitle['id']] != '' ? $customer['title_names'][$jobTitle['id']] : $jobTitle['title']);
                ?>
                    <div class="card mb-4">
                        <div class="card-header" id="jobTitle<?php echo $jobTitle['id']; ?>">
                          <h5 class="mb-0">
                            <button type="button" class="btn btn-link" data-toggle="collapse" data-target="#<?php echo $collapseId; ?>" aria-expanded="true" aria-controls="<?php echo $collapseId; ?>">
                                Job Title: <?php echo $titleName; ?>
                            </button>
                          </h5>
                        </div>
                        <div id="<?php echo $collapseId; ?>" class="collapse <?php echo ($i == 0 ? 'show' : ''); ?>" aria-labelledby="jobTitle<?php echo $jobTitle['id']; ?>" data-parent="#accordion">
                          <div class="card-body selected-courses-wrapper" data-id="<?php echo $jobTitle['id']; ?>">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Job Title: </label>
                                    <input type="text" name="title_names[<?php echo $jobTitle['id']; ?>]" class="form-control" value="<?php echo $titleName; ?>" />
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-12 mb-0">
                                    <label>Selected Courses: </label>
                                    <table class="table table-bordered table-sm selected-courses-table mb-0">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                <th style="width: 100px;">Image</th>
                                                <th style="width: 40%;">Title</th>
                                                <th>Course Type</th>
                                                <th>Category</th>
                                                <th class="text-center">Duration (mins.)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($selectedCourses[$jobTitle['id']] as $courseId): 
                                                if(!isset($courses[$courseId]))
                                                    continue;
                                            ?>
                                                <tr data-id="<?php echo $courseId; ?>">
                                                    <td class="text-center"><input type="checkbox" value="<?php echo $courseId; ?>"></td>
                                                    <?php echo $courses[$courseId]; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-12">
                                    <div class="courses-selection multiselect-transfer fullwidth-transfer top-arrow"></div>
                                    <input type="hidden" name="courses[<?php echo $jobTitle['id']; ?>]" class="course-ids" value="<?php echo implode(',',array_keys($selectedCourses[$jobTitle['id']])); ?>">
                                </div>
                            </div>
                          </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
            </form>
        </div>
    </div>
</div>