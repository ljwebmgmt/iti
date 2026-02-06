<?php

class ControllerLPB extends BaseController {

	public function jobTitles($status = 1) {
        $data['header_title'] = 'Job Titles - Learning Path Builder';
        $data['aStatus']  = ['1' => 'default','2' => 'approved','3' => 'pending','4' => 'rejected'];
        $meta = ORM::for_table('course_meta_fields')->select('id')->where('slug','duration')->find_one();
        $data['aTitles'] = ORM::for_table('job_titles')->table_alias('jt')->select_many_expr('jt.*',['num_courses' => 'COUNT(DISTINCT cj.course_id)'],['duration' => 'SUM(IFNULL(cm.meta_value,0))'],['customer' => 'CONCAT(c.full_name," - ",c.company_name)'],['course_publishers' => 'GROUP_CONCAT(DISTINCT co.publisher)'])
                            ->left_outer_join('courses_job_title_associations','cj.title_id = jt.id AND cj.course_id IS NOT NULL','cj')
                            ->left_outer_join('courses','co.id = cj.course_id','co')
                            ->left_outer_join('course_meta_fields_values','cm.course_id = cj.course_id AND cm.meta_field = ' . $meta->id,'cm')
                            ->left_outer_join('lpb_customers','c.id = jt.customer_id','c')
                            ->where('jt.status',$data['aStatus'][$status])->group_by('jt.id')->order_by_asc('jt.title')->find_array();
        $data['status'] = $status;
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/course/lpb.js';
        $data['aScript'][] = 'assets/js/lpb/job_title.js';
        $this->app->render('lpb/job_titles.php',$data);
	}

	public function addTitle() {
    	$res = array();
        try {
            $params = $this->request->post();
            $id = $params['id'];
            $bInsert = $id == 0;
            $oDuplicate = ORM::for_table('job_titles')->where('title',$params['title']);
            if(!$bInsert)
                $oDuplicate = $oDuplicate->where_not_equal('id',$id);
            $oDuplicate = $oDuplicate->find_one();
            if($oDuplicate)
                throw new Exception('Duplicate entry, job title already exists');
            if(!$bInsert) {
                $oTitle = ORM::for_table('job_titles')->find_one($id);
                if(!$oTitle)
                    throw new Exception('An error occurred while processing your request, please try again');
            }
            else
                $oTitle = ORM::for_table('job_titles')->create();
            unset($params['id']);
            $oTitle->set(['title' => $params['title'],'status' => 'approved','publishers' => $this->app->siteConfig->get('learning_path_builder','job_title_default_publisher')]);
            $oTitle->save();
            if($bInsert)
                $id = ORM::get_db()->lastInsertId();
            $res['id'] = $id;
            $res['success'] =  'Job Title ' . ($bInsert ? 'added' : 'saved') . ' successfully';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
            $res['error'] = strpos($message, '1062 Duplicate entry') === false ? $message : 'Duplicate entry, job title already exists';
        }
        echo json_encode($res);
	}

	public function updateTitleStatus($id) {
		$res = array();
		try {
			$params = $this->request->post();
			if(!isset($params['status']) || $params['status'] == '' || !in_array($params['status'], ['approved','rejected']))
				throw new Exception('Status parameter is required/invalid');
			$oOrm = ORM::for_table('job_titles')->find_one($id);
			if(!$oOrm)
				throw new Exception('An error occured while processing your request.');
			$oOrm->status = $params['status'];
			$oOrm->save();
			$res['status'] = ucfirst($params['status']);
		}
		catch(Exception $ex) {
			$res['error'] = $ex->getMessage();
		}
		echo json_encode($res);
	}

