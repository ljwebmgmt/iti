<div class="filter-badges hide mb-2"></div>
<table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
    <thead>
        <tr>
            <th>Name</th>
            <th>Panorama Name</th>
            <th>Email</th>
            <?php if($has_edit_permission): ?>
                <th class="text-left" width="10%">TI Actions</th>
                <th class="text-center" width="10%">Actions</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach($customers as $i => $customer):?>
            <tr>
                <td><?php echo $customer['name']; ?></td>
                <td><?php echo $customer['panorama_name']; ?></td>
                <td><?php echo $customer['email']; ?></td>
                <?php if($has_edit_permission): ?>
                    <td class="text-left">
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/assignment/<?php echo $customer['id']; ?>">Bulk Course Assignment</a>
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/sublicense_migration/<?php echo $customer['id']; ?>">Sub-License Migration</a>
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/issue_certificates/<?php echo $customer['id']; ?>">Issue Certificates</a>
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/learners/<?php echo $customer['id']; ?>">Bulk Import Learners</a>
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/learners/dual_role/<?php echo $customer['id']; ?>">Assign Dual Role</a>
                        <a class="d-block" href="<?php echo HTTP_MAIN_SERVER; ?>customer/reset_progress/<?php echo $customer['id']; ?>">Reset Course Progress</a>
                    </td>
                    <td class="text-center">
                        <?php if($customer['instance_id'] == 0): ?>
                            <a class="btn btn-info btn-xs" href="<?php echo HTTP_MAIN_SERVER; ?>customer/instance/<?php echo $customer['id']; ?>" title="Create Instance"><i class="fa fa-globe"></i></a>
                        <?php elseif($customer['domain'] != ''): ?>
                            <a class="btn btn-primary btn-xs" target="_blank" href="https://<?php echo $customer['domain']; ?>.learninghubstore.com/adminpanel/login" title="Admin Panel"><i class="fa fa-desktop"></i></a>
                        <?php endif; ?>
                        <a class="btn btn-warning btn-xs" href="<?php echo HTTP_MAIN_SERVER; ?>customer/config/<?php echo $customer['id']; ?>" title="Report Configs"><i class="fa fa-chart-line"></i></a>
                        <a class="btn btn-info btn-xs" href="<?php echo HTTP_MAIN_SERVER; ?>customer/courses/<?php echo $customer['id']; ?>" title="Courses"><i class="fa fa-university"></i></a>
                        <a class="btn btn-primary btn-xs" href="<?php echo HTTP_MAIN_SERVER; ?>customer/<?php echo $customer['id']; ?>"><i class="fa fa-edit"></i></a>
                        <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $customer['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>customer/<?php echo $customer['id']; ?>" data-message="Are you sure you want to remove this customer?"><i class="fa fa-trash"></i></button>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>