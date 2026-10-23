<?php

class ControllerJobs extends BaseController {

	public function index() {
		$oJobs = Model::factory('CustomerReport')->where('is_deleted',0)->where_not_equal('delivery_type','web_api')->where_lte('run_date',date('Y-m-d'))->where_lte('time',date('H:i'))->find_many();	
		$dateTypes = array('daily' => 'day','weekly' => 'week','monthly' => 'month');
		foreach ($oJobs as $oJob) {
			$error = $this->triggerJob($oJob->id,$oJob->report);
			if($error == '') {
				$oJob->run_date = date('Y-m-d',strtotime('+1 ' . $dateTypes[$oJob->frequency]));
            	$oJob->save();
			}
        	$oOrm = Model::factory('ReportRun')->create();
			$oOrm->setFields(array('customer_id' => $oJob->customer_id,'report_id' => $oJob->id,'type' => $oJob->report,'created_at' => date('Y-m-d H:i:s'),'success' => ($error == '' ? 1 : 0),'error_message' => $error));
			$oOrm->save();
		}
	}

	public function triggerJob($id,$type,$bReturn = false,$apiParams = []) {
		$oOrm = ORM::for_table('customer_reports')->table_alias('r')
					->inner_join($type . '_filters','r.id = f.report_id','f')
					->where('r.id',$id)
					->find_one();
		if(!$oOrm)
			return ($bReturn ? false : 'An error occurred in fetching report configuration');
		$oOrm = $oOrm->as_array();
		if(!empty($apiParams))
			$oOrm = array_merge($oOrm,$apiParams);
		$func = str_replace('_', '', lcfirst(ucwords($type, '_'))) . 'Job';
		return $this->{$func}($oOrm,$bReturn);
	}

