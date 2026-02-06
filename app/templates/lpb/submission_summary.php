<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary">Submission Summary</h6>
        </div>
        <div class="card-body">
            <form class="redirect-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>lpb/submission/all" method="POST">
                <?php foreach($jobTitles as $jobTitle): 
                    $collapseId = 'collapse' . $jobTitle['id'];
                ?>
                    <div class="card mb-4">
                        <div class="card-header" id="jobTitle<?php echo $jobTitle['id']; ?>">
                          <h5 class="mb-0">
                            <button type="button" class="btn btn-link" data-toggle="collapse" data-target="#<?php echo $collapseId; ?>" aria-expanded="true" aria-controls="<?php echo $collapseId; ?>">
                                <?php echo $jobTitle['title']; ?>
                            </button>
                          </h5>
                        </div>
                        <div id="<?php echo $collapseId; ?>" class="collapse show" aria-labelledby="jobTitle<?php echo $jobTitle['id']; ?>">
                          <div class="card-body selected-courses-wrapper" data-id="<?php echo $jobTitle['id']; ?>">
                            <div class="form-row">
                                <table class="table table-bordered table-sm selected-courses-table">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th class="text-center">Title</th>
                                            <th class="text-center">Course Type</th>
                                            <th class="text-center">Category</th>
                                            <th class="text-center">Duration (in mins.)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($selectedCourses[$jobTitle['id']] as $courseId): 
                                            if(!isset($courses[$courseId]))
                                                continue;
                                        ?>
                                            <tr data-id="<?php echo $courseId; ?>">
                                                <td class="text-center"><i class="fa fa-arrows-alt"></i></td>
                                                <?php echo $courses[$courseId]; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                          </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary btn-trigger-submission">Save</button>                    
                </div>
            </form>
        </div>
    </div>
</div>