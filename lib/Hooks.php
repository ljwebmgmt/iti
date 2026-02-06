<?php

/**
 * Add Validation script
 */
$app->hook('add.validation.script', function($mModel) use ($app) {
	$aData = $app->view()->getData();
	$aData['aScript'][] = 'assets/js/jquery.validate.min.js';
	$aRules = array();
	if (is_array($mModel)) {
		$aModelRules = array();
		foreach ($mModel as $oModel) {
			$aRule = $oModel->getRules();
			$aModelRules = array_merge($aModelRules, $aRule['rules']);
		}
		$aRules['rules'] = $aModelRules;
		
	} else {
		$aRules = $mModel->getRules();
	}
	$aData['aInlineScript'][] = '$(document.forms[0]).validate(' . json_encode($aRules) . ');';
	$app->view()->appendData($aData);
});

/**
 * Slim internal before route run hook
 * Check session
 */
$app->hook('slim.before.router', function() use ($app) {
	if($app->request()->isAjax() === false){
		$req = $app->request();
		$request = $req->getResourceUri();
		$aIgnoreMain = array('/','/login','/logout','/forgot_password','/user/password','/no-permission','/configuration/thumbnails','/kiosk','/course/lpb','/lpb/submission/all','/scorm','/lpb/submission/courses');
		$cronIgnores = array('/client_users','/content_actions','/certificate_log','/assessment_result');
		$ignoreGroups = array('assets','search','/cron/','/hooks/','/api/v1/');
		$bIgnore = false;
		foreach ($ignoreGroups as $group) {
			if(strpos($request, $group) !== FALSE) {
				$bIgnore = true;
				break;
			}
		}
		$routeParts = array_filter(explode('/', $request));
		$lastPart = end($routeParts);
		if(is_numeric($lastPart) || $lastPart == 'export' || isGUID($lastPart)) {
			array_pop($routeParts);
			$request = '/' . implode('/', $routeParts);
		}
		if(!$bIgnore && !in_array($request,$aIgnoreMain) && !in_array($request,$cronIgnores)) {
			if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '') {
				if($request != "/" && $request != "/login" && $request != "")
					$_SESSION['redirect_url'] = $req->getResourceUri() . getQueryString();
				$app->redirect(HTTP_MAIN_SERVER . 'login');
			}
			if(!isset($_SESSION['permissions']) || !isset($_SESSION['permissions'][$request]) || $_SESSION['permissions'][$request] == 0) {
				$app->redirect(HTTP_MAIN_SERVER . 'no-permission');
			}
			$result = false;
			if(isset($_SESSION['user_id']))
				User::attendance($_SESSION['user_id']);
		}
	}
});
/**
 * Slim internal before route dispatch hook
 * Initiating variables
 */
$app->hook('slim.before.dispatch', function() use ($app) {
	$aData['aScript'] = array();
	$aData['aCSS'] = array();
	$aData['aInlineScript'] = array();
	$aData['aVarScript'] = array();
	$aData['header_title'] = '';

	$request_url = $app->request()->getResourceUri();
	if (preg_match('/\/[\d]+/', $request_url)) {
		$request_url = preg_replace('/\/[\d]+/', '', $request_url);
	}

	$app->request_url = $request_url;
	$app->view()->appendData($aData);
});

/**
 * Slim internal after route dispatch hook
 */
$app->hook('slim.before.view', function() use ($app) {
	$aData = $app->view()->getData();
	$aData['request_url'] = $app->request_url;	
	$aData['aVarScript'][] = 'var request_url = "' . $app->request_url . '";';
	if ($app->request()->get('no-layout', '') != '' || $app->request()->isAjax()) {
		$aData['layout'] = false;
	}
	else if(isset($_SESSION['user_id']))
		$aData['has_edit_permission'] = isset($_SESSION['permissions'][$app->request_url]) && $_SESSION['permissions'][$app->request_url] == 2;
	if(isset($_GET['iframe']) && $_GET['iframe'] == 1)
		$aData['iframe'] = true;
	if(isset($_SESSION['panoramas']) && !empty($_SESSION['panoramas']))
		$aData['aUserPanoramas'] = CHtml::listData(ORM::for_table('customers')->select_many('id','name')->where_in('id',$_SESSION['panoramas'])->where('is_deleted',0)->find_array(),'id','name');
	$app->view()->appendData($aData);
});


$app->hook('slim.after.router', function() use ($app) {
	$req = $app->request();
	if(strpos($req->getResourceUri(), '/app/') === false)
		return;
	$app->response->headers->set('Content-Type', 'application/json');
	$body = ob_get_clean();
	$body = json_decode($body,true);
	$success = $app->response->isOk() ? true : false;
	if(isset($body['success'])) {
		$success = $body['success'];
		unset($body['success']);
	}
	$error = '';
	if(isset($body['error'])) {
		$error = $body['error'];
		unset($body['error']);
	}
	$response = array('status' => $app->response->getStatus(),'success' => $success,'error' => $error,'data' => $body);
	echo json_encode($response);
});


/**
 * Authentication callback
 */
$authenticate = function ($app, $bRedirect = true) {

	return function () use ($app, $bRedirect) {
		$req = $app->request();
		$request = $req->getResourceUri();
		try {
			if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '') {
				throw new Exception('Login Required', 1);
			}

			$result = false;
		} catch (Exception $ex) {
			if (!$bRedirect) {
				$app->stop();
			} else {
				$app->flash('error', $ex->getMessage());
				$app->flashNow('error', $ex->getMessage());
				if ($ex->getCode() == 1) {
					if($request != "/" && $request != "/login" && $request != "")
						$_SESSION['redirect_url'] = $request.getQueryString();
					$app->redirect(HTTP_MAIN_SERVER . 'login');
				} else {
					$app->redirect(HTTP_MAIN_SERVER . 'permission');
				}
			}
		}
	};
};


/**
 * App Authentication callback
 */
$app_authenticate = function ($app) {
	return function () use ($app) {
		$req = $app->request();
		try {
			$token = trim(str_replace('Bearer', '', $req->headers()->get('Authorization')));		
			$oOrm = ORM::for_table('customers')->where('api_key',$token)->find_one();
			if(!$oOrm)
				throw new Exception('');
		} catch (Exception $ex) {
			$app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => 'Unable to authenticate the request due to an invalid bearer token',
                'data' => []
            );
			$app->halt(403,json_encode($response));
		}
	};
};

$lpb_authenticate = function ($app) {
	return function () use ($app) {
		$req = $app->request();
		try {
			$token = trim(str_replace('Bearer', '', $req->headers()->get('Authorization')));		
			$oOrm = ORM::for_table('setting')->where('group','learning_path_builder')->where('key','api_key')->find_one();
			if(!$oOrm || $oOrm->value != $token)
				throw new Exception('');
		} catch (Exception $ex) {
			$app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => 'Unable to authenticate the request due to an invalid bearer token',
                'data' => []
            );
			$app->halt(403,json_encode($response));
		}
	};
};
?>