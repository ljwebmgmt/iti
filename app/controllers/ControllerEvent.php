<?php

class ControllerEvent extends BaseController {

	public function list() {
        $data['header_title'] = 'Events';
        $data['aScript'][] = 'assets/js/lpb/list.js';
        $data['aCourses'] =  ORM::for_table('meetings')->select_many('course_id','course_title')->where_not_null('course_id')->group_by('course_id')->order_by_asc('course_title')->find_array();
        $data['aLocations'] =  ORM::for_table('meetings')->select_many('location_id','location_name')->where_not_null('location_id')->group_by('location_id')->order_by_asc('location_name')->find_array();
        $data['aVarScript'][] = "var isEvent = 1;"; 
        $this->app->render('event/list.php',$data);
    }

    public function eventsData($filters,$search) {
        $aEvents = ORM::for_table('meetings')->table_alias('m')
                            ->select_expr('m.*');
        $aMetaFilters = [];
        foreach ($filters as $field => $filter) {
            if(strpos($field, '_operator') !== false || $field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission')
                continue;
            if(empty($filter))
                continue;
            if($field == 'customer_id' || $field == 'list_customer_id')
                $aSubmissions = $aSubmissions->where('c.id',$filter);
            if($field == 'courses')
            	$aEvents = $aEvents->where_in('m.course_id',$filter);
            else if($field == 'locations')
                $aEvents = $aEvents->where_in('m.location_id',$filter);
            else {
            	$operator = isset($filters[$field . '_operator']) ? $filters[$field . '_operator'] : '=';
                $aEvents = $aEvents->where_raw('(m.' . $field . ' ' . $operator . ' "' . $filter . '")');
            }
        }
        if ($search != '') {
            $term = '%' . trim(strtolower($search)) . '%';
            $cols = ['id','title','course_title','location_name','instructor'];
            $searchQuery = [];
            $searchParams = [];
            foreach($cols as $col) {
                $searchQuery[] = 'm.' . $col . ' LIKE ?';
                $searchParams[] = $term;
            }
            $aEvents = $aEvents->where_raw('(' . implode(' OR ',$searchQuery) . ')',$searchParams);
            unset($params['search']);
        }
        $aEvents = $aEvents->order_by_desc('m.start_date');
        return $aEvents;
    }

    public function listData() {
        $params = $this->request->post();
        $res =  array(
            "draw" => intval($params['draw']),
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array()
        );
        try {
            $filters = $params['filters'];
            unset($params['filters']);
            $aEvents = $this->eventsData($filters,(isset($params['search']) && $params['search']['value'] != '' ? $params['search']['value'] : ''));
            $iIdx = 0;
            $columns = [
                ['db' => 'id','dt' => $iIdx++],
                ['db' => 'title','dt' => $iIdx++],
                ['db' => 'course_title','dt' => $iIdx++],
                ['db' => 'location_name','dt' => $iIdx++],
                ['db' => 'instructor','dt' => $iIdx++],
                ['db' => 'start_date','dt' => $iIdx++,'formatter' => function($val) {
                    return date('m/d/Y h:i A',strtotime($val));
                }],
                ['db' => 'end_date','dt' => $iIdx++,'formatter' => function($val) {
                    return date('m/d/Y h:i A',strtotime($val));
                }]
            ];
            $res = DTHelper::DT_simple($params,$aEvents, $columns,'meetings',true,true);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function sync() {
    	try {
    		$oObj = ORM::for_table('thought_industries_sync')->where('type','meetings')->where('date',date('Y-m-d'))->find_one();
			if($oObj && $oObj->cursor != '')
				throw new Exception('Events sync process is already running');
			if($oObj)
				$oObj->delete();
			$res['success'] = 'Events sync process has been successfully initiated.';
    	}
    	catch(Exception $ex) {
    		$res['error'] = $ex->getMessage();
    	} 
    	echo json_encode($res);
    }

    public function certificates() {
        $data['header_title'] = 'Issue Event Certificates';
        $data['aLicenses'] = CHtml::listData(ORM::for_table('customer_licenses')->table_alias('cl')->inner_join('customers','c.customer_id = cl.customer_id','c')->select_many('cl.license_id','cl.name')->where_like('c.name','%ITI%')->order_by_asc('cl.name')->find_array(),'license_id','name');
        $data['aEvents'] = CHtml::listData(ORM::for_table('meetings')->select_many('id','title')->where_lt('end_date',date('Y-m-d'))->where_gt('start_date',date('Y-m-d',strtotime('-1 month')))->order_by_asc('title')->find_array(),'id','title');
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('event/issue_certificates.php',$data);
    }

    public function tempFileUpload() {
        $oOrm = ORM::for_table('customer_licenses')->table_alias('cl')->inner_join('customers','c.customer_id = cl.customer_id','c')->select('c.id')->where('cl.license_id',$this->request->post('sub_license'))->find_one();
        $controller = new ControllerClient();
        $res = $controller->tempLearnersUpload('event_temp_learners_' . $_SESSION['user_id'],$oOrm->id,true);
        echo json_encode($res);
    }

    public function bulkIssueCertificates() {
        $res = array();
        try {
            $params = $this->request->post();
            $oCustomer = ORM::for_table('customer_licenses')->table_alias('cl')->inner_join('customers','c.customer_id = cl.customer_id','c')->select_many('c.id','c.customer_id')->where('cl.license_id',$params['sub_license'])->find_one();
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            $oEvent = ORM::for_table('meetings')->where('id',$params['event'])->find_one();
            if(!$oEvent)
                throw new Exception('An error occurred while processing your request.');
            $tableName = 'event_temp_learners_' . $_SESSION['user_id'];
            $learners = ORM::for_table($tableName)->select_many('l.first_name','l.last_name','l.learner','l.issue_date','l.expiry_date')->table_alias('l')->find_array();
            $meetingAttendance = ['users' => [],'meetingId' => $params['event'],'attended' => true];
            $customerUsers = [];
            $db = ORM::get_db();
            foreach($learners as &$learner) {
                $resp = callService('POST',API_URL . 'users',json_encode(['firstName' => $learner['first_name'],'lastName' => $learner['last_name'],'email' => $learner['learner'],'externalCustomerId' => ($learner['external_customer_id'] != '' ? $learner['external_customer_id'] : $learner['learner']),'upsert' => true,'studentLicenseIds' => [$params['sub_license']],'courseIds' => [$oEvent->course_id],'sendInvite' => false]),API_KEY);
                if(!isset($resp['errors']) && isset($resp['id']) && $resp['id'] != '') {
                    $meetingAttendance['users'][] = ['id' => $resp['id']];
                    $learner['user_id'] = $resp['id'];
                    $customerUsers[] = '(' . implode(',',array_map(function($item) use ($db) { return $db->quote($item); }, [$resp['id'],$resp['id'],$learner['first_name'],$learner['last_name'],$learner['learner'],date('Y-m-d'),'Learner',$oCustomer->id,$learner['external_customer_id']])) . ')';
                }
            }
            // $licenseAssignment = ['users' => []];
            // $contentAssignment = ['users' => []];
            
            // foreach($learners as $learner) {
            //     $licenseAssignment['users'][] = ['id' => $learner['user_id'],'clientId' => $oCustomer->customer_id,'licenseIds' => [$params['sub_license']],'replaceLicenseAccess' => false];
            //     $contentAssignment['users'][] = ['id' => $learner['user_id'],'clientId' => $oCustomer->customer_id,'courseIds' => [$oEvent->course_id],'replaceCourseAccess' => false,'replaceLearningPathAccess' => false];
                
            // }
            // $resp = callService('POST',API_URL . 'users/bulkClientLicenseAssignment',json_encode($licenseAssignment),API_KEY);
            // if(isset($resp['errors']) && !empty($resp['errors']))
            //     throw new Exception('An error occurred while processing your request.');
            // $resp = callService('POST',API_URL . 'users/bulkContentAssignment',json_encode($contentAssignment),API_KEY);
            // if(isset($resp['errors']) && !empty($resp['errors']))
            //     throw new Exception('An error occurred while processing your request.');
            if(!empty($meetingAttendance['users'])) {
                // $resp = callService('POST',API_URL . 'users/bulkUpdateMeetingAttendance',json_encode($meetingAttendance),API_KEY);
                // if(isset($resp['errors']) && !empty($resp['errors']))
                //     throw new Exception('An error occurred while processing your request.');
                if(!empty($customerUsers))
                    ORM::raw_execute('INSERT IGNORE INTO customer_users(user_id,learner_id,first_name,last_name,email,joined_at,role_type,customer_id,external_customer_id) VALUES ' . implode(', ', $customerUsers));
                foreach($learners as $learner)
                    ORM::raw_execute('INSERT INTO issue_certificates (learner_id,resource_id,resource_type,issue_date,expiry_date,added_by,added_at) VALUES ("' . $learner['user_id'] . '","' . $oEvent->course_id . '","course","' . $learner['issue_date'] . '","' . $learner['expiry_date'] . '","' . $_SESSION['user_id'] . '",NOW())');
            }
            
            ORM::raw_execute('DROP TABLE ' . $tableName);
            $res['success'] = 'Your assignment & issue certificates job has been queued.';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

}