	public function contentActionsJob($oObj,$bReturn) {
		$oOrm = ORM::for_table('content_actions_log')->table_alias('c')
					->select_many_expr('c.learner_email','c.content_type','c.content_title','c.type','c.source','c.license_number','c.action_at')
					->left_outer_join('customer_users','cu.email = c.learner_email','cu')
					->where('c.customer_id',$oObj['customer_id']);
		$filters = array('content' => 'c.content_title','content_type' => 'c.content_type','type' => 'c.type','source' => 'c.source','learner' => 'c.learner_email','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $field) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($field,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('c.action_at',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('c.action_at',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('c.action_at',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array('Learner Email','Content Type','Content Title','Type','Source','License Number','Action At');
		$file = $this->$func($aData,$cols,$filename);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function certificateLogJob($oObj,$bReturn) {
		$oOrm = ORM::for_table('certificates_log')->table_alias('c')
					->select_many_expr('c.first_name','c.last_name','c.email','c.certificate_id','c.learning_path','c.course_name','c.content_type','c.issued_on',array('expiration_date' => 'IF(c.expiration_date = "0000-00-00","",c.expiration_date)'),'c.source','uc.pdf_asset')
					->left_outer_join('customer_users','cu.email = c.email','cu')
					->left_outer_join('user_certificates','uc.certificate_id = c.certificate_id','uc')
					->where('c.customer_id',$oObj['customer_id']);
		$filters = array('content_type' => 'c.content_type','source' => 'c.source','course' => 'c.course_name','learning_path' => 'c.learning_path','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $field) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($field,explode(',',$oObj[$filter]));
		}
		$dateFilters = array('issue' => 'issued_on','expiration' => 'expiration_date');
		foreach ($dateFilters as $filter => $field) {
			if($oObj[$filter . '_date'] == '')
				continue;
			if($oObj[$filter . '_date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj[$filter . '_num_days'] != '' ? $oObj[$filter . '_num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj[$filter . '_date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if($field == 'issued_on' && isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('c.' . $field,$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('c.added_on',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('c.added_on',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array('First Name','Last Name','Email','Certificate ID','Learning Path','Course Name','Content Type','Issued On','Expiration Date','Source','PDF Asset');
		$file = $this->$func($aData,$cols,$filename);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function assesmentResultsJob($oObj,$bReturn) {
		$oOrm = ORM::for_table('assesment_results_overview')
				->table_alias('a')
				->select_many_expr('a.*',array('passed' => 'IF(a.passed = 1,"Yes","No")'),array('correct' => 'IF(aq.correct = 1,"Yes","No")'),'aq.question','aq.answer','c.sku')
				->left_outer_join('assesment_questions',array('aq.attempt_id','=','a.attempt_id'),'aq')
				->left_outer_join('courses',array('c.id','=','a.course_id'),'c')
				->left_outer_join('customer_users','cu.email = a.email','cu')
				->where('a.customer_id',$oObj['customer_id'])
				->order_by_expr('IFNULL(a.updated_at,a.created_at) DESC')
				->order_by_asc('a.attempt_id');
		$filters = array('page' => 'a.page_title','course' => 'a.course_id','learner' => 'a.email','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $field) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($field,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_raw('(IFNULL(a.updated_at,a.created_at) >= ?)',[$date]);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_raw('(IFNULL(a.updated_at,a.created_at) >= ?)',[date('Y-m-d H:i:s',$oObj['startDate'])]);
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_raw('(IFNULL(a.updated_at,a.created_at) <= ?)',[date('Y-m-d H:i:s',$oObj['endDate'])]);
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = 'assesment_results_overview_' . $oObj['customer_id'] . '_' . date('YmdHis');
		if($oObj['file_type'] == 'json')
			$file = $this->assesmentResultJson($aData,$filename);
		else {
			$aRows = [];
			$fields = array('assesment_id','attempt_id','first_name','last_name','email','course_id','course_title','sku','assesment_type','page_title','passed','grade','status','time_elapsed','created_at','updated_at');
			$questionFields = array('question','answer','correct');
			$attemptId = '';
			foreach ($aData as $data) {
				$row = [];
				foreach ($fields as $field) {
					$row[] = ($data['attempt_id'] != $attemptId ? $data[$field] : '');
				}
				foreach ($questionFields as $field)
					$row[] = $data[$field];
				$aRows[] = $row;
				$attemptId = $data['attempt_id'];
			}
			$func = 'saveTo' . strtoupper($oObj['file_type']);
			$cols = array('Assesment ID','Attempt ID','First Name','Last Name','Email','Course ID','Course Title','Course SKU','Assesment Type','Title','Passed','Grade','Status','Time Elapsed (Seconds)','Created At','Updated At','Question','Answer','Correct');
			$file = $this->$func($aRows,$cols,$filename,9);
		}
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function assesmentResultJson($aData,$name) {
		$aRows = [];
		foreach ($aData as $data) {
			if(!isset($aRows[$data['attempt_id']]))
				$aRows[$data['attempt_id']] = array('id' => $data['attempt_id'],'course' => array('id' => $data['course_id'],'title' => $data['course_title'],'sku' => $data['sku']),'createdAt' => date(DATE_ATOM,strtotime($data['created_at'])),'updatedAt' => date(DATE_ATOM,strtotime($data['updated_at'])),'grade' => $data['grade'],'passed' => $data['passed'],'answers' => [],'status' => $data['status'],'timeElapsedInSeconds' => $data['time_elpased'],'assesment' => array('id' => $data['assesment_id'],'type' => $data['assesment_type'],'title' => $data['page_title']),'user' => array('email' => $data['email'],'firstName' => $data['first_name'],'lastName' => $data['last_name']));
			$aRows[$data['attempt_id']]['answers'][] = array('question' => $data['question'],'answer' => $data['answer'],'correct' => $data['correct']);
		}
		return $this->saveToJSON(array_values($aRows),array(),$name);
	}

	public function awardsJob($oObj,$bReturn) {
		$fields = array('company_id','resource_title','resource_type','resource_sku','resource_id','amount','award_amount','award_type_label','award_when','user','timestamp');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = $field;
		}
		$oOrm = ORM::for_table('awards')->table_alias('a')
					->select_many_expr($cols)
					->left_outer_join('customer_users','cu.email = a.user','cu')
					->where('a.customer_id',$oObj['customer_id']);
		$filters = array('award_type' => 'a.award_type_label','learner' => 'a.user','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $field) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($field,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('a.timestamp',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('a.timestamp',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('a.timestamp',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function contentUsageJob($oObj,$bReturn) {
		$fields = array('title','content_type','panorama_name','source','author','license','total_content_views','total_content_completions');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = strpos($field, 'total') === false ? $field : 'SUM(' . $field . ')';
		}
		$oOrm = ORM::for_table('content_usage')->select_many_expr($cols)->where('customer_id',$oObj['customer_id']);
		$filters = array('content_type','license');
		foreach ($filters as $filter) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($filter,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('created_at',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('created_at',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('created_at',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->group_by_expr('title,content_type')->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function learnerContentProgressJob($oObj,$bReturn) {
		$fields = array('last_name','first_name','email','title','percent_completed','view_time','views','license_names');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 'l.' . $field;
		}
		$oOrm = ORM::for_table('learner_content_progress')->table_alias('l')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','l.email'),'cu')
					->where('l.customer_id',$oObj['customer_id']);
		$filters = array('content' => 'l.title','license' => 'l.license_names','learner' => 'l.email','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$vals = explode(',',$oObj[$filter]);
			if($filter != 'license')
				$oOrm = $oOrm->where_in($column,$vals);
			else {
				$aLikes = [];
				foreach ($vals as $val)
					$aLikes[] = $column . ' LIKE "%' . $val . '%"';
				$oOrm = $oOrm->where_raw('(' . implode(' OR ', $aLikes) . ')');
			}
		}
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function learnerLogJob($oObj,$bReturn) {
		$fields = array('last_name','first_name','email','last_active_date_time','license_name','started_count','completed_count');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 'l.' . $field;
		}
		$oOrm = ORM::for_table('learner_log')->table_alias('l')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','l.email'),'cu')
					->where('l.customer_id',$oObj['customer_id']);
		$filters = array('license' => 'l.license_name','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($column,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('l.last_active_date_time',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function learnerStatusLogJob($oObj,$bReturn) {
		$fields = array('last_name','first_name','email','content_type','title','status','client_name','views','last_active_date');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 'l.' . $field;
		}
		$oOrm = ORM::for_table('learner_status_log')->table_alias('l')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','l.email'),'cu')
					->left_outer_join('learner_log',array('ll.email','=','l.email'),'ll')
					->where('l.customer_id',$oObj['customer_id']);
		$filters = array('content' => 'l.title','content_type' => 'l.content_type','role_type' => 'cu.role_type','license' => 'll.license_name');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($column,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('l.last_active_date',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('l.last_active_date',date('Y-m-d',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('l.last_active_date',date('Y-m-d',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function learnerUsageOverviewJob($oObj,$bReturn) {
		$fields = array('last_name','first_name','email','last_active_date_time','total_views','completed_count');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 'l.' . $field;
		}
		$oOrm = ORM::for_table('learner_log')->table_alias('l')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','l.email'),'cu')
					->where('l.customer_id',$oObj['customer_id']);
		$filters = array('license' => 'l.license_name','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($column,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('l.last_active_date_time',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('l.last_active_date_time',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function learningPathActionsLogJob($oObj,$bReturn) {
		$fields = array('email','learning_path','milestone','license_id','type','source','timestamp');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 'l.' . $field;
		}
		$oOrm = ORM::for_table('learning_path_actions_log')->table_alias('l')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','l.email'),'cu')
					->where('l.customer_id',$oObj['customer_id']);
		$filters = array('learning_path' => 'l.learning_path','type' => 'l.type','source' => 'l.source','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($column,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('l.timestamp',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('l.timestamp',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('l.timestamp',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function testimonialLogJob($oObj,$bReturn) {
		$fields = array('first_name','last_name','email','content_group','timestamp','rating','approved','body');
		$cols = [];
		foreach ($fields as $field) {
			$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
			$cols[$key] = 't.' . $field;
		}
		$oOrm = ORM::for_table('testimonial_log')->table_alias('t')
					->select_many_expr($cols)
					->left_outer_join('customer_users',array('cu.email','=','t.email'),'cu')
					->where('t.customer_id',$oObj['customer_id']);
		$filters = array('content_group' => 't.content_group','learner' => 't.email','role_type' => 'cu.role_type');
		foreach ($filters as $filter => $column) {
			if(!isset($oObj[$filter]) || $oObj[$filter] == '')
				continue;
			$oOrm = $oOrm->where_in($column,explode(',',$oObj[$filter]));
		}
		if($oObj['date'] != '') {
			if($oObj['date'] == 'last_x_days')
				$date = date('Y-m-d',strtotime('-' . ($oObj['num_days'] != '' ? $oObj['num_days'] : '7') . ' days'));
			else {
				$dateStr = str_replace('_', ' ', $oObj['date']);
				$str = strpos($dateStr, 'month') !== false ? 'first day of ' . $dateStr : (strpos($dateStr, 'year') !== false ? 'first day of ' . $dateStr . ' January' : $dateStr);
				$date = date('Y-m-d',strtotime($str));
			}
			if(isset($oObj['startDate']) && $oObj['startDate'] != '' && $oObj['startDate'] < strtotime($date))
				$oObj['startDate'] = strtotime($date);
			else
				$oOrm = $oOrm->where_gte('t.timestamp',$date);
		}
		if(isset($oObj['startDate']) && $oObj['startDate'] != '')
			$oOrm = $oOrm->where_gte('t.timestamp',date('Y-m-d H:i:s',$oObj['startDate']));
		if(isset($oObj['endDate']) && $oObj['endDate'] != '')
			$oOrm = $oOrm->where_lte('t.timestamp',date('Y-m-d H:i:s',$oObj['endDate']));
		$aData = $oOrm->find_array();
		if(empty($aData))
			return 'No data found against report filters';
		$filename = $oObj['report'] . '_' . $oObj['customer_id'] . '_' . date('YmdHis');
		$func = 'saveTo' . strtoupper($oObj['file_type']);
		$cols = array_map("ucfirst",array_keys($cols));
		$file = $this->$func($aData,$cols,$filename,11);
		return ($bReturn ? $file : $this->sendFile($file, $oObj));
	}

	public function saveToCSV($data,$cols,$name) {
		$filename = $name . '.csv';
		$file = DIR_FILES . "/reports/" . $filename;
		$fp = fopen($file, 'w');
		fputcsv($fp, $cols);
		foreach ($data as $fields) {
		    fputcsv($fp, $fields);
		}
		fclose($fp);
		return $file;
	}

	public function saveToJSON($data,$cols,$name) {
		$filename = $name . '.json';
		$file = DIR_FILES . "/reports/" . $filename;
		$fp = fopen($file, 'w');
		fwrite($fp, json_encode($data));
		fclose($fp);
		return $file;
	}

	public function saveToPDF($data,$cols,$name,$fontSize = 12) {
		$filename = $name . '.pdf';
		$html = '<!DOCTYPE html><html><body><table style="width:100%;border-collapse:collapse;font-size: ' . $fontSize . 'px;table-layout:auto;word-wrap:break-all;" border="1" cellpadding="2" cellspacing="0"><thead><tr style="background-color:#fffc97;font-weight:bold;"><th>' . implode('</th><th>', $cols) . '</th></tr></thead><tbody>';
		foreach ($data as $row) {
			$html .= '<tr><td>' . implode('</td><td>', $row) . '</td></tr>';
		}
		$html .= '</tbody></table></body></html>';
		$file = DIR_FILES . "/reports/" . $filename;
		generatePdf($html,$file);
		return $file;
		
	}

	public function sendFile($file, $params) {
		if(!file_exists($file))
			return 'Unable to create ' . strtoupper($params['file_type']) . ' file';
		$func = 'send' . ucfirst(str_replace('_', '', $params['delivery_type']));
		$result = $this->$func($file,$params);
		unlink($file);
		return $result;
	}

	public function sendEmail($file, $params) {
		if(!isset($params['emails']) || $params['emails'] == '')
			return 'No email addresses added in report configuration';
		$reports = $this->app->siteConfig->get('company_information','reports');
		$types = array('csv' => 'text/csv','json' => 'application/json','pdf' => 'application/pdf');
		$view = $this->app->view();
        $view->setData(array('reportName' => $reports[$params['report']],'no_layout' => true));
        $html = $view->fetch('client/email.php');
        sendEmail($reports[$params['report']] . ' Report',$html,explode(',', $params['emails']),false,false,file_get_contents($file), str_replace(DIR_FILES . '/reports/', '', $file),array(),$types[$params['file_type']]);
        return '';
	}

	public function sendSftp($file, $params) {
		$fields = array('host','port','username','password','directory_path');
		$config = [];
		$bValid = true;
		foreach ($fields as $field) {
			if(!isset($params[$field]) || ($field != 'directory_path' && $params[$field] == '')) {
				$bValid = false;
				break;
			}
			$config[$field] = $params[$field];
		}
		if(!$bValid)
			return 'Could not establish connection to the SFTP server';
		$sftp = new sftpData($config);
		$sftp->uploadSftp($file,rtrim($config['directory_path'],'/') . '/' . basename($file));
		return '';
	}

	public function sendWebhook($file, $params) {
		if(!isset($params['hook_url']) || $params['hook_url'] == '')
			return 'Web hook url not added in report configuration';
		$types = array('csv' => 'text/csv','json' => 'application/json','pdf' => 'application/pdf');
		$reports = $this->app->siteConfig->get('company_information','reports');
		$post['file'] = curl_file_create($file, $types[$params['file_type']], basename($filename));
		$post['report'] = $reports[$params['report']];
	    $curl = curl_init($params['hook_url']);
	    curl_setopt($curl, CURLOPT_HTTPHEADER, array("Content-Type" => "multipart/form-data"));
        curl_setopt($curl, CURLOPT_POST, TRUE);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
	    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	    curl_exec($curl);
	    curl_close($curl);
	    return '';
	}

	public function download() {
		try {
			$params = $this->request->get();
			$bDownload = $params['download'] == 1;
			$result = $this->triggerJob($params['id'],$params['type'],$bDownload);
			if($bDownload) {
				if(!strpos($result, 'files/reports/') && $result != '')
					throw new Exception($result);
				elseif($result != '') {
					$res['file'] = str_replace(DIR_FILES, HTTP_FILES, $result);
					$res['filename'] = basename($result);
				}
				else
					throw new Exception('No data to send, please change report filters and then try again');
			}
			elseif ($result != '')
				throw new Exception($result);
			else
				$res['success'] = true;
		}
		catch(Exception $ex) {
			$res['error'] = $ex->getMessage();
		}
		echo json_encode($res);
	}

	public function apiCall($key) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$code = 403;
		$data = [];
		try {
			$oJob = Model::factory('CustomerReport')->where('is_deleted',0)->where('delivery_type','web_api')->where('api_key',$key)->find_one();
			if(!$oJob)
				throw new Exception('Unable to authenticate the request due to an invalid API key');
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('customers')->where('id',$oJob->customer_id)->where('api_key',$token)->find_one();
			if(!$oOrm)
				throw new Exception('Unable to authenticate the request due to an invalid bearer token');
			$file = $this->triggerJob($oJob->id,$oJob->report,true,$this->request->params());
			if($file != '' && file_exists($file))
				$data = json_decode(file_get_contents($file),true);
			$code = 200;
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
		echo json_encode(array('status' => $code,'success' => true,'error' => '','data' => $data));
	}

	public function updateGrade($id) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['grade']) || $params['grade'] == '' || !is_numeric($params['grade']))
				throw new Exception('Grade parameter is required');
			$oAttempt = ORM::for_table('assesment_results_overview')->where('attempt_id',$id)->find_one();
			if(!$oAttempt || $oAttempt->customer_id == 0)
				throw new Exception('No matching assessment attempt ID found');
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oOrm = ORM::for_table('customers')->where('id',$oAttempt->customer_id)->where('api_key',$token)->find_one();
			if(!$oOrm)
				throw new Exception('Unable to authenticate the request due to an invalid bearer token');
			$code = 500;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'assessmentAttempts/' . $id . '/updateGrade');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('grade' => $params['grade'])));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				throw new Exception($res['errors'][0]['message']);
			if(!isset($res['id']) || !isset($res['grade']))
				throw new Exception('An error occurred while processing your request, please try again');
			$fields = ['original_grade' => 'originalGrade','grade' => 'grade','passed' => 'passed'];
			foreach ($fields as $col => $field) {
				if(isset($res[$field]))
					$oAttempt->{$col} = ($field != 'passed' ? $res[$field] : ($res['passed'] ? 1 : 0));
			}
			$oAttempt->updated_at = date('Y-m-d H:i:s');
			$oAttempt->save();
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

	public function createUpdateUser($userId = '') {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			$params = json_decode(file_get_contents('php://input'),true);
			if(!isset($params['email']) || $params['email'] == '')
				throw new Exception('Email is required');
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oCustomer = ORM::for_table('customers')->where('api_key',$token)->where_not_null('customer_id')->find_one();
			if(!$oCustomer)
				throw new Exception('API key does not match with any panorama');
			if($userId == '') {
				if(!isset($params['externalCustomerId']) || $params['externalCustomerId'] == '')
					throw new Exception('External Customer ID is required');
				$params['externalCustomerId'] = substr($oCustomer->customer_id, -6) . '-' . $params['externalCustomerId'];
				$oUser = ORM::for_table('customer_users')->where_raw('(email = ? OR external_customer_id = ?)',[$params['email'],$params['externalCustomerId']])->find_one();
				if($oUser)
					throw new Exception('Another user with the given Email Address / External Customer ID already exists');
				$params['clientId'] = $oCustomer->customer_id;
				$params['upsert'] = true;
			}
			else {
				$oUser = ORM::for_table('customer_users')->where('user_id',$userId)->find_one();
				if(!$oUser || $oUser->customer_id == 0)
					throw new Exception('No matching User ID found');
				if(isset($params['email']) && $oUser->email != $params['email'])
					throw new Exception('The given email address does not match to the existing email address');
				if($oCustomer->id != $oUser->customer_id)
					throw new Exception('Unable to authenticate the request due to an invalid bearer token');
				$params['clientId'] = $oCustomer->customer_id;
				unset($params['upsert']);
			}
			$params['country'] = $oCustomer->country;
			if($userId == '')
				$params['sendInvite'] = true;
			$code = 500;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users' . ($userId != '' ? '/' . $userId : ''));
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, ($userId != '' ? 'PUT' : 'POST'));
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				throw new Exception($res['errors'][0]['message']);
			if(!isset($res['id']) || !isset($res['email']))
				throw new Exception('An error occurred while processing your request, please try again');
			$fields = ['first_name' => 'firstName','last_name' => 'lastName','email' => 'email','joined_at' => 'createdAt','external_customer_id' => 'externalCustomerId'];
			if($userId == '') {
				$oUser = ORM::for_table('customer_users')->create();
				$oUser->user_id = $res['id'];
				$oUser->customer_id = $oCustomer->id;
				$oUser->customer_name = $oCustomer->panorama_name;
			}
			foreach ($fields as $col => $field) {
				if(isset($res[$field]))
					$oUser->{$col} = ($field == 'createdAt' ? date('Y-m-d',strtotime($res[$field])) : $res[$field]);
			}
			$oUser->save();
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

	public function anonymizeUser($userId) {
		$this->app->response->headers->set('Content-Type', 'application/json;charset=UTF-8');
		$res = array();
		$code = 403;
		try {
			if($userId == '')
				throw new Exception('User Identifier cannot be blank');
			$token = trim(str_replace('Bearer', '', $this->request->headers()->get('Authorization')));
			$oCustomer = ORM::for_table('customers')->where('api_key',$token)->where_not_null('customer_id')->find_one();
			if(!$oCustomer)
				throw new Exception('API key does not match with any panorama');
			$oUser = ORM::for_table('customer_users')->where_raw('(user_id = ? OR email = ? OR external_customer_id = ?)',[$userId,$userId,$userId])->find_one();
			if(!$oUser || $oUser->customer_id == 0)
				throw new Exception('No matching User found');
			if($oCustomer->id != $oUser->customer_id)
				throw new Exception('Unable to authenticate the request due to an invalid bearer token');
			$code = 500;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $oUser->user_id);
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				throw new Exception($res['errors'][0]['message']);
			$oUser->delete();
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
}