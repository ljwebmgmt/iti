<?php

class ControllerApi extends BaseController {
	public function learnerLogin() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['user_id']) || $params['user_id'] == '')
				throw new Exception('User identifier is required');
			if(!isset($params['passcode']) || $params['passcode'] == '')
				throw new Exception('Passcode is required');
			$oLearner = ORM::for_table('customer_users')
							->select_many('learner_id','first_name','last_name','email','passcode')
							->where_raw('(learner_id LIKE ? OR user_id LIKE ? OR email = ?)',['%' . $params['user_id'],'%' . $params['user_id'],$params['user_id']])
							->find_one();
			if(!$oLearner)
				throw new Exception('No learner found with the given ID/Email Address');
			if($oLearner->passcode != $params['passcode'])
				throw new Exception('Passcode is incorrect');
			$res = ['user_id' => $oLearner->learner_id,'first_name' => $oLearner->first_name,'last_name' => $oLearner->last_name,'email' => $oLearner->email];
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function learnerProfile() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['user_id']) || $params['user_id'] == '')
				throw new Exception('User identifier is required');
			if(!isset($params['passcode']) || $params['passcode'] == '')
				throw new Exception('Passcode is required');
			$oLearner = ORM::for_table('customer_users')
							->table_alias('u')
							->select_many('u.user_id','u.first_name','u.last_name','u.email','u.joined_at','u.role_type','u.customer_name','u.learner_id','u.company','u.asset')
							->where_raw('(u.learner_id = ? OR u.user_id = ?)',[$params['user_id'],$params['user_id']])
							->where('u.passcode',$params['passcode'])
							->find_one();
			if(!$oLearner)
				throw new Exception('No learner found with the given ID');
			$res['profile'] = $oLearner->as_array();
			$res['certificates'] = ORM::for_table('user_certificates')
									->table_alias('uc')
									->select_many('uc.resource_title','uc.resource_sku','uc.certificate_id','uc.issued_on','uc.expiration_date','uc.pdf_asset')
									->inner_join('customer_users','uc.user = u.email','u')
									->where('u.user_id',$params['user_id'])
									->where_not_equal('uc.resource_title','')
									->order_by_asc('uc.issued_on')
									->find_array();
			$res['trainings'] = ORM::for_table('learner_content_progress')
									->table_alias('lp')
									->select_many_expr('lp.title','lp.percent_completed','lp.view_time','lp.views','lp.license_names',array('start_date' => 'MIN(ls.last_active_date)'))
									->inner_join('customer_users','u.email = lp.email','u')
									->left_outer_join('learner_status_log','ls.email = u.email AND ls.title = lp.title AND ls.status = "started"','ls')
									->where('u.user_id',$params['user_id'])
									->where_not_equal('lp.percent_completed','100%')
									->group_by('lp.id')
									->find_array();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function usersList() {
		$params = $this->request->get();
		$this->getUsers($params,(isset($params['role']) && $params['role'] != '' ? $params['role'] : 'student'));
	}

	public function bulkUserExport() {
		$params = json_decode(file_get_contents('php://input'),true);
		$this->getUsers($params,false);
	}

	public function getUsers($params,$role = false) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('customer_users')
					->table_alias('u')
					->inner_join('customers','c.id = u.customer_id AND c.is_deleted = 0','c')
					->where('c.api_key',$token)
					->where_not_null('u.detail');
			if($role) {
				if($role == 'student')
					$oOrm = $oOrm->where_raw('(u.role IS NULL OR u.role = ?)',[$role]);
				else
					$oOrm = $oOrm->where('u.role',$role);
			}
			if(isset($params['userIds']) && !empty($params['userIds']))
				$oOrm = $oOrm->where_in('u.user_id',$params['userIds']);
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1)	 * 50;
			$iCount = $oCount->count('u.id');
			$aUsers = [];
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->select('u.detail')->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
				foreach ($aRows as $aRow) {
					$aUsers[] = json_decode($aRow['detail'],true);
				}
			}
			$res['users'] = $aUsers;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function userDetail($id) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('customer_users')
					->table_alias('u')
					->select('u.detail')
					->inner_join('customers','c.id = u.customer_id AND c.is_deleted = 0','c')
					->where('c.api_key',$token)
					->where_raw('(u.user_id = ? OR u.email = ? OR u.external_customer_id = ?)',[$id,$id,$id])
					->where_not_null('u.detail')
					->find_one();
			if(!$oOrm)
				throw new Exception('No user found with the given identifier');
			$res = json_decode($oOrm->detail,true);
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function updateUserStatus($id) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['status']) || $params['status'] == '' || !in_array($params['status'], ['active','disabled']))
				throw new Exception('Status parameter is required/invalid');
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('customer_users')
					->table_alias('u')
					->select_many('u.id','u.user_id','u.is_disabled')
					->inner_join('customers','c.id = u.customer_id AND c.is_deleted = 0','c')
					->where('c.api_key',$token)
					->where_raw('(u.user_id = ? OR u.email = ? OR u.external_customer_id = ?)',[$id,$id,$id])
					->where_not_null('u.user_id')
					->find_one();
			if(!$oOrm)
				throw new Exception('No user found with the given identifier');
			if($params['status'] == 'disabled' && $oOrm->is_disabled == 1)
				throw new Exception('User is already disabled');
			if($params['status'] == 'active' && $oOrm->is_disabled == 0)
				throw new Exception('User is already active');
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $oOrm->user_id . '/updateStatus');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('status' => $params['status'])));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				throw new Exception($res['errors'][0]['message']);
			if(!isset($res['status']))
				throw new Exception('An error occurred while processing your request, please try again');
			$oOrm->is_disabled = $res['status'] == 'disabled' ? 1 : 0;
			$oOrm->save();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function certificateLog() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('user_certificates')->table_alias('uc')
					->select_many_expr('cu.first_name','cu.last_name','cu.email','uc.certificate_id',['learning_path' => "IF(uc.resource_type = 'learningPath',uc.resource_title,'')"],['course_name' => "IF(uc.resource_type != 'learningPath',uc.resource_title,'')"],['content_type' => 'uc.resource_type'],'uc.issued_on',array('expiration_date' => 'IF(uc.expiration_date = "0000-00-00","",uc.expiration_date)'),'c.source','uc.pdf_asset',['course_sku' => 'cr.sku'],'cu.user_id')
					->inner_join('customer_users','cu.email = uc.user AND cu.customer_id = uc.customer_id','cu')
					->inner_join('customers','co.id = cu.customer_id AND co.is_deleted = 0','co')
					->left_outer_join('certificates_log','uc.certificate_id = c.certificate_id','c')
					->left_outer_join('courses','cr.id = uc.resource_id','cr')
					->where('co.api_key',$token);
			if(isset($params['startDate']) && $params['startDate'] != '')
				$oOrm = $oOrm->where_gte('uc.issued_on',date('Y-m-d H:i:s',$params['startDate']));
			if(isset($params['endDate']) && $params['endDate'] != '')
				$oOrm = $oOrm->where_lte('uc.issued_on',date('Y-m-d H:i:s',$params['endDate']));
			if(isset($params['sku']) && $params['sku'] != '')
				$oOrm = $oOrm->where('cr.sku',strtolower(trim($params['sku'])));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$oCount = $oCount->select_expr('COUNT(DISTINCT uc.certificate_id)','count')->find_one();
			$iCount = $oCount ? $oCount->count : 0;
			$aRows = [];
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->group_by('uc.certificate_id')->order_by_expr('uc.issued_on,cu.first_name,cu.last_name')->limit(50)->find_array();

				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['certificates'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function validateToken($token) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$oOrm = ORM::for_table('customers')->select_many('name','panorama_name','email')->table_alias('c')
					->where('c.is_deleted',0)
					->where('c.api_key',$token)
					->find_one();
			if(!$oOrm)
				throw new Exception('Failed to validate token');
			$res = $oOrm->as_array();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function contentActions() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('content_actions_log')->table_alias('c')
					->select_many_expr('c.learner_email','c.content_type','c.content_title','c.type','c.source','c.license_number','c.action_at')
					->inner_join('customer_users','cu.email = c.learner_email','cu')
					->inner_join('customers','co.id = cu.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			if(isset($params['startDate']) && $params['startDate'] != '')
				$oOrm = $oOrm->where_gte('c.action_at',date('Y-m-d H:i:s',$params['startDate']));
			else
				$oOrm = $oOrm->where_gte('c.action_at',date('Y-m-01 00:00:00'));
			if(isset($params['endDate']) && $params['endDate'] != '')
				$oOrm = $oOrm->where_lte('c.action_at',date('Y-m-d H:i:s',$params['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('c.id');
			$aRows = [];
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['actions'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function assesmentResults() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('assesment_results_overview')
					->table_alias('a')
					->select_many_expr('a.assesment_id','a.attempt_id','a.first_name','a.last_name','a.email','a.course_id','a.course_title','c.sku','a.assesment_type','a.page_title','a.grade','a.status','a.time_elapsed','a.created_at','a.updated_at',array('passed' => 'IF(a.passed = 1,"Yes","No")'))
					->inner_join('customer_users','cu.email = a.email','cu')
					->inner_join('customers','co.id = cu.customer_id AND co.is_deleted = 0','co')
					->left_outer_join('courses',array('c.id','=','a.course_id'),'c')
					->where('co.api_key',$token)
					->order_by_expr('IFNULL(a.updated_at,a.created_at) DESC')
					->order_by_asc('a.attempt_id');
			$startDate = isset($params['startDate']) && $params['startDate'] != '' ? date('Y-m-d H:i:s',$params['startDate']) : date('Y-m-01 00:00:00');
			$oOrm = $oOrm->where_raw('(IFNULL(a.updated_at,a.created_at) >= ?)',[$startDate]);
			if(isset($params['endDate']) && $params['endDate'] != '')
				$oOrm = $oOrm->where_raw('(IFNULL(a.updated_at,a.created_at) <= ?)',[date('Y-m-d H:i:s',$params['endDate'])]);
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 10;
			$iCount = $oCount->count('a.id');
			$aRows = [];
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(10)->find_array();
				if($iCount > ($offset + 10)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['attempts'] = [];
			$bAnswers = !isset($params['no_answers']) || $params['no_answers'] == 0;
			foreach ($aRows as $aRow) {
				$attempt = array('id' => $aRow['attempt_id'],'course' => array('id' => $aRow['course_id'],'title' => $aRow['course_title'],'sku' => $aRow['sku']),'createdAt' => date(DATE_ATOM,strtotime($aRow['created_at'])),'updatedAt' => date(DATE_ATOM,strtotime($aRow['updated_at'])),'grade' => $aRow['grade'],'passed' => $aRow['passed'],'status' => $aRow['status'],'timeElapsedInSeconds' => $aRow['time_elpased'],'assesment' => array('id' => $aRow['assesment_id'],'type' => $aRow['assesment_type'],'title' => $daaRowta['page_title']),'user' => array('email' => $aRow['email'],'firstName' => $aRow['first_name'],'lastName' => $aRow['last_name']));
				if($bAnswers)
					$attempt['answers'] = ORM::for_table('assesment_questions')->select_many_expr('question','answer',array('correct' => 'IF(correct = 1,"Yes","No")'))->where('attempt_id',$aRow['attempt_id'])->find_array();
				$res['attempts'][] = $attempt;
			}
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function awardDetails() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('awards')->table_alias('a')
					->select_many_expr('a.company_id','a.resource_title','a.resource_type','a.resource_sku','a.resource_id','a.amount','a.award_amount','a.award_type_label','a.award_when','a.user','a.timestamp')
					->inner_join('customer_users','cu.email = a.user','cu')
					->inner_join('customers','co.id = cu.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			$startDate = isset($params['startDate']) && $params['startDate'] != '' ? date('Y-m-d H:i:s',$params['startDate']) : date('Y-m-01 00:00:00');
			$oOrm = $oOrm->where_gte('a.timestamp',$startDate);
			if(isset($params['endDate']) && $params['endDate'] != '')
				$oOrm = $oOrm->where_lte('a.timestamp',date('Y-m-d H:i:s',$params['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('a.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['awards'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function contentUsage() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('content_usage')->table_alias('c')->select_many_expr('c.title','c.content_type','c.source','c.author','c.license','c.total_content_views','c.total_content_completions')
					->inner_join('customers','co.id = c.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token)
					->where_not_equal('c.title','');
			if(isset($params['startDate']) && $params['startDate'] != '')
				$oOrm = $oOrm->where_gte('c.created_at',date('Y-m-d H:i:s',$params['startDate']));
			if(isset($params['endDate']) && $params['endDate'] != '')
				$oOrm = $oOrm->where_lte('c.created_at',date('Y-m-d H:i:s',$params['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('c.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['content'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function learnerProgress() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('learner_content_progress')->table_alias('l')
					->select_many_expr('l.last_name','l.first_name','l.email','l.title','l.percent_completed','l.view_time','l.views','l.license_names')
					->inner_join('customers','co.id = l.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('l.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['learners'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function learnerLog() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('learner_log')->table_alias('l')
					->select_many_expr('l.last_name','l.first_name','l.email','l.last_active_date_time','l.license_name','l.started_count','l.completed_count')
					->inner_join('customers','co.id = l.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			if(isset($oObj['startDate']) && $oObj['startDate'] != '')
				$oOrm = $oOrm->where_gte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['startDate']));
			if(isset($oObj['endDate']) && $oObj['endDate'] != '')
				$oOrm = $oOrm->where_lte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('l.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['learners'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function learnerStatusLog() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('learner_status_log')->table_alias('l')
					->select_many_expr('l.last_name','l.first_name','l.email','l.content_type','l.title','l.status','l.views','l.last_active_date')
					->inner_join('customers','co.id = l.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			$startDate = isset($params['startDate']) && $params['startDate'] != '' ? date('Y-m-d H:i:s',$params['startDate']) : date('Y-m-01 00:00:00');
			$oOrm = $oOrm->where_gte('l.last_active_date',$startDate);
			if(isset($oObj['endDate']) && $oObj['endDate'] != '')
				$oOrm = $oOrm->where_lte('l.last_active_date',date('Y-m-d',$oObj['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('l.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['learners'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function learnerUsageOverview() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('learner_log')->table_alias('l')
					->select_many_expr('l.last_name','l.first_name','l.email','l.last_active_date_time','l.total_views','l.completed_count')
					->inner_join('customers','co.id = l.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			if(isset($oObj['startDate']) && $oObj['startDate'] != '')
				$oOrm = $oOrm->where_gte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['startDate']));
			if(isset($oObj['endDate']) && $oObj['endDate'] != '')
				$oOrm = $oOrm->where_lte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('l.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['learners'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function learnerPathActionsLog() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('learning_path_actions_log')->table_alias('l')
					->select_many_expr('l.email','l.learning_path','l.milestone','l.license_id','l.type','l.source','l.timestamp')
					->inner_join('customers','co.id = l.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			if(isset($oObj['startDate']) && $oObj['startDate'] != '')
				$oOrm = $oOrm->where_gte('l.timestamp',date('Y-m-d H:i:s',$oObj['startDate']));
			if(isset($oObj['endDate']) && $oObj['endDate'] != '')
				$oOrm = $oOrm->where_lte('l.timestamp',date('Y-m-d H:i:s',$oObj['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('l.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['learners'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function testimonialsLog() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		try {
			$res = array();
			$params = $this->request->get();
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('testimonial_log')->table_alias('t')
					->select_many_expr('t.first_name','t.last_name','t.email','t.content_group','t.timestamp','t.rating','t.approved','t.body')
					->inner_join('customers','co.id = t.customer_id AND co.is_deleted = 0','co')
					->where('co.api_key',$token);
			if(isset($oObj['startDate']) && $oObj['startDate'] != '')
				$oOrm = $oOrm->where_gte('t.timestamp',date('Y-m-d H:i:s',$oObj['startDate']));
			if(isset($oObj['endDate']) && $oObj['endDate'] != '')
				$oOrm = $oOrm->where_lte('t.timestamp',date('Y-m-d H:i:s',$oObj['endDate']));
			$page = 1;
			if(isset($params['cursor']) && $params['cursor'] != '') {
				$page = base64_decode($params['cursor']);
				if(!is_numeric($page))
					$page = 1;
			}
			$oCount = clone $oOrm;
			$offset = ($page - 1) * 50;
			$iCount = $oCount->count('t.id');
			$res['totalCount'] = $iCount;
			$res['pageInfo'] = ['cursor' => null,'hasMore' => false];
			$aRows = [];
			if($iCount > 0 && $offset < $iCount) {
				if($offset > 0)
					$oOrm = $oOrm->offset($offset);
				$aRows = $oOrm->limit(50)->find_array();
				if($iCount > ($offset + 50)) {
					$res['pageInfo']['cursor'] = rtrim(base64_encode(($page + 1)),'=');
					$res['pageInfo']['hasMore'] = true;
				}
			}
			$res['testimonials'] = $aRows;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function certifyUser() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			$requiredFields = ['id','resourceType','resourceId'];
			foreach ($required as $field) {
				if(!isset($params[$field]) || $params[$field] == '')
					throw new Exception(ucfirst($field) . ' is required');
			}
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oCustomer = ORM::for_table('customers')->where('api_key',$token)->where_not_null('customer_id')->find_one();
			if(!$oCustomer)
				throw new Exception('API key does not match with any panorama');
			$oUser = ORM::for_table('customer_users')->where_raw('(user_id = ? OR external_customer_id = ? OR email = ?)',[$params['id'],$params['id'],$params['id']])->find_one();
			if(!$oUser || $oUser->customer_id == 0)
				throw new Exception('No matching User ID found');
			if($oCustomer->id != $oUser->customer_id)
				throw new Exception('Unable to authenticate the request due to an invalid bearer token');
			$code = 500;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $oUser->user_id . '/certify');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				throw new Exception($res['errors'][0]['message']);
			if(!isset($res['id']))
				throw new Exception('An error occurred while processing your request, please try again');
			$oObj = ORM::for_table('user_certificates')->where('certificate_id',$res['id'])->find_one();
			if(!$oObj) {
				$oObj = ORM::for_table('user_certificates')->create();
				$oObj->certificate_id = $res['id'];
				$oObj->updated_at = date('Y-m-d H:i:s');
				$oObj->customer_id = $oCustomer->id;
			}
			$fields = ['pdf_asset' => 'pdfAsset','resource_id' => 'resourceId','issued_on' => 'issuedAt','expiration_date' => 'expirationDate','resource_type' => 'resourceType'];
			foreach ($fields as $col => $field) {
				if(isset($res[$field])) {
					$val = $res[$field];
					if($field == 'issuedAt' || $field == 'expirationDate')
						$val = date('Y-m-d',strtotime($val));
					$oObj->{$col} = $val;
				}
			}
			$oObj->user = $oUser->email;
			$oObj->save();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode(array('status' => 200,'success' => true,'error' => '','data' => $res));
	}

	public function lpb() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$inputs = json_decode(file_get_contents('php://input'),true);
			$params = [];
			foreach ($inputs as $field => $arr) {
				if(!is_array($arr)) {
					$params[$field] = $arr;
					continue;
				}
				$inputValue = [];
				if(empty($arr) || !isset($arr['value']) || empty($arr['value']))
					continue;
				if(is_array($arr['value'])) {
					foreach ($arr['value'] as $row) {
						$inputValue[] = $row['value'];
					}
					$inputValue = implode(',', $inputValue);
				}
				else
					$inputValue = $arr['value'];
				$params[$field] = $inputValue;
			}
			$requiredFields = ['full_name','company_name','email','phone_number'];
			foreach ($required as $field) {
				if(!isset($params[$field]) || $params[$field] == '')
					throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
			}
			$oOrm = ORM::for_table('lpb_customers')->where('email',$params['email'])->find_one();
			if(!$oOrm) {
				$oOrm = ORM::for_table('lpb_customers')->create();
				$params['created_at'] = date('Y-m-d H:i:s');
			}
			else
				$params['updated_at'] = date('Y-m-d H:i:s');
			$oOrm->set($params);
			$oOrm->save();
			$res['url'] = HTTP_MAIN_SERVER . '/course/lpb?id=' . $oOrm->id() . '&titles=' . $params['title_id'];
		}
		catch(Exception $ex) {
			$response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function lpbItineraries() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			$oOrm = ORM::for_table('lpb_customers')->where('email',$params['email'])->find_one();
			if(!$oOrm)
				throw new Exception('No itineraries found for this email address');
			$res['url'] = HTTP_MAIN_SERVER . 'lpb/submission/all?customer_id=' . $oOrm->id();
			$res['add_url'] = HTTP_MAIN_SERVER . '/course/lpb?id=' . $oOrm->id();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function resetPasscode() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['identifier']) || $params['identifier'] == '')
				throw new Exception('User identifier is required');
			$oLearner = ORM::for_table('customer_users')
							->where_raw('(learner_id LIKE ? OR user_id LIKE ? OR email = ?)',['%' . $params['identifier'],'%' . $params['identifier'],$params['identifier']])
							->find_one();
			if(!$oLearner)
				throw new Exception('No learner found with the given User ID/Email Address');
			$passcode = substr(md5(uniqid(rand(), true)),0,6);
			$oLearner->passcode = $passcode;
			$oLearner->save();
			$view = $this->app->view();
            $view->setData(['name' => trim($oLearner->first_name . ' ' . $oLearner->last_name),'passcode' => $passcode]);
            $html = $view->fetch('user/email/reset_passcode.php');
            sendEmail('Transcript Portal Passcode Reset',$html,[$oLearner->email]);
            $this->updateUserPasscode(($oLearner->learner_id != '' ? $oLearner->learner_id : $oLearner->user_id),$oLearner->email,$passcode);
			$res['success'] = true;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function changePasscode() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['email']) || $params['email'] == '')
				throw new Exception('Email is required');
			$oLearner = ORM::for_table('customer_users')->where('email',$params['email'])->find_one();
			if(!$oLearner)
				throw new Exception('No learner found with the given Email Address');
            if($oLearner->passcode != $params['current_password'])
                throw new Exception('Current passcode is incorrect');
            if(strlen($params['new_password']) != 6)
                throw new Exception('Passcode should be 6 characters long');
			$oLearner->passcode = $params['new_password'];
			$oLearner->save();
            $this->updateUserPasscode(($oLearner->learner_id != '' ? $oLearner->learner_id : $oLearner->user_id),$oLearner->email,$params['new_password']);
			$res['success'] = true;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function updateUserPasscode($userId,$email,$passcode) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $userId);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => $email, 'ref7' => $passcode]));
		$res = json_decode(curl_exec($ch),true);
		curl_close($ch);
	}

	public function lpbHome() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			$view = $this->app->view();
			$view->setData(['aTitles' => CHtml::listData(ORM::for_table('job_titles')->select_many('id','title','description','image','category_ids')->where_raw('(status = ? OR status = ?)',['default','approved'])->order_by_asc('title')->find_array(),'id',function($row) { return $row; }),'aTypes' => CHtml::listData(ORM::for_table('job_title_categories')->table_alias('c')->select_many_expr('c.id','c.title',['count' => 'COUNT(DISTINCT j.id)'],['title_ids' => 'GROUP_CONCAT(DISTINCT j.id)'])->left_outer_join('job_titles','FIND_IN_SET(c.id,j.category_ids)','j')->where('c.is_deleted',0)->group_by('c.id')->order_by_asc('c.sort_order')->find_array(),'id',function($row) { return $row; }),'email' => (isset($params['email']) ? $params['email'] : ''),'no_layout' => true]);
			$res['html'] = $view->fetch('lpb/home.php');
			$res['success'] = true;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function jobTitleDetail() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			$meta = ORM::for_table('course_meta_fields')->select('id')->where('slug','duration')->find_one();
			$oTitle = ORM::for_table('job_titles')->table_alias('jt')->select_many_expr('jt.*',['num_courses' => 'COUNT(DISTINCT cj.course_id)'],['duration' => 'SUM(IFNULL(cm.meta_value,0))'],['customer' => 'CONCAT(c.full_name," - ",c.company_name)'],['course_publishers' => 'GROUP_CONCAT(DISTINCT co.publisher)'],['types' => 'GROUP_CONCAT(DISTINCT jc.title)'])
						->left_outer_join('job_title_categories','FIND_IN_SET(jc.id,jt.category_ids) AND jc.is_deleted = 0','jc')
                        ->left_outer_join('courses_job_title_associations','cj.title_id = jt.id AND cj.course_id IS NOT NULL','cj')
                        ->left_outer_join('courses','co.id = cj.course_id','co')
                        ->left_outer_join('course_meta_fields_values','cm.course_id = cj.course_id AND cm.meta_field = ' . $meta->id,'cm')
                        ->left_outer_join('lpb_customers','c.id = jt.customer_id','c')
                        ->where('jt.id',$params['titleId'])->group_by('jt.id')->find_one();
            if(!$oTitle)
            	throw new Exception('An error occurred while processing your request');
            $aCourses = ORM::for_table('courses')->table_alias('c')
            				->select_many('c.id','c.title','c.description','c.url','c.image','c.course_type')
            				->inner_join('courses_job_title_associations','cj.course_id = c.id','cj')
            				->where('cj.title_id',$params['titleId'])
            				->order_by_asc('cj.order')
            				->find_array();
			$view = $this->app->view();
			$view->setData(['title' => $oTitle->as_array(),'courses' => $aCourses,'no_layout' => true]);
			$res['html'] = $view->fetch('lpb/title_detail.php');
			$res['success'] = true;
		}
		catch(Exception $ex) {
			$response = array(
				'status' => 403,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

	public function checkEmailLPB() {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			$oOrm = ORM::for_table('lpb_customers')->where('email',$params['email'])->find_one();
			if(!$oOrm)
				throw new Exception('Email does not exist');
			$res['url'] = HTTP_MAIN_SERVER . '/course/lpb?id=' . $oOrm->id() . '&titles=' . $params['title_id'];
			$res['submission_url'] = HTTP_MAIN_SERVER . 'lpb/submission/all?customer_id=' . $oOrm->id();
			$res['add_url'] = HTTP_MAIN_SERVER . '/course/lpb?id=' . $oOrm->id();
		}
		catch(Exception $ex) {
			$response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
		}
		echo json_encode($res);
	}

    public function makeDualRole($id) {
    	$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
        $res = array();
        $code = 403;
        try {
			$params = json_decode(file_get_contents('php://input'),true);
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
            $oOrm = ORM::for_table('customer_users')
					->table_alias('u')
					->inner_join('customers','c.id = u.customer_id AND c.is_deleted = 0','c')
					->where('c.api_key',$token)
					->where('u.user_id',$id)
					->find_one();
            if(!$oOrm)
                throw new Exception('An error occurred while processing your request.');
            if($params['role'] == '')
                throw new Exception('Role not selected');
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $id . '/makeDualRole');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['role' => $params['role']]));
            $res = json_decode(curl_exec($ch),true);
            curl_close($ch);
        }
        catch(Exception $ex) {
            $response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
        }
        echo json_encode($res);
    }

    public function resetCourseProgress() {
    	$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
        $res = array();
        $code = 403;
        try {
			$params = $this->request->post();
			if(!isset($params['course_slug']) || $params['course_slug'] == '')
				throw new Exception('Course ID parameter missing.');
			if(!isset($params['user_id']) || $params['user_id'] == '')
				throw new Exception('Learner ID parameter missing.');
            $oOrm = ORM::for_table('customer_users')->table_alias('u')->inner_join('customers','c.id = u.customer_id AND c.is_deleted = 0','c')->where('u.user_id',$params['user_id'])->find_one();
            if(!$oOrm)
                throw new Exception('Learner account not found.');
            $oCourse = ORM::for_table('courses')->where('slug',$params['course_slug'])->find_one();
            if(!$oCourse)
            	throw new Exception('Course/Learning Path not found');
            $bLearningPath = strtolower($oCourse['course_type']) == 'learning path';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $params['user_id'] . '/' . (!$bLearningPath ? 'resetProgress' : '
            	resetLearningPathProgress'));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([(!$bLearningPath ? 'courseId' : 'learningPathId') => $oCourse['id'],'revokeAccess' => false,'resetProgress' => true]));
            $res = json_decode(curl_exec($ch),true);
            curl_close($ch);
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $response = array(
				'status' => $code,
				'success' => false,
                'error' => $ex->getMessage(),
                'data' => []
            );
			$this->app->halt($code,json_encode($response));
        }
        echo json_encode($res);
    }
}