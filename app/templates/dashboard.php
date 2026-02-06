<div class="container-fluid">
	<div class="text-right mb-4 font-weight-light">Need help? <a href="https://www.iti.com/help/api-site-information" target="_blank" class="text-link">Click here</a> to read our Help Center Article, with information on the tools available on this site.</div>
	<?php $colors = array('primary','warning','success','info'); ?>
	<div class="row mb-2">
  		<?php
  			$titles = array('customers' => 'No. of Customers Added','reports' => 'No. of Reports Configured','runs' => 'No. of Times Reports Triggered/Sent');
  			$icons = array('users','file-alt','paper-plane')
  		?>
  		<?php 
  		$i = 0;
  		foreach($counts as $key => $iCount): ?>
	  		<div class="col-xl-4 col-md-6 mb-4">
	          <div class="card border-left-<?php echo $colors[$i]; ?> shadow h-100 py-2">
	            <div class="card-body">
	              <div class="row no-gutters align-items-center">
	                <div class="col mr-2">
	                  <div class="text-xs font-weight-bold text-<?php echo $colors[$i]; ?> text-uppercase mb-1"><?php echo $titles[$key]; ?></div>
	                  <div class="h5 mb-0 font-weight-bold"><a class="text-gray-800"><?php echo number_format($iCount); ?></a></div>
	                </div>
	                <div class="col-auto">
	                	<div class="card-box-icon"><i class="fa fa-<?php echo $icons[$i++]; ?> fa-4x"></i></div>
	                </div>
	              </div>
	            </div>
	          </div>
	        </div>
		<?php endforeach; ?>
  	</div>
  	<?php
		$icons = array('history','certificate','question-circle','award','hourglass-start','chart-line','school','graduation-cap','chalkboard-teacher','clipboard','star-half-alt');
	?>
  	<h5 class="mb-2 text-gray-800">Reports Configured</h5>
  	<div class="row mb-2">
  		<?php 
  		$i = 0;
  		foreach($reports as $key => $title): ?>
	  		<div class="col-xl-3 col-md-4 mb-4">
	          <div class="card border-left-<?php echo $colors[($i % 4)]; ?> shadow h-100 py-2">
	            <div class="card-body">
	              <div class="row no-gutters align-items-center">
	                <div class="col mr-2">
	                  <div class="text-xs font-weight-bold text-<?php echo $colors[($i % 4)]; ?> text-uppercase mb-1"><?php echo $title; ?></div>
	                  <div class="h5 mb-0 font-weight-bold"><a class="text-gray-800"><?php echo (isset($reportCounts[$key]) ? number_format($reportCounts[$key]) : 0); ?></a></div>
	                </div>
	                <div class="col-auto">
	                	<div class="card-box-icon"><i class="fa fa-<?php echo $icons[$i++]; ?> fa-4x"></i></div>
	                </div>
	              </div>
	            </div>
	          </div>
	        </div>
		<?php endforeach; ?>
  	</div>
  	<h5 class="mb-2 text-gray-800">Reports Triggered/Sent - Last 30 Days</h5>
  	<div class="row mb-2">
  		<?php 
  		$i = 0;
  		foreach($reports as $key => $title): ?>
	  		<div class="col-xl-3 col-md-4 mb-4">
	          <div class="card border-left-<?php echo $colors[($i % 4)]; ?> shadow h-100 py-2">
	            <div class="card-body">
	              <div class="row no-gutters align-items-center">
	                <div class="col mr-2">
	                  <div class="text-xs font-weight-bold text-<?php echo $colors[($i % 4)]; ?> text-uppercase mb-1"><?php echo $title; ?></div>
	                  <div class="h5 mb-0 font-weight-bold"><a class="text-gray-800"><?php echo (isset($triggerCounts[$key]) ? number_format($triggerCounts[$key]) : 0); ?></a></div>
	                </div>
	                <div class="col-auto">
	                	<div class="card-box-icon"><i class="fa fa-<?php echo $icons[$i++]; ?> fa-4x"></i></div>
	                </div>
	              </div>
	            </div>
	          </div>
	        </div>
		<?php endforeach; ?>
  	</div>
  	<div>
	    <div class="card shadow mb-4 ">
	    	<div class="card-header py-3">
	            <h6 class="m-0 font-weight-bold text-primary">Reports Log - Last 10 Entries</h6>
	        </div>
	        <div class="card-body">
	            <table class="table table-bordered table-sm" width="100%" cellspacing="0">
	                <thead>
	                    <tr>
	                        <th>Title</th>
	                        <th>Report Type</th>
	                        <th class="text-center">Delivery Type</th>
	                        <th class="text-center">File Type</th>
	                        <th>Triggered At</th>
	                        <th class="text-center">Sent?</th>
	                        <th>Error</th>
	                    </tr>
	                </thead>
	                <tbody>
	                    <?php foreach($aRecords as $i => $record):?>
	                        <tr>
	                            <td><?php echo $record['title']; ?></td>
	                            <td><?php echo $reports[$record['type']]; ?></td>
	                            <td class="text-center"><?php echo ucwords(str_replace('_',' ',$record['delivery_type'])); ?></td>
	                            <td class="text-center"><?php echo strtoupper($record['file_type']); ?></td>
	                            <td><?php echo date('m/d/Y h:i A',strtotime($record['created_at'])); ?></td>
	                            <td class="text-center"><?php echo ($record['success'] ? 'Yes' : 'No'); ?></td>
	                            <td><?php echo $record['error_message']; ?></td>
	                        </tr>
	                    <?php endforeach; ?>
	                </tbody>
	            </table>
	        </div>
	    </div>
  	</div>
</div>