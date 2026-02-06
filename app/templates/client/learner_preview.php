<table class="table nowrap table-bordered table-sm" width="100%" cellspacing="0">
    <thead>
        <tr>
            <th class="text-center">Row #</th>
            <th><?php echo ($event ? 'Email' : 'Learner'); ?></th>
            <?php if($event): ?>
                <th>First Name</th>
                <th>Last Name</th>
            <?php endif; ?>
            <th>Issue Date</th>
            <th>Expiry Date</th>
            <th>Course Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($learners as $i => $learner):?>
            <tr>
                <td class="text-center"><?php echo $learner['row_id']; ?></td>
                <td><?php echo $learner['learner']; ?></td>
                <?php if($event): ?>
                    <td><?php echo $learner['first_name']; ?></td>
                    <td><?php echo $learner['last_name']; ?></td>
                <?php endif; ?>
                <td><?php echo ($learner['issue_date'] != '' && $learner['issue_date'] != '0000-00-00' ? date('m/d/Y',strtotime($learner['issue_date'])) : ''); ?></td>
                <td><?php echo ($learner['expiry_date'] != '' && $learner['expiry_date'] != '0000-00-00' ? date('m/d/Y',strtotime($learner['expiry_date'])) : ''); ?></td>
                <td><?php echo ($learner['complete_course'] == 1 ? 'Complete' : 'In Progress'); ?></td>
                <td><?php echo ($learner['user_id'] == '' ? 'Learner not in Panorama' . ($event ? ' — will be added before assignment.' : '') : trim($learner['learner_first_name'] . ' ' . $learner['learner_last_name']) . ' - Learner Exists'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>