<table class="table table-bordered">
    <thead>
        <tr>
            <th>Publisher</th>
            <th>Code</th>
            <th class="text-center">% Amount</th>
            <th class="text-center">Starts On</th>
            <th class="text-center">Expires On</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if(!empty($coupons)): ?>
            <?php foreach($coupons as $coupon): ?>
                <tr>
                    <td><?php echo $coupon['publisher']; ?></td>
                    <td><?php echo $coupon['code']; ?></td>
                    <td class="text-center"><?php echo $coupon['amount']; ?></td>
                    <td class="text-center"><?php echo date('m/d/Y',strtotime($coupon['starts_on'])); ?></td>
                    <td class="text-center"><?php echo date('m/d/Y',strtotime($coupon['expires_on'])); ?></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-primary btn-xs edit-coupon" data-obj='<?php echo json_encode($coupon); ?>'><i class="fa fa-edit"></i></button>
                        <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $coupon['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>coupon/<?php echo $coupon['id']; ?>" data-message="Are you sure you want to remove this coupon?"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6" class="text-center">No Coupons added yet</td></tr>
        <?php endif; ?>
    </tbody>
</table>