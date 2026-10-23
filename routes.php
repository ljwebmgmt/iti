<?php
/* * ****************************** */
/* * *****Start Login Page********* */
/* * ****************************** */

/* * *****Login Form Post****** */
$app->get('/login', 'ControllerUser:loginForm');
$app->post('/login', 'ControllerUser:login');
$app->get('/logout', 'ControllerUser:logout');
$app->get('/forgot_password', 'ControllerUser:passwordForm');
$app->post('/forgot_password', 'ControllerUser:resetPassword');

$app->get('/dashboard', 'ControllerDashboard:index');

$app->group('/user', function() use ($app, $authenticate) {
	$app->get('/notifications','ControllerUser:notifications');
	$app->get('/password','ControllerUser:password');
	$app->post('/password','ControllerUser:changePassword');
	$app->get('/list(/:type)', 'ControllerUser:viewUsers');
	$app->get('/permissions','ControllerUser:permission');
	$app->post('/permissions','ControllerUser:savePermissions');
	$app->get('(/:id)','ControllerUser:userForm');
	$app->post('(/:id)','ControllerUser:saveUser');
	$app->delete('/:id','ControllerUser:deleteUser');
	$app->get('/profile/:id','ControllerUser:profile');
	$app->post('/profile/:id','ControllerUser:editProfile');
	$app->get('/resend_email/:id','ControllerUser:resendEmail');
	$app->post('/change_panorama/:id','ControllerUser:changePanorama');
});

$app->group('/configuration', function() use ($app, $authenticate) {
	$app->get('/','ControllerSetting:form');
	$app->post('/','ControllerSetting:save');
	$app->get('/thumbnails','ControllerSetting:thumbnails');
	$app->get('/holidays','ControllerSetting:holidaysForm');
	$app->post('/holidays(/:id)','ControllerSetting:saveHoliday');
});

$app->group('/customer',function() use ($app, $authenticate) {
	$app->get('/list','ControllerClient:list');
	$app->post('/list','ControllerClient:listCustomers');
	$app->get('/config/download','ControllerJobs:download');
	$app->post('/config/test/:type','ControllerClient:testDeliveryType');
	$app->get('/config(/:id)','ControllerClient:reportConfig');
	$app->post('/config(/:id)','ControllerClient:saveConfig');
	$app->delete('/config/:id','ControllerClient:deleteConfig');
	$app->get('/courses/:id','ControllerClient:courses');
	$app->post('/courses/:id','ControllerClient:listClientCourses');
	$app->post('/courses/select/:id','ControllerClient:selectCourse');
	$app->post('/courses/unselect/:id','ControllerClient:unselectCourse');
	$app->get('/instance/:id','ControllerClient:instance');
	$app->post('/instance/:id','ControllerClient:createInstance');
	$app->get('/assignment/:id','ControllerClient:bulkAssignment');
	$app->post('/assignment/upload/courses','ControllerClient:coursesSelection');
	$app->post('/assignment/upload/:id','ControllerClient:tempFileUpload');
	$app->post('/assignment/:id','ControllerClient:saveBulkAssignment');
	$app->get('/sublicense_migration/:id','ControllerClient:sublicenseMigration');
	$app->get('/issue_certificates/:id','ControllerClient:issueCertificates');
	$app->get('/reset_progress/:id','ControllerClient:resetProgress');
	$app->post('/reset_progress/:id','ControllerClient:queueResetProgress');
	$app->get('/coupons/:id','ControllerClient:coupons');
	$app->get('(/:id)','ControllerClient:form');
	$app->post('(/:id)','ControllerClient:save');
	$app->delete('/:id','ControllerClient:delete');
	$app->get('/learners/dual_role/:id','ControllerClient:learnersDualRole');
	$app->post('/learners/dual_role/:id','ControllerClient:assignDualRole');
	$app->get('/learners/:id','ControllerLearners:bulkImport');
	$app->post('/learners/upload/:id','ControllerLearners:tempFileUpload');
	$app->post('/learners/:id','ControllerLearners:saveBulkImport');
});

