<table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
    <thead>
        <tr>
            <th>Customer</th>
            <th>Publisher</th>
            <th>Code</th>
            <th class="text-center">% Amount</th>
            <th class="text-center">Starts On</th>
            <th class="text-center">Expires On</th>
            <?php if($has_edit_permission): ?>
                <th class="text-center">Actions</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach($coupons as $i => $coupon):?>
            <tr>
                <td><?php echo $coupon['customer']; ?></td>
                <td><?php echo $coupon['publisher']; ?></td>
                <td><?php echo $coupon['code']; ?></td>
                <td class="text-center"><?php echo $coupon['amount']; ?></td>
                <td class="text-center"><?php echo date('m/d/Y',strtotime($coupon['starts_on'])); ?></td>
                <td class="text-center"><?php echo date('m/d/Y',strtotime($coupon['expires_on'])); ?></td>
                <?php if($has_edit_permission): ?>
                    <td class="text-center">
                        <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $coupon['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>coupon/<?php echo $coupon['id']; ?>" data-message="Are you sure you want to remove this coupon?"><i class="fa fa-trash"></i></button>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>