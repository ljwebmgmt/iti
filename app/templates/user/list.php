<div class="container-fluid">
    <?php if($_SESSION['is_administrator']): ?>
        <div class="card shadow mb-4">
            <a href="#collapseFilters" class="d-block card-header py-3 collapsed" data-toggle="collapse" role="button" aria-expanded="true" aria-controls="collapseFilters">
                <h6 class="m-0 font-weight-bold text-primary">
                    Filter Users
                </h6>
            </a>
            <div class="collapse" id="collapseFilters">
                <div class="card-body">
                    <form>
                        <div class="form-group row">
                            <label for="user_type" class="col-sm-1 col-form-label">Type: </label>
                            <div class="col-sm-4">
                                <?php echo CHtml::dropDownList('user_type',$iType,$aTypes,array('class' => 'form-control user-filter','prompt' => 'All')); ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
  	<div class="card shadow mb-4">
  		<div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $sType . ' Users'; ?>
                <a href="<?php echo HTTP_MAIN_SERVER; ?>user" class="btn btn-primary btn-sm float-right">Add New User</a>
            </h6>
        </div>
    	<div class="card-body">
            <div class="table-responsive">
        		<table class="table nowrap table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="sort-col">User Type</th>
                            <th>Panoramas</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th class="text-center">Added On</th>
                            <?php if($has_edit_permission): ?>
                                <th class="text-center">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $i => $user):?>
                            <tr>
                                <td><?php echo $user['name']; ?></td>
                                <td><?php echo $user['user_type']; ?></td>
                                <td><?php echo $user['panoramas']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo $user['phone']; ?></td>
                                <td class="text-center"><?php echo date('m/d/Y', strtotime($user['created_at'])); ?></td>
                                <?php if($has_edit_permission): ?>
                                    <td class="text-center">
                                        <button class="btn btn-success btn-xs btn-resend-email" data-href="<?php echo HTTP_MAIN_SERVER; ?>user/resend_email/<?php echo $user['id']; ?>" title="Resend Email"><i class="fa fa-envelope"></i></button>
                                        <a class="btn btn-primary btn-xs" href="<?php echo HTTP_MAIN_SERVER; ?>user/<?php echo $user['id']; ?>"><i class="fa fa-edit"></i></a>
                                        <button class="btn btn-danger btn-xs btn-delete" data-id="<?php echo $user['id']; ?>" data-href="<?php echo HTTP_MAIN_SERVER; ?>user/<?php echo $user['id']; ?>" data-message="Are you sure you want to remove this user?"><i class="fa fa-trash"></i></button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
	   </div>
	</div>
</div>