$app->group('/api/v1',function() use ($app, $app_authenticate, $lpb_authenticate) {
	$app->get('/certificateLogs',$app_authenticate($app),'ControllerApi:certificateLog');
	$app->get('/content_actions',$app_authenticate($app),'ControllerApi:contentActions');
	$app->get('/assessment_results',$app_authenticate($app),'ControllerApi:assesmentResults');
	$app->get('/award_details',$app_authenticate($app),'ControllerApi:awardDetails');
	$app->get('/content_usage',$app_authenticate($app),'ControllerApi:contentUsage');
	$app->get('/learner_progress',$app_authenticate($app),'ControllerApi:learnerProgress');
	$app->get('/learner_log',$app_authenticate($app),'ControllerApi:learnerLog');
	$app->get('/learner_status_log',$app_authenticate($app),'ControllerApi:learnerStatusLog');
	$app->get('/learner_usage_overview',$app_authenticate($app),'ControllerApi:learnerUsageOverview');
	$app->get('/learner_path_actions_log',$app_authenticate($app),'ControllerApi:learnerPathActionsLog');
	$app->get('/testimonials_log',$app_authenticate($app),'ControllerApi:testimonialsLog');
	$app->get('/:key',$app_authenticate($app),'ControllerJobs:apiCall');
	$app->put('/assessmentAttempts/:id/updateGrade',$app_authenticate($app),'ControllerJobs:updateGrade');
	$app->post('/users/list',$app_authenticate($app),'ControllerApi:bulkUserExport');
	$app->post('/users(/:userId)',$app_authenticate($app),'ControllerJobs:createUpdateUser');
	$app->post('/users(/:userId)/makeDualRole',$app_authenticate($app),'ControllerApi:makeDualRole');
	$app->post('/transcript/login','ControllerApi:learnerLogin');
	$app->post('/transcript/reset_passcode','ControllerApi:resetPasscode');
	$app->post('/transcript/change_passcode','ControllerApi:changePasscode');
	$app->post('/transcript/profile','ControllerApi:learnerProfile');
	$app->get('/users/list',$app_authenticate($app),'ControllerApi:usersList');
	$app->get('/users/:id',$app_authenticate($app),'ControllerApi:userDetail');
	$app->delete('/users/:id',$app_authenticate($app),'ControllerJobs:anonymizeUser');
	$app->put('/users/:id/updateStatus',$app_authenticate($app),'ControllerApi:updateUserStatus');
	$app->get('/validate/:token','ControllerApi:validateToken');
	$app->post('/certify-user',$app_authenticate($app),'ControllerApi:certifyUser');
	$app->post('/lpb',$lpb_authenticate($app),'ControllerApi:lpb');
	$app->options('/lpb',function() use ($app) {
		return true;
	});
	$app->post('/lpb/itineraries',$lpb_authenticate($app),'ControllerApi:lpbItineraries');
	$app->options('/lpb/itineraries',function() use ($app) {
		return true;
	});
	$app->post('/lpb/home',$lpb_authenticate($app),'ControllerApi:lpbHome');
	$app->options('/lpb/home',function() use ($app) {
		return true;
	});
	$app->post('/lpb/detail',$lpb_authenticate($app),'ControllerApi:jobTitleDetail');
	$app->options('/lpb/detail',function() use ($app) {
		return true;
	});
	$app->post('/lpb/email',$lpb_authenticate($app),'ControllerApi:checkEmailLPB');
	$app->options('/lpb/email',function() use ($app) {
		return true;
	});
	$app->post('/reset_progress','ControllerApi:resetCourseProgress');
	$app->options('/reset_progress',function() use ($app) {
		return true;
	});
});

$app->group('/cron',function() use ($app, $authenticate) {
	$app->get('/jobs','ControllerJobs:index');
	$app->get('/assesment_attempts','ControllerCron:assesmentAttempts');
	$app->get('/courses','ControllerCron:courses');
	$app->get('/awards','ControllerCron:awards');
	$app->get('/certificates','ControllerCron:certificates');
	$app->get('/users','ControllerCron:users');
	$app->group('/salesforce',function() use ($app) {
		$app->get('/','ControllerCron:salesforce');
		$app->get('/users','ControllerCron:updateSalesforceUsers');
		$app->get('/course_groups','ControllerCron:updateSalesforceCourseGroups');
		$app->get('/courses','ControllerCron:updateSalesforceCourses');
		$app->get('/learners','ControllerCron:learnerFiles');
		$app->get('/learners_import','ControllerCron:learnerImport');
		$app->get('/exams','ControllerCron:examFiles');
		$app->get('/exams_import','ControllerCron:examImport');
		$app->get('/exam_certify','ControllerCron:examCertify');
		$app->get('/sessions','ControllerCron:sessionFiles');
		$app->get('/sessions_import','ControllerCron:sessionImport');
		$app->get('/exams_archive','ControllerCron:convertExamFile');
		$app->get('/exams_learners','ControllerCron:learnerExamFiles');
		$app->get('/exams_learners_import','ControllerCron:learnerExamsImport');
	});
	$app->get('/users/details','ControllerCron:syncUserDetails');
	$app->get('/clients','ControllerCron:syncClients');
	$app->get('/client_courses','ControllerCron:syncClientCourses');
	$app->get('/bulk_certificates','ControllerCron:certificateUpload');
	$app->get('/client_licenses','ControllerCron:syncClientLicenses');
	$app->get('/sublicenses_assignment','ControllerCron:bulkLicenseAssignment');
	$app->get('/reset_progress','ControllerCron:resetCourseProgress');
	$app->get('/remove_duplicates','ControllerCron:removeUserDuplicates');
	$app->get('/meetings','ControllerCron:meetings');
});

