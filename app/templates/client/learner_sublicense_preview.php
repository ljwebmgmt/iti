<table class="table nowrap table-bordered table-sm" width="100%" cellspacing="0">
    <thead>
        <tr>
            <th class="text-center">Row #</th>
            <th>Email</th>
            <th>Name</th>
            <th>Sub-License</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($learners as $i => $learner):?>
            <tr>
                <td class="text-center"><?php echo $learner['row_id']; ?></td>
                <td><?php echo $learner['email']; ?></td>
                <td><?php echo trim($learner['first_name'] . ' ' . $learner['last_name']); ?></td>
                <td><?php echo $learner['sub_license'] . ($learner['license'] != '' ?  ' - ' . $learner['license'] : ''); ?></td>
                <td><?php echo ($learner['license'] == '' ? 'Sub-License does not exist in the panorama' : 'Sub-License exists in the panorama'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>