	public function titleForm($id) {
		$data['header_title'] = 'Job Title - Learning Path Builder';
        $data['publishers'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['categories'] = CHTML::listData(ORM::for_table('job_title_categories')->select_many('id','title')->where('is_deleted',0)->order_by_asc('title')->find_array(),'id','title');
        $data['aFilters'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->where('cpg_field',1)->order_by_asc('title')->find_array();
        $data['aCourseType'] = CHtml::listData(ORM::for_table('courses')->select_expr('TRIM(course_type)','course_type')->distinct()->order_by_asc('course_type')->where_not_null('course_type')->find_array(),'course_type','course_type');
        $columns = ['title','course_type','category','duration','description'];
        $data['columns'] = $columns;
        $data['aColumns'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->where_in('slug',$columns)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '")')->find_array();
        $oOrm = ORM::for_table('job_titles')->find_one($id);
        if(!$oOrm) {
            $this->app->flash('error','No job title found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'lpb/job_titles');
        }
        $titleCourses = CHtml::listData(ORM::for_table('courses_job_title_associations')->where('title_id',$id)->where_not_null('course_id')->order_by_asc('order')->find_array(),'id','order','course_id');
        $data['job_title'] = $oOrm->as_array();
        $aMeta = ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',['category','duration','available_in_lpb'])->find_array();
        $meta = [];
        $lpbMetaId = 0;
        foreach($aMeta as $row) {
            if($row['slug'] == 'available_in_lpb')
                $lpbMetaId = $row['id'];
            else
                $meta[$row['id']] = $row['slug'];
        }
        $oCourses = ORM::for_table('courses')->table_alias('c')
                ->select_many_expr('c.id','c.title','c.course_type',['meta' => 'GROUP_CONCAT(CONCAT(cm.meta_field,"|",cm.meta_value))'],'c.publisher')
                ->left_outer_join('course_meta_fields_values','cm.course_id = c.id AND cm.is_deleted = 0 AND cm.meta_field IN (' . implode(',', array_keys($meta)) . ')','cm')
                ->where('c.is_deleted',0)->where_not_equal('c.title','')->group_by('c.id')->order_by_asc('title');
        if($lpbMetaId > 0)
            $oCourses = $oCourses->inner_join('course_meta_fields_values','cm1.course_id = c.id AND cm1.is_deleted = 0 AND cm1.meta_field = ' . $lpbMetaId,'cm1')->where_raw('(LOWER(cm1.meta_value) = ?)',['yes']);
        $courses = $oCourses->find_array();
        $coursesData = array();
        $selectedCourses = [];
        $courseTitles = [];
        foreach($courses as $course) {
            $arr = ['item' => $course['title'],'value' => $course['id']];
            if(isset($titleCourses[$course['id']])) {
                $arr['selected'] = true;
                foreach($titleCourses[$course['id']] as $order)
                    $selectedCourses[$order] = $course['id'];
            }
            $coursesData[] = $arr;
            $courseMeta = [];
            $metaParts = explode(',', $course['meta']);
            foreach ($metaParts as $value) {
                $parts = explode('|', $value);
                if(count($parts) < 2 || $parts[1] == '')
                    continue;
                $courseMeta[$meta[$parts[0]]] = $parts[1];
            }
            $courseTitles[$course['id']] = '<td>' . $course['title'] . '</td><td>' . $course['publisher'] . '</td><td>' . $course['course_type'] . '</td><td>' . $courseMeta['category'] . '</td><td>' . $courseMeta['duration'] . '</td>';
        }
        ksort($selectedCourses);
        $data['courses'] = $selectedCourses;
        $data['courseTitles'] = $courseTitles;
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/course/lpb.js';
        $data['aScript'][] = 'assets/js/course/list.js'; 
        $data['aScript'][] = 'assets/js/lpb/job_title.js';
        $data['aCSS'][] = 'assets/vendor/transfer/jquery.transfer.css';
        $data['aScript'][] = 'assets/vendor/transfer/jquery.transfer.js';
        $data['aVarScript'][] = "var coursesData = JSON.parse('" . str_replace("\u0022","\\\\\"",json_encode($coursesData,JSON_HEX_QUOT | JSON_HEX_APOS)) . "');";
        $data['aVarScript'][] = "var courseTitles = JSON.parse('" . str_replace("\u0022","\\\\\"",json_encode($courseTitles,JSON_HEX_QUOT | JSON_HEX_APOS)) . "');";
        $data['aVarScript'][] = "var selectedCourses = JSON.parse('" . str_replace("\u0022","\\\\\"",json_encode(array_values($selectedCourses),JSON_HEX_QUOT | JSON_HEX_APOS)) . "');";
        $this->app->render('lpb/job_title.php',$data);
	}

    public function saveTitleCourses($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $oTitle = ORM::for_table('job_titles')->find_one($id);
            if(!$oTitle)
                throw new Exception('An error occurred while processing your request, please try again');
            $fields = ['title' => $params['title'],'publishers' => (isset($params['publishers']) ? implode(',', $params['publishers']) : ''),'description' => $params['description'],'long_description' => $params['long_description'],'category_ids' => implode(',',$params['category_ids'])];
            if(isset($_FILES['file']) && !empty($_FILES['file']) && $_FILES['file']['name'] != '' && $_FILES['file']['tmp_name'] != '') {
                $attachment =  $_FILES['file'];
                $name = date('YmdHis') . '_' . $attachment['name'];
                $attachment['new_name'] = $name;
                $result = uploadFile($attachment, 'job_titles');
                if(isset($result['success']))
                    $fields['image'] = $name;
            }
            $oTitle->set($fields);
            $oTitle->save();
            $sIds = $params['courses'] != '' ? explode(',', $params['courses']) : [];
            ORM::raw_execute('DELETE FROM courses_job_title_associations WHERE title_id = ?',[$id]);
            $rows = [];
            foreach ($sIds as $i => $sId) {
                $sId = array_filter(explode('_', $sId))[0];
                $rows[] = '(' . $id . ',"' . $sId . '",' . $i . ')';
            }
            if(!empty($rows))
                ORM::raw_execute('INSERT INTO courses_job_title_associations (title_id,course_id,`order`) VALUES ' . implode(', ', $rows) . ';');
            $res['success'] =  'Job Title saved successfully';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
        }
        echo json_encode($res);
    }

	public function deleteJobTitle($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('job_titles')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oObj->delete();
            $oObj->save();
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function submissions() {
        $customerId = $this->request->get('customer_id',0);
        if($customerId == 0 && !isset($_SESSION['user_id']))
            $this->app->redirect(HTTP_MAIN_SERVER . 'no-permission');
        $data['header_title'] = 'Learning Path Builder - Itineraries';
        if($customerId == 0) {
            $data['aCustomers'] = CHtml::listData(ORM::for_table('lpb_customers')->select_many('id','company_name','full_name')->order_by_asc('company_name')->find_array(),'id',function($row) { return $row['company_name'] . ' - ' . $row['full_name']; });
            $data['aIndustries'] = CHtml::listData(ORM::for_table('industries')->find_array(),'title','title');
        }
        $data['aTitles'] = CHtml::listData(ORM::for_table('job_titles')->order_by_asc('title')->find_array(),'id','title');
        $data['customer_id'] = $customerId;
        $data['aScript'][] = 'assets/js/lpb/list.js';
        $data['aVarScript'][] = "var customerId = " . $customerId . ";"; 
        if($customerId > 0)
            $data['submissions'] = $this->submissionsData(['customer_id' => $customerId],'')->find_array();
        $this->app->render('lpb/list.php',$data);
    }

    public function submissionsData($filters,$search,$listing = false) {
        $meta = ORM::for_table('course_meta_fields')->select('id')->where('slug','duration')->find_one();
        $aSubmissions = ORM::for_table('lpb_customer_submissions')->table_alias('s')
                            ->select_many_expr('c.*',['submission_id' => 's.id'],'s.submitted_on','s.status','s.consolidated_report','s.recommended_path_report',['job_titles' => 'GROUP_CONCAT(DISTINCT TRIM(jt.title))'],['assigned_user' => 'u.name'],['num_courses' => 'COUNT(DISTINCT cc.id)'],['duration' => 'SUM(IFNULL(cm.meta_value,0))'],'s.title_names')
                            ->inner_join('lpb_customers','c.id = s.customer_id','c')
                            ->inner_join('job_titles','FIND_IN_SET(jt.id,s.job_titles)','jt')
                            ->left_outer_join('lpb_customer_courses','cc.submission_id = s.id','cc')
                            ->left_outer_join('course_meta_fields_values','cm.course_id = cc.course_id AND cm.meta_field = ' . $meta->id,'cm')
                            ->left_outer_join('users','u.id = s.assigned_to AND u.is_deleted = 0','u')
                            ->group_by('s.id');
        $aMetaFilters = [];
        foreach ($filters as $field => $filter) {
            if($field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission')
                continue;
            if(empty($filter))
                continue;
            if($field == 'customer_id' || $field == 'list_customer_id')
                $aSubmissions = $aSubmissions->where('c.id',$filter);
            else if($field == 'job_titles')
                $aSubmissions = $aSubmissions->where_in('jt.id',$filter);
            else {
                $clause = [];
                foreach ($filter as $opt) {
                    if(trim($opt) == '')
                        continue;
                    $clause[] = 'c.' . $field . ' LIKE "%' . $opt . '%"';
                }
                if(!empty($clause))
                    $aSubmissions = $aSubmissions->where_raw('(' . implode(' OR ', $clause) . ')');
            }
        }
        if ($search != '') {
            $term = '%' . trim(strtolower($search)) . '%';
            $cols = ['full_name','company_name','phone_number','email','industry','training','job_title'];
            $searchQuery = [];
            $searchParams = [];
            foreach($cols as $col) {
                $searchQuery[] = ($col == 'job_title' ? 'jt.title' : 'c.' . $col) . ' LIKE ?';
                $searchParams[] = $term;
            }
            $aSubmissions = $aSubmissions->where_raw('(' . implode(' OR ',$searchQuery) . ')',$searchParams);
            unset($params['search']);
        }
        if(!$listing)
            $aSubmissions = $aSubmissions->order_by_desc('s.submitted_on');
        return $aSubmissions;
    }

    public function listSubmissions() {
        $customerId = $this->request->get('customer_id',0);
        if($customerId == 0 && !isset($_SESSION['user_id']))
            $this->app->redirect(HTTP_MAIN_SERVER . 'no-permission');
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
            if($customerId > 0)
                $filters['customer_id'] = $customerId;
            $aSubmissions = $this->submissionsData($filters,(isset($params['search']) && $params['search']['value'] != '' ? $params['search']['value'] : ''),true);
            $iIdx = 0;
            $columns = [];
            if($customerId == 0) {
                if($filters['show_actions']) {
                    $columns[] = array('db' => 'submission_id','dt' => $iIdx++,'formatter' => function($val,$row) {
                        $html = '<a class="btn btn-primary btn-xs" href="' . HTTP_MAIN_SERVER . 'lpb/submission/' . $val . '"><i class="fa fa-edit"></i></a>&nbsp;<a class="btn btn-info btn-xs" href="' . HTTP_MAIN_SERVER . 'lpb/submission/courses/' . $val . '"><i class="fa fa-university" title="Courses"></i></a>&nbsp;<a class="btn btn-danger btn-xs btn-delete" data-message="Are you sure you want to delete this submission?" href="#" data-href="' . HTTP_MAIN_SERVER . 'lpb/submission/' . $val . '"><i class="fa fa-trash"></i></a>&nbsp;<a class="btn btn-warning btn-xs btn-clone-submission" href="#" data-href="' . HTTP_MAIN_SERVER . 'lpb/submission/copy/' . $val . '" title="Clone Submission"><i class="fa fa-copy"></i></a>';
                        return $html;
                    });
                }
                $columns = array_merge($columns,[
                    ['db' => 'full_name','dt' => $iIdx++],
                    ['db' => 'company_name','dt' => $iIdx++],
                    ['db' => 'industry','dt' => $iIdx++,'formatter' => function($val) {
                        return implode('<br/>',array_filter(explode(',', $val)));
                    }]
                ]);
            }
            else
                $columns[] = array('db' => 'submission_id','dt' => $iIdx++,'formatter' => function($val,$row) use ($customerId) {
                    $html = '<a class="btn btn-primary btn-xs" href="' . HTTP_MAIN_SERVER . 'lpb/submission/courses/' . $val . '?iframe=1&customer_id=' . $customerId . '"><i class="fa fa-edit" title="Courses"></i></a>&nbsp;<a class="btn btn-danger btn-xs btn-delete" data-message="Are you sure you want to delete this submission?" href="#" data-href="' . HTTP_MAIN_SERVER . 'lpb/submission/' . $val . '"><i class="fa fa-trash"></i></a>';
                    return $html;
                });
            $columns[] = ['db' => 'job_titles','dt' => $iIdx++,'formatter' => function($val,$row) {
                if($row['title_names'] != '') {
                    $titles = unserialize($row['title_names']);
                    $names = array_values($titles);
                }
                else
                    $names = array_filter(explode(',', $val));
                return implode('<br/>',$names);
            }];
            if($customerId == 0) {
                $columns = array_merge($columns,[
                    ['db' => 'assigned_user','dt' => $iIdx++],
                    ['db' => 'status','dt' => $iIdx++,'formatter' => function($val) {
                        return ucwords(str_replace('_', ' ', $val));
                    }]
                ]);
            }
            $columns = array_merge($columns,[
                ['db' => 'num_courses','dt' => $iIdx++],
                ['db' => 'duration','dt' => $iIdx++,'formatter' => function($val) {
                    return number_format($val);
                }],
                ['db' => 'submitted_on','dt' => $iIdx++,'formatter' => function($val) {
                    return date('m/d/Y h:i A',strtotime($val));
                }],
                ['db' => 'consolidated_report','dt' => $iIdx++,'formatter' => function($val,$row) use ($customerId) {
                    $html = ($val != '' ? '<a class="text-info" href="' . HTTP_FILES . '/lpb/' . $val . '" download="' . $val . '" target="_blank">Download</a>' : '');
                    if($customerId == 0)
                        $html .= ($val != '' ? ' | ' : '') . '<a href="#" class="btn-consolidated-generate text-info" data-id="' . $row['submission_id'] . '">' . ($val != '' ? 'Re-' : '') . 'Generate</a>';
                    return $html;
                }],
                ['db' => 'recommended_path_report','dt' => $iIdx++,'formatter' => function($val,$row) use ($customerId) {
                    $html = ($val != '' ? '<a class="text-info" href="' . HTTP_FILES . '/lpb/' . $val . '" download="' . $val . '" target="_blank">Download</a>' : '');
                    if($customerId == 0)
                        $html .= ($val != '' ? ' | ' : '') . '<a href="#" class="btn-recommended-path-generate text-info" data-id="' . $row['submission_id'] . '">' . ($val != '' ? 'Re-' : '') . 'Generate</a>';
                    return $html;
                }]
            ]);
            $res = DTHelper::DT_simple($params,$aSubmissions, $columns,'lpb_customer_submissions',true,true);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function submissionForm($id) {
        $data['header_title'] = 'Learning Path Builder - Customer Submission';
        $aCustomer = array();
        $aSubmission = ORM::for_table('lpb_customer_submissions')->table_alias('s')
                        ->select_many_expr('c.*','s.job_titles','s.assigned_to')
                        ->inner_join('lpb_customers','c.id = s.customer_id','c')
                        ->where('s.id',$id)
                        ->group_by('s.id')
                        ->find_one();
        if(!$aSubmission) {
            $this->app->flash('error','No submission found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'lpb/submission/all');
        }
        $data['aTitles'] = CHtml::listData(ORM::for_table('job_titles')->order_by_asc('title')->find_array(),'id','title');
        $data['submission'] = $aSubmission->as_array();
        $data['users'] = CHtml::listData(User::getUsers(['administrator','employee']),'id','name');
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/course/lpb.js';
        $this->app->render('lpb/submission.php',$data);
    }

    public function saveSubmissionForm($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $oSubmission = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oSubmission)
                throw new Exception('An error occurred while processing your request, please try again');
            $oSubmission->set(['job_titles' => (isset($params['job_title']) && !empty($params['job_title']) ? implode(',', $params['job_title']) : ''),'updated_on' => date('Y-m-d H:i:s'),'assigned_to' => $params['assigned_to']]);
            if($params['assigned_to'] != '' && $oSubmission->status == 'pending') {
                $oSubmission->status = 'assigned';
                $oObj = ORM::for_table('lpb_submission_status_log')->create();
                $oObj->set(['submission_id' => $id,'status' => 'assigned','action_at' => date('Y-m-d H:i:s')]);
                $oObj->save();
            }
            $oSubmission->save();
            $res['success'] =  'Submission updated successfully';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteSubmission($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oObj->delete();
            $oObj->save();
            ORM::raw_execute('DELETE FROM lpb_customer_courses WHERE submission_id = ?',[$id]);
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function copySubmission($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oSubmission = ORM::for_table('lpb_customer_submissions')->create();
            $oSubmission->set(['customer_id' => $oObj->customer_id,'job_titles' => $oObj->job_titles,'submitted_on' => date('Y-m-d H:i:s')]);
            $oSubmission->save();
            $newId = $oSubmission->id();
            ORM::raw_execute('INSERT INTO lpb_customer_courses (submission_id,course_id,`order`,job_title) SELECT "' . $newId . '",course_id,`order`,job_title FROM lpb_customer_courses WHERE submission_id = ?',[$id]);
            $res['success'] = true;
            $res['url'] = HTTP_MAIN_SERVER . 'lpb/submission/' . $newId;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function consolidatedReport($oObj,$id) {
        $data['submission'] = $oObj->as_array();
        $oCustomer = ORM::for_table('lpb_customers')->find_one($data['submission']['customer_id']);
        if(!$oCustomer)
            throw new Exception('An error occurred while processing your request.');
        $data['customer'] = $oCustomer->as_array();
        $aIds = array_filter(explode(',', $oObj->job_titles));
        $data['metaFields'] = CHtml::listData(ORM::for_table('course_meta_fields')->where_in('slug',['category','duration'])->select_many('id','slug')->find_array(),'slug','id');
        $jobTitles = CHtml::listData(ORM::for_table('job_titles')->where_in('id',$aIds)->find_array(),'id','title');
        $aCourses = CHtml::listData(ORM::for_table('courses')
                            ->table_alias('c')
                            ->select_many_expr(['course_id' => 'c.id'],'cc.id','c.image','c.title','c.description','c.course_type','c.publisher',['job_title' => 'jt.title'])
                            ->inner_join('lpb_customer_courses','cc.course_id = c.id','cc')
                            ->inner_join('job_titles','jt.id = cc.job_title','jt')
                            ->where('cc.submission_id',$id)->order_by_asc('cc.order')->find_array(),'id',function($row) { return $row; },'job_title');
        $courseIds = [];
        foreach($aCourses as $jobTitle => $courses) {
            foreach($courses as $course) {
                if(!in_array($course['course_id'], $courseIds))
                    $courseIds[] = $course['course_id'];
            }
        }
        if(!empty($courseIds))
            $aMeta = CHtml::listData(ORM::for_table('course_meta_fields_values')->select_many_expr('course_id',['fields' => 'GROUP_CONCAT(DISTINCT CONCAT(meta_field,":",meta_value))'])->where_in('course_id',$courseIds)->where_in('meta_field',array_values($data['metaFields']))->where('is_deleted',0)->group_by('course_id')->find_array(),'course_id','fields');
        $data['aCourses'] = [];
        foreach($aCourses as $jobTitle => $courses) {
            if(!isset($data['aCourses'][$jobTitle]))
                $data['aCourses'][$jobTitle] = [];
            foreach($courses as $course) {
                if(isset($aMeta[$course['course_id']]))
                    $course['fields'] = $aMeta[$course['course_id']];
                $data['aCourses'][$jobTitle][$course['id']] = $course;
            }
        }
        $data['no_layout'] = true;
        $sTitles = [];
        $filename = '';
        foreach($aIds as $iId) {
            if(!isset($jobTitles[$iId]))
                continue;
            $sTitles[] = $jobTitles[$iId];
            if($filename == '')
                $filename = strtolower(str_replace(' ', '_', trim($jobTitles[$iId])));
        }
        $data['sTitles'] = implode(', ', array_filter($sTitles));
        $view = $this->app->view();
        $view->setData($data);
        $html = $view->fetch('lpb/consolidated_report.php');
        if($filename == '')
            $filename = 'learning_path_report_' . $id . '_' . date('YmdHis');
        $filename .= '.pdf';
        $file = DIR_FILES . '/lpb/' . $filename;
        generatePdf($html,$file);
        return $filename;
    }

    public function generateConsolidatedReport($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $filename = $this->consolidatedReport($oObj,$id);
            $oObj->set(['consolidated_report' => $filename]);
            $oObj->save();
            $res['url'] = HTTP_FILES . '/lpb/' . $filename;
            $res['filename'] = $filename;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function recommendedReport($oObj,$id) {
        $data['submission'] = $oObj->as_array();
        $oCustomer = ORM::for_table('lpb_customers')->find_one($oObj->customer_id);
        if(!$oCustomer)
            throw new Exception('An error occurred while processing your request.');
        $data['customer'] = $oCustomer->as_array();
        $oOrm = ORM::for_table('lpb_customer_submissions')->select_many_expr(['ids' => 'GROUP_CONCAT(id)'],['job_titles' => 'GROUP_CONCAT(DISTINCT job_titles)'])->where('customer_id',$oCustomer->id)->find_one();
        $aIds = array_filter(explode(',', $oOrm->job_titles));
        $data['metaFields'] = CHtml::listData(ORM::for_table('course_meta_fields')->where_in('slug',['category','duration'])->select_many('id','slug')->find_array(),'slug','id');
        $data['jobTitles'] = CHtml::listData(ORM::for_table('job_titles')->where_in('id',$aIds)->find_array(),'id','title');
        $courses = ORM::for_table('courses')
                    ->table_alias('c')
                    ->select_many_expr('c.title','c.course_type','c.publisher',['fields' => 'GROUP_CONCAT(DISTINCT CONCAT(cv.meta_field,":",cv.meta_value))'])
                    ->inner_join('lpb_customer_courses','cc.course_id = c.id','cc')
                    ->left_outer_join('course_meta_fields_values','cv.course_id = c.id AND cv.is_deleted = 0 AND cv.meta_field IN (' . implode(',', array_values($data['metaFields'])) . ')','cv');
        if(!empty($aIds))
            $courses = $courses->left_outer_join('courses_job_title_associations','cj.course_id = c.id AND cj.title_id IN (' . implode(',', $aIds) . ')','cj')->select_expr('GROUP_CONCAT(DISTINCT cj.title_id)','associations');
        $data['courses'] = $courses->where_in('cc.submission_id',array_filter(explode(',', $oOrm->ids)))->group_by('c.id')->order_by_asc('cc.order')->find_array();
        $sTitles = [];
        foreach($aIds as $iId) {
            if(!isset($data['jobTitles'][$iId]))
                continue;
            $sTitles[] = $data['jobTitles'][$iId];
        }
        $data['sTitles'] = implode(', ', array_filter($sTitles));
        $data['no_layout'] = true;
        $view = $this->app->view();
        $view->setData($data);
        $sheets = array();
        $html = $view->fetch('lpb/recommended_path_report.php');
        $filename = 'consolidated_lpb_report_' . $oCustomer->id . '.pdf';
        $file = DIR_FILES . '/lpb/' . $filename;
        generatePdf($html,$file);
        $oOrm = ORM::for_table('lpb_submission_status_log')->create();
        $oOrm->set(['submission_id' => $id,'status' => 'reports_generated','action_at' => date('Y-m-d H:i:s')]);
        $oOrm->save();
        return $filename;
    }

    public function generateRecommendedPathReport($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $filename = $this->recommendedReport($oObj,$id);
            $oObj->set(['recommended_path_report' => $filename]);
            $oObj->save();
            $res['url'] = HTTP_FILES . '/lpb/' . $filename;
            $res['filename'] = $filename;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function submissionCourses($id) {
        $customerId = $this->request->get('customer_id',0);
        if($customerId == 0 && !isset($_SESSION['user_id']))
            $this->app->redirect(HTTP_MAIN_SERVER . 'no-permission');
        $oObj = ORM::for_table('lpb_customer_submissions')->table_alias('lc')
                    ->select_many_expr('c.*','lc.title_names')
                    ->inner_join('lpb_customers','c.id = lc.customer_id','c')
                    ->where('lc.id',$id)
                    ->find_one();
        if(!$oObj)
            throw new Exception('An error occurred while processing your request');
        $aMeta = ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',['category','duration','available_in_lpb'])->find_array();
        $meta = [];
        $lpbMetaId = 0;
        foreach($aMeta as $row) {
            if($row['slug'] == 'available_in_lpb')
                $lpbMetaId = $row['id'];
            else
                $meta[$row['id']] = $row['slug'];
        }
        $aCustomer = array();
        $aJobTitles = ORM::for_table('lpb_customer_submissions')->table_alias('s')
                        ->select_many_expr('jt.id','jt.title',['courses' => 'GROUP_CONCAT(CONCAT(cc.course_id,":",cc.order))'],'jt.publishers')
                        ->inner_join('job_titles','FIND_IN_SET(jt.id,s.job_titles)','jt')
                        ->left_outer_join('lpb_customer_courses','cc.submission_id = s.id AND cc.job_title = jt.id','cc')
                        ->where('s.id',$id)
                        ->group_by('cc.job_title')
                        ->find_array();
        if(!$aJobTitles) {
            $this->app->flash('error','No submission found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'lpb/submission/all');
        }
        $oCourses = ORM::for_table('courses')->table_alias('c')
                        ->select_many_expr('c.id','c.title','c.course_type',['meta' => 'GROUP_CONCAT(CONCAT(cm.meta_field,"|",cm.meta_value))'],'c.image','c.description')
                        ->left_outer_join('course_meta_fields_values','cm.course_id = c.id AND cm.is_deleted = 0 AND cm.meta_field IN (' . implode(',', array_keys($meta)) . ')','cm')
                        ->where('c.is_deleted',0)->where_not_equal('c.title','')->group_by('c.id')->order_by_asc('title');
        if($lpbMetaId > 0)
            $oCourses = $oCourses->inner_join('course_meta_fields_values','cm1.course_id = c.id AND cm1.is_deleted = 0 AND cm1.meta_field = ' . $lpbMetaId,'cm1')->where_raw('(LOWER(cm1.meta_value) = ?)',['yes']);
        $selectedCourses = [];
        foreach ($aJobTitles as $aJobTitle) {
            $coursesData = array();
            $oOrm = clone $oCourses;
            $aCourses = CHtml::listData($oOrm->find_array(),'id',function($row) { return $row; });
            $selectedCourses[$aJobTitle['id']] = [];
            if($aJobTitle['courses'] != '') {
                $courses = explode(',', $aJobTitle['courses']);
                foreach($courses as $course) {
                    $parts = explode(':', $course);
                    if(count($parts) < 2)
                        continue;
                    $selectedCourses[$aJobTitle['id']][$parts[1]] = $parts[0];
                }
            }
            ksort($selectedCourses[$aJobTitle['id']]);
            foreach($aCourses as $courseId => $course) {
                $coursesData[] = ['item' => $course['title'],'value' => $courseId];
            }
            $data['aInlineScript'][] = "
                $(function() {
                    var wrapper = $('.selected-courses-wrapper[data-id=\"" . $aJobTitle['id'] . "\"]');
                    $('.courses-selection',wrapper).transfer({
                        dataArray: JSON.parse('" . str_replace("\u0022","\\\\\"",json_encode($coursesData,JSON_HEX_QUOT | JSON_HEX_APOS)) . "'),
                        tabNameText: 'All ITI Courses',
                        rightTabNameText: 'Selected Courses',
                        callable: function (items) {
                            var wrapper = $('.selected-courses-wrapper[data-id=\"" . $aJobTitle['id'] . "\"]');
                            var ids = [];
                            $.each(items,function(i,item) {
                              ids.push(item.value);
                              if($('.selected-courses-table tr[data-id=\"' + item.value + '\"]',wrapper).length == 0) {
                                $('.selected-courses-table tbody',wrapper).append('<tr data-id=\"' + item.value + '\"><td class=\"text-center\"><input type=\"checkbox\" value=\"' + item.value + '\"></td>' + courseTitles[item.value] + '</tr>');
                              }
                            });
                            var selectedCourses = $('input.course-ids',wrapper).val() != '' ? $('input.course-ids',wrapper).val().split(',') : [];
                            var removedIds = selectedCourses.filter(x => !ids.includes(x));
                            $.each(removedIds,function(i,sId) {
                              if($('.selected-courses-table tr[data-id=\"' + sId + '\"]',wrapper).length > 0) {
                                $('.selected-courses-table tr[data-id=\"' + sId + '\"]',wrapper).remove();
                              }
                            });
                            $('input.course-ids',wrapper).val(ids.join(','));
                        }
                    });
                    $('.selected-courses-table tbody',wrapper).sortable({
                        update: function(e,ui) {
                          selectedCourses = [];
                          $('.selected-courses-table tbody tr:not(.no-courses)',wrapper).each(function() {
                            selectedCourses.push($(this).attr('data-id'));
                          });
                          $('input.course-ids',wrapper).val(selectedCourses.join(','));
                        }
                    });
                });";
        }
        $data['jobTitles'] = $aJobTitles;
        $courseTitles = [];
        foreach ($aCourses as $courseId => $course) {
            $courseMeta = [];
            foreach (explode(',', $course['meta']) as $value) {
                $parts = explode('|', $value);
                if(count($parts) < 2 || $parts[1] == '')
                    continue;
                $courseMeta[$meta[$parts[0]]] = $parts[1];
            }
            $courseTitles[$courseId] = "<td>" . ($course['image'] != '' ? "<img src='" . $course['image'] . "' width='100' />" : '') . "</td><td>" . $course['title'] . "</td><td>" . $course['course_type'] . "</td><td>" . $courseMeta['category'] . "</td><td class='text-center'>" . $courseMeta['duration'] . "</td>";
        }
        $data['courses'] = $courseTitles;
        $data['selectedCourses'] = $selectedCourses;
        $data['header_title'] = 'Learning Path Builder - Submission Courses - ' . $oObj->company_name;
        $data['customer'] = $oObj->as_array();
        if($data['customer']['title_names'] != '')
            $data['customer']['title_names'] = unserialize($data['customer']['title_names']);
        $data['customer_id'] = $customerId;
        $data['aVarScript'][] = "var customerId = " . $customerId . ";"; 
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/course/lpb.js';   
        $data['aCSS'][] = 'assets/vendor/transfer/jquery.transfer.css';
        $data['aScript'][] = 'assets/vendor/transfer/jquery.transfer.js';
        $data['aVarScript'][] = "var courseTitles = JSON.parse('" . str_replace("\u0022","\\\\\"",json_encode($courseTitles,JSON_HEX_QUOT | JSON_HEX_APOS)) . "');";
        $this->app->render('lpb/submission_courses.php',$data);
    }

    public function saveSubmissionCourses($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $oSubmission = ORM::for_table('lpb_customer_submissions')->find_one($id);
            if(!$oSubmission)
                throw new Exception('An error occurred while processing your request, please try again');
            ORM::raw_execute('DELETE FROM lpb_customer_courses WHERE submission_id = ?',[$id]);
            foreach ($params['courses'] as $jobTitle => $courseIds) {
                $sIds = explode(',', $courseIds);
                $rows = [];
                foreach ($sIds as $i => $sId) {
                    $rows[] = '(' . $id . ',' . $jobTitle . ',"' . $sId . '",' . ($i + 1) . ')';
                }
                if(!empty($rows))
                    ORM::raw_execute('INSERT INTO lpb_customer_courses (submission_id,job_title,course_id,`order`) VALUES ' . implode(', ', $rows) . ';');
            }
            $filename = $this->consolidatedReport($oSubmission,$id);
            $oSubmission->set(['consolidated_report' => $filename,'title_names' => (isset($params['title_names']) ? serialize($params['title_names']) : '')]);
            $oSubmission->save();
            $res['success'] =  'Successfully updated course submissions.';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function exportSubmissions() {
        $bError = false;
        $params = $this->request->post();
        try {
            $search = '';
            if(isset($params['wildcard_search'])) {
                $search = $params['wildcard_search'];
                unset($params['wildcard_search']);
            }
            $oOrm = $this->submissionsData($params,$search);
            $aSubmissions = $oOrm->find_array();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=submissions_' . date('YmdHis') . '.csv');
            $output = fopen('php://output', 'w');
            $colNames = [];
            $metaFields = [];
            fputcsv($output, ['Customer Name','Company','Industry','Training Type','Job Titles','Num. Courses','Duration (in Hours)','Submitted On','Assigned To','Status','Consolidated Report','Recommended Path Report']);
            foreach ($aSubmissions as $aSubmission) {
                fputcsv($output, [$aSubmission['full_name'],$aSubmission['company_name'],$aSubmission['industry'],$aSubmission['training'],$aSubmission['job_titles'],$aSubmission['num_courses'],($aSubmission['duration'] > 0 ? number_format(($aSubmission['duration'] / 60),2) : ''),date('m/d/Y h:i A',strtotime($aSubmission['submitted_on'])),$aSubmission['assigned_user'],ucwords(str_replace('_', ' ', $aSubmission['status'])),($aSubmission['consolidated_report'] != '' ? HTTP_FILES . '/lpb/' . $aSubmission['consolidated_report'] : ''),($aSubmission['recommended_path_report'] != '' ? HTTP_FILES . '/lpb/' . $aSubmission['recommended_path_report'] : '')]);
            }
        }
        catch(Exception $ex) {
            $bError = true;
            $this->app->flash('error','An error occurred while processing your request');
        }
        if($bError)
            $this->app->redirect(HTTP_MAIN_SERVER . 'lpb/submission/all');
    }

    public function dashboard() {
        $data['header_title'] = 'Learning Path Builder - Dashboard';
        $meta = ORM::for_table('course_meta_fields')->select('id')->where('slug','duration')->find_one();
        $data['submissions'] = $this->submissionsData([],'')->limit(5)->find_array();
        $rangeMonth = '5';
        if(isset($_COOKIE['lpb_dashboard_month'])) {
            $rangeMonth = $_COOKIE['lpb_dashboard_month'];
            unset($_COOKIE['lpb_dashboard_month']); 
            setcookie('lpb_dashboard_month', null, -1, '/');
        }
        $range = '';
        if($rangeMonth == 'custom') {
            $rangeText = $_COOKIE['lpb_dashboard_range'];
            unset($_COOKIE['lpb_dashboard_range']); 
            setcookie('lpb_dashboard_range', null, -1, '/');
            $range = explode(' - ', $rangeText);
            $range = [date('Y-m-d',strtotime($range[0])),date('Y-m-d',strtotime($range[1]))];
        }
        $startDate = $rangeMonth != 'custom' ? date('Y-m-01',strtotime('-' . $rangeMonth . ' months')) : $range[0];
        $endDate = $rangeMonth != 'custom' ? date('Y-m-d') : $range[1];
        $aStatus = ['pending','assigned','reports_generated'];
        foreach($aStatus as $status) {
            $aChart[$status] = CHtml::listData(ORM::for_table('lpb_customer_submissions')->table_alias('s')->select_many_expr(['month' => 'DATE_FORMAT(sl.`action_at`,"%Y-%m")'],['count' => 'COUNT(DISTINCT sl.submission_id)'])->inner_join('lpb_submission_status_log','sl.submission_id = s.id','sl')->where('sl.status',$status)->where_gte('sl.action_at',$startDate)->where_lte('sl.action_at',$endDate)->group_by_expr('`month`')->find_array(),'month','count');
        }
        $months = [];
        $start = strtotime($startDate);
        $end = strtotime($endDate);
        $datasets = [];
        while ($start < $end) {
            $months[] = date('M y',$start);
            $monthDate = date('Y-m',$start);
            foreach ($aStatus as $status) {
                if(!isset($datasets[$status]))
                    $datasets[$status] = [];
                $datasets[$status][] = isset($aChart[$status][$monthDate]) ? $aChart[$status][$monthDate] : 0;
            }
            $start = strtotime('+1 month',$start);
        }
        $assigned = CHtml::listData(ORM::for_table('lpb_customer_submissions')->table_alias('s')->select_many_expr('u.name',['count' => 'COUNT(DISTINCT s.id)'])->inner_join('users','u.id = s.assigned_to AND u.is_deleted = 0','u')->where_gte('s.submitted_on',$startDate)->where_lte('s.submitted_on',$endDate)->group_by('u.id')->order_by_asc('u.name')->find_array(),'name','count');
        $jobTitles = CHtml::listData(ORM::for_table('lpb_customer_submissions')->table_alias('s')->select_many_expr('jt.title',['count' => 'COUNT(DISTINCT s.id)'])->inner_join('job_titles','FIND_IN_SET(jt.id,s.job_titles)','jt')->where_gte('s.submitted_on',$startDate)->where_lte('s.submitted_on',$endDate)->group_by('jt.id')->order_by_asc('jt.title')->find_array(),'title','count');
        $data['aScript'][] = 'assets/vendor/chart.js/Chart.bundle.min.js';
        $data['aInlineScript'][] = '
            var ctx = document.getElementById("statusBarChart").getContext("2d");
            var labels = JSON.parse(\'' . json_encode($months) . '\');
            var datasets = JSON.parse(\'' . json_encode($datasets) . '\');
            var data = {
              labels: labels,
              datasets: [{
                label: "Pending",
                backgroundColor: "#f6c23e",
                data: datasets["pending"]
              }, {
                label: "Assigned",
                backgroundColor: "#36b9cc",
                data: datasets["assigned"]
              }, {
                label: "Reports Generated",
                backgroundColor: "#1cc88a",
                data: datasets["reports_generated"]
              }]
            };
            new Chart(ctx, {
              type: "bar",
              data: data,
              options: {
                maintainAspectRatio: false,
                scales: {
                    yAxes: [{
                        ticks: {
                            min: 0,
                            precision: 0
                        }
                    }]
                },
                onClick: function(e) {
                }
              }
            });
        ';
        $data['aInlineScript'][] = '
            new Chart(document.getElementById("assignedChart").getContext("2d"), {
              type: "horizontalBar",
              data: {
                  labels: JSON.parse(\'' . json_encode(array_keys($assigned)) . '\'),
                  datasets: [{
                    label: "Representative",
                    backgroundColor: "#36b9cc",
                    data: JSON.parse(\'' . json_encode(array_values($assigned)) . '\')
                  }]
              },
              options: {
                maintainAspectRatio: false,
                scales: {
                    xAxes: [{
                        ticks: {
                            min: 0,
                            precision: 0
                        }
                    }]
                },
              }
            });
        ';
        $data['aInlineScript'][] = '
            new Chart(document.getElementById("jobTitleChart").getContext("2d"), {
              type: "horizontalBar",
              data: {
                  labels: JSON.parse(\'' . json_encode(array_keys($jobTitles)) . '\'),
                  datasets: [{
                    label: "Job Title",
                    backgroundColor: "#36b9cc",
                    data: JSON.parse(\'' . json_encode(array_values($jobTitles)) . '\')
                  }]
              },
              options: {
                maintainAspectRatio: false,
                scales: {
                    xAxes: [{
                        ticks: {
                            min: 0,
                            precision: 0
                        }
                    }]
                },
              }
            });
        ';
        $data['rangeMonth'] = $rangeMonth;
        $data['dateRange'] = $range != '' ? $rangeText : date('m/d/Y',strtotime('last month')) . ' - ' . date('m/d/Y');
        $data['rangeText'] = ($rangeMonth != 'custom' ? ($rangeMonth > 1 ? 'Last ' . ($rangeMonth + 1) . ' Months' : ($rangeMonth == 0 ? 'Current Month' : 'Last Month')) : $rangeText);
        $data['aScript'][] = 'assets/js/lpb/dashboard.js';
        $data['aScript'][] = 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js';
        $data['aCSS'][] = 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css';
        $this->app->render('lpb/dashboard.php',$data);
    }

    public function categories() {
        $data['header_title'] = 'Learning Path Categories';
        $data['aCategories'] = ORM::for_table('job_title_categories')->table_alias('jc')->select_many_expr('jc.id','jc.title','jc.emails',['num_titles' => 'COUNT(DISTINCT jt.id)'])->left_outer_join('job_titles','FIND_IN_SET(jc.id,jt.category_ids)','jt')->where('jc.is_deleted',0)->group_by('jc.id')->order_by_asc('jc.title')->find_array();
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/lpb/category.js';
        $this->app->render('lpb/categories.php',$data);
    }

    public function saveCategory() {
        $res = array();
        try {
            $params = $this->request->post();
            $id = $params['id'];
            $bInsert = $id == 0;
            $oDuplicate = ORM::for_table('job_title_categories')->where('title',$params['title']);
            if(!$bInsert)
                $oDuplicate = $oDuplicate->where_not_equal('id',$id);
            $oDuplicate = $oDuplicate->find_one();
            if($oDuplicate)
                throw new Exception('Duplicate entry, category already exists');
            if(!$bInsert) {
                $oCategory = Model::factory('LearningPathCategory')->find_one($id);
                if(!$oCategory)
                    throw new Exception('An error occurred while processing your request, please try again');
            }
            else
                $oCategory = Model::factory('LearningPathCategory')->create();
            unset($params['id']);
            $oCategory->setFields($params);
            $oCategory->save();
            if ($oCategory->hasErrors())
                throw new Exception(CHtml::errorSummary($oCategory));
            $res['success'] =  'Category ' . ($bInsert ? 'added' : 'saved') . ' successfully';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
            $res['error'] = strpos($message, '1062 Duplicate entry') === false ? $message : 'Duplicate entry, category already exists';
        }
        echo json_encode($res);
    }

    public function deleteCategory($id) {
        $res = array();
        try {
            $oObj = Model::factory('LearningPathCategory')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oObj->is_deleted = 1;
            $oObj->save();
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }
}