$app->group('/course',function() use ($app,$authenticate) {
	$app->get('/list','ControllerCourses:list');
	$app->post('/list','ControllerCourses:listCourses');
	$app->get('/config','ControllerCourses:fieldConfig');
	$app->post('/config','ControllerCourses:saveConfigField');
	$app->delete('/config/:id','ControllerCourses:deleteConfigField');
	$app->get('/view/:id','ControllerCourses:viewMeta');
	$app->get('/import','ControllerCourses:tempImport');
	$app->post('/temp/upload','ControllerCourses:tempFileUpload');
	$app->post('/import','ControllerCourses:saveImported');
	$app->get('/mapping(/:file)','ControllerCourses:mapping');
	$app->post('/mapping','ControllerCourses:mappingCourses');
	$app->post('/mapping/:file','ControllerCourses:saveCourseMapping');
	$app->delete('/mapping/:file','ControllerCourses:deleteCourseMapping');
	$app->get('/files','ControllerCourses:fileSummary');
	$app->post('/files','ControllerCourses:fileSummaryData');
	$app->post('/export','ControllerCourses:export');
	$app->get('/lpb','ControllerCourses:lpbList');
	$app->post('/lpb','ControllerCourses:listCoursesLPB');
	$app->post('/lpb/select','ControllerCourses:saveLPBCourses');
	$app->get('/lpb/title/:id','ControllerCourses:getTitleCourses');
	$app->get('(/:id)','ControllerCourses:config');
	$app->post('(/:id)','ControllerCourses:saveMeta');
	$app->delete('/:id','ControllerCourses:deleteCourse');
});

$app->group('/lpb',function() use ($app,$authenticate) {
	$app->post('/course_filter','ControllerLPB:filterCourses');
	$app->group('/dashboard',function() use ($app,$authenticate) {
		$app->get('/','ControllerLPB:dashboard');
	});
	$app->get('/job_titles(/:status)','ControllerLPB:jobTitles');
	$app->group('/job_title',function() use ($app,$authenticate) {
		$app->post('/status/:id','ControllerLPB:updateTitleStatus');
		$app->delete('/:id','ControllerLPB:deleteJobTitle');
		$app->post('/','ControllerLPB:addTitle');
		$app->get('/:id','ControllerLPB:titleForm');
		$app->post('/:id','ControllerLPB:saveTitleCourses');
	});
	$app->get('/categories','ControllerLPB:categories');
	$app->group('/category',function() use ($app,$authenticate) {
		$app->delete('/:id','ControllerLPB:deleteCategory');
		$app->post('/','ControllerLPB:saveCategory');
	});
	$app->group('/submission',function() use ($app,$authenticate) {
		$app->get('/all','ControllerLPB:submissions');
		$app->post('/all','ControllerLPB:listSubmissions');
		$app->post('/export','ControllerLPB:exportSubmissions');
		$app->get('/copy/:id','ControllerLPB:copySubmission');
		$app->get('/consolidated_report/:id','ControllerLPB:generateConsolidatedReport');
		$app->get('/recommended_path/:id','ControllerLPB:generateRecommendedPathReport');
		$app->get('/courses/:id','ControllerLPB:submissionCourses');
		$app->post('/courses/:id','ControllerLPB:saveSubmissionCourses');
		$app->get('/:id','ControllerLPB:submissionForm');
		$app->post('/:id','ControllerLPB:saveSubmissionForm');
		$app->delete('/:id','ControllerLPB:deleteSubmission');
	});
});

