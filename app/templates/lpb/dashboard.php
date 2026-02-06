<div class="container-fluid">
	<div>
		<div class="mb-4">
			<h5>
				Learning Path Builder Stats For:
				<div class="dropdown d-inline-block ml-2">
				  <button type="button" class="btn btn-default btn-lg dropdown-toggle bg-white" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
				  	<?php echo ($rangeMonth != 'custom' ? $rangeText : 'Custom Date Range'); ?> <span class="caret"></span>
				  </button>
				  <div class="dropdown-menu lpb-dashboard-range">
				  	<?php $ranges = ['11','5','2','1','0','custom'];
				  	foreach($ranges as $range): ?>
				  		<a class="dropdown-item <?php echo ($rangeMonth == $range ? 'active' : ''); ?>" href="#" data-month="<?php echo $range; ?>"><?php echo ($range != 'custom' ? ($range > 1 ? 'Last ' . ($range + 1) . ' Months' : ($range == 0 ? 'Current Month' : 'Last Month')) : 'Custom Date Range'); ?></a>
				    	<div class="dropdown-divider"></div>
			    	<?php endforeach; ?>
				  </div>
				</div>
				<div class="daterange-wrapper d-inline-block w-50 hide ml-2">
					<input type="text" class="daterange-picker form-control d-inline-block form-control-lg w-75" value="<?php echo $dateRange; ?>" />
					<button type="button" class="btn btn-primary d-inline-block btn-date-apply">Apply Date Range</button>
				</div>
			</h5>
		</div>
	</div>
  	<div class="row">
  		<div class="col-xl-6 col-md-12">
  			<div class="card shadow mb-4">
				<div class="card-header py-3">
					<h6 class="m-0 font-weight-bold text-primary">LPB Assigned to Reps. (<?php echo $rangeText; ?>)</h6>
				</div>
				<div class="card-body">
					<div class="chart-bar">
						<canvas id="assignedChart" height="400" style="height: 400px;"></canvas>
					</div>
				</div>
			</div>
  		</div>
  		<div class="col-xl-6 col-md-12">
  			<div class="card shadow mb-4">
				<div class="card-header py-3">
					<h6 class="m-0 font-weight-bold text-primary">LPB by Job Title (<?php echo $rangeText; ?>)</h6>
				</div>
				<div class="card-body">
					<div class="chart-bar">
						<canvas id="jobTitleChart" height="400" style="height: 400px;"></canvas>
					</div>
				</div>
			</div>
  		</div>
  		<div class="col-xl-12 col-md-12">
  			<div class="card shadow mb-4">
				<div class="card-header py-3">
					<h6 class="m-0 font-weight-bold text-primary">LPB By Status (<?php echo $rangeText; ?>)</h6>
				</div>
				<div class="card-body">
					<div class="chart-bar">
						<canvas id="statusBarChart" height="400" style="height: 400px;"></canvas>
					</div>
				</div>
			</div>
  		</div>
  		<div class="col-xl-12 col-md-12">
  			<div class="card shadow mb-4">
				<div class="card-header py-3">
					<h6 class="m-0 font-weight-bold text-primary">Last 5 LPBs</h6>
				</div>
				<div class="card-body">
					<div class="table-responsive">
						<table class="table table-bordered table-sm text-xs" width="100%" cellspacing="0">
		                    <thead>
		                        <tr>
		                            <th>Customer</th>
		                            <th>Company</th>
		                            <th>Job Titles</th>
		                            <th class="text-center">Num. Courses</th>
		                            <th class="text-center">Duration (in  Hours)</th>
		                            <th class="text-center">Submitted On</th>
		                            <th class="text-center">Status</th>
		                        </tr>
		                    </thead>
		                    <tbody>
		                    	<?php foreach ($submissions as $submission): ?>
		                    		<tr>
		                    			<td><?php echo '<a href="' . HTTP_MAIN_SERVER . 'lpb/submission/' . $submission['submission_id'] . '">' . $submission['full_name'] . '</a>'; ?></td>
		                    			<td><?php echo $submission['company_name']; ?></td>
		                    			<td><?php echo implode('<br/>', array_filter(explode(',', $submission['job_titles']))); ?></td>
		                    			<td class="text-center"><?php echo number_format($submission['num_courses']); ?></td>
		                    			<td class="text-center"><?php echo ($submission['duration'] > 0 ? number_format(($submission['duration'] / 60),2) : ' - '); ?></td>
		                    			<td class="text-center"><?php echo date('m/d/Y h:i A',strtotime($submission['submitted_on'])); ?></td>
		                    			<td class="text-center"><?php echo ucwords(str_replace('_', ' ', $submission['status'])); ?></td>
		                    		</tr>
		                    	<?php endforeach; ?>
		                    </tbody>
		                </table>
	            	</div>
				</div>
			</div>
  		</div>
  	</div>
</div>