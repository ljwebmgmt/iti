<div class="container-fluid">
	<form>
	  	<div class="card shadow mb-4">
	  		<div class="card-header py-3">
	            <h6 class="m-0 font-weight-bold text-primary">
	            	User Permissions
	            	<button type="submit" class="btn btn-primary btn-sm float-right">Save Permissions</a>
	        	</h6>
	        </div>
	    	<div class="card-body">
	            <div class="table-responsive">
	        		<table class="table nowrap table-bordered" width="100%" cellspacing="0">
	        			<thead>
	        				<tr>
	        					<th>Module</th>
	        					<th>Page</th>
	        					<?php foreach($aUserTypes as $id => $aType): ?>
	        						<th class="text-center"><?php echo $aType['title']; ?></th>
	    						<?php endforeach; ?>
	        				</tr>
	        			</thead>
	        			<tbody>
	        				<?php $rights = array('No Access','Read','Write'); ?>
	        				<?php foreach($aResources as $sGroup => $aGroup): 
	        					$i = 0;
	    					?>
	        					<?php foreach($aGroup as $rId => $sTitle): ?>
	        						<tr>
	        							<?php if($i++ == 0): ?>
		        							<td rowspan="<?php echo count($aGroup); ?>" class="align-middle"><?php echo $sGroup; ?></td>
		        						<?php endif; ?>
		        						<td><?php echo $sTitle; ?></td>
		        						<?php foreach($aUserTypes as $tId => $aType): ?>
		        							<td class="text-center">
		        								<select name="permissions[<?php echo $tId; ?>][<?php echo $rId; ?>]">
		        									<?php foreach($rights as $i => $right): ?>
		        										<option value="<?php echo $i; ?>" <?php echo (isset($aPermissions[$tId][$rId]) && $aPermissions[$tId][$rId]  == $i ? 'selected' : ''); ?>><?php echo $right; ?></option>
		        									<?php endforeach; ?>
		        								</select>
		        							</td>
			    						<?php endforeach; ?>
		        					</tr>
	    						<?php endforeach; ?>
	    					<?php endforeach; ?>
	        			</tbody>
	                </table>
	            </div>
		   </div>
		</div>
	</form>
</div>