$app->group('/simulator',function() use ($app,$authenticate) {
	$app->get('/xml_generator','ControllerSimulator:xmlGenerator');
	$app->post('/xml_generator/setup','ControllerSimulator:setupXMLGenerator');
	$app->post('/xml_generator','ControllerSimulator:generateXML');
});

$app->group('/coupon',function() use ($app) {
	$app->get('/list','ControllerCoupons:list');
	$app->post('/list','ControllerCoupons:listCoupons');
	$app->post('/:id','ControllerCoupons:save');
	$app->delete('/:id','ControllerCoupons:delete');
});

$app->group('/participant',function() use ($app) {
	$app->group('/orders',function() use ($app) {
		$app->get('/','ControllerParticipant:orders');
		$app->post('/','ControllerParticipant:listOrders');
		$app->post('/export','ControllerParticipant:exportOrders');
	});
});

$app->group('/event',function() use ($app) {
	$app->get('/list','ControllerEvent:list');
	$app->post('/list','ControllerEvent:listData');
	$app->get('/sync','ControllerEvent:sync');
	$app->group('/issue_certificates',function() use ($app) {
		$app->get('/','ControllerEvent:certificates');
		$app->post('/','ControllerEvent:bulkIssueCertificates');
		$app->post('/upload','ControllerEvent:tempFileUpload');
	});
});

$app->post('/kiosk',function() use ($app) {
	try {
		$params = $app->request()->post();
		if(!isset($params['email']) || $params['email'] == '' || !isset($params['learning_path']) || $params['learning_path'] == '')
			throw new Exception('Email & Learning Path cannot be blank');
		$oObj = ORM::for_table('kiosk_entries')->create();
		$params['submitted_at'] = date('Y-m-d H:i:s');
		$oObj->set($params);
		$oObj->save();
		$res['success'] = 'Email saved successfully';
	}
	catch(Exception $ex) {
		$res['error'] = $ex->getMessage();
	}
	echo json_encode($res);
	exit();
});

$app->notFound(function () use ($app) {
	$request = $app->request()->getResourceUri();
	if(strpos($request, '/app/') !== false) {
		$app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$app->halt(404,json_encode($response = array(
			'status' => 404,
			'success' => false,
            'error' => 'Request is incorrect',
            'data' => []
        )));
	}
	else
    	$app->render('404.php');
});

$app->get('/',function() use ($app) {
	if(isset($_SESSION['user_id']))
		$app->redirect(HTTP_MAIN_SERVER . 'dashboard');
	else
		$app->redirect(HTTP_MAIN_SERVER . 'login');
});

$app->get('/scorm',function() use ($app) {
	$dirs = glob(DIR_FILES . '/scorm/*', GLOB_ONLYDIR);
	foreach($dirs as $dir) {
		if(!file_exists(str_replace('/scorm/', '/scorm-new/', $dir)))
			mkdir(str_replace('/scorm/', '/scorm-new/', $dir));
		$archives = glob($dir . '/*.zip');
		foreach($archives as $archive) {
			$filename = basename($archive);
			$zip = new ZipArchive;
			$res = $zip->open($archive);
			if ($res === FALSE)
				continue;
			$folderName = str_replace('.zip', '', $filename);
			$folder = $dir . '/' . $folderName;
		  	$zip->extractTo($folder);
		  	$zip->close();
		  	copy($folder . '/scorm/index.htm', $folder . '/index.htm');
		  	$indexContent = file_get_contents($folder . '/index.htm');
		  	file_put_contents($folder . '/index.htm', str_replace('../', '', $indexContent));
		  	$manifestContent = file_get_contents($folder . '/imsmanifest.xml');
		  	file_put_contents($folder . '/imsmanifest.xml', str_replace('scorm/index.htm', 'index.htm', $manifestContent));
		  	$newZip = new ZipArchive();
			$newZip->open(str_replace('/scorm/', '/scorm-new/', $dir) . '/' . $folderName . '-new.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE);
			$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder),RecursiveIteratorIterator::LEAVES_ONLY);
			foreach ($files as $file)
			{
			    if ($file->isDir())
			    	continue;
		        $filePath = $file->getRealPath();
		        $relativePath = substr($filePath, strlen($folder) + 1);
		        $newZip->addFile($filePath, $relativePath);
			}
			$newZip->close();
		}
	}
});

$app->get('/no-permission',function() use ($app) {
	$app->render('permission.php');
});