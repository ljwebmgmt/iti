<table class="table table-bordered table-sm selected-courses-table">
    <thead>
        <tr>
            <th></th>
            <th style="width: 200px;">Image</th>
            <th style="width: 60%;">Title</th>
            <th>Course Type</th>
            <th>Category</th>
            <th class="text-center">Duration (mins.)</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php if(isset($selectedCourses) && !empty($selectedCourses)):
            foreach($selectedCourses as $course): 
                $fields = explode('$;$', $course['meta_fields']);
                $meta = [];
                foreach ($fields as $field) {
                    $parts = explode('|;', $field);
                    if(isset($aMeta[$parts[0]]))
                        $meta[$aMeta[$parts[0]]] = $parts[1];
                }
            ?>
                <tr>
                    <td class="text-center align-middle"><i class="fa fa-arrows-alt text-primary"></i></td>
                    <td>
                        <?php if($course['image'] != ''): ?>
                            <img src="<?php echo $course['image']; ?>" width="200" />
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo $course['title']; ?>
                        <?php if($course['description'] != ''): ?>
                            <div><small class="font-weight-italic"><?php echo $course['description']; ?></small></div>
                        <?php endif; ?>          
                    </td>
                    <td><?php echo $course['course_type']; ?></td>
                    <td><?php echo (isset($meta['category']) ? $meta['category'] : ''); ?></td>
                    <td class="text-center"><?php echo (isset($meta['duration']) ? $meta['duration'] : ''); ?></td>
                    <td class="text-center align-middle">
                        <button class="btn text-default p-0 remove-selected-course" title="Remove Course"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr class="no-courses"><th class="text-center" colspan="7">No Courses selected yet</th></tr>
        <?php endif; ?>
    </tbody>
</table>