<?php

class ControllerClient extends BaseController {

	public function list() {   
        $data['header_title'] = 'Customers';
        if(isset($_SESSION['customer_filters']))
            $data['filters'] = $_SESSION['customer_filters'];
        $data['aScript'][] = 'assets/js/client/list.js';
        $this->app->render('client/list.php',$data);
    }

    public function listCustomers() {
        $params = $this->app->request()->post();
        try {
            $_SESSION['customer_filters'] = $params;
            $aCustomers = ORM::for_table('customers')->table_alias('c')->select_many_expr('c.*',['instance_id' => 'ci.id'],'ci.domain')->left_outer_join('customer_instances','c.id = ci.customer_id AND ci.is_deleted = 0','ci')->where('c.is_deleted',0);
            $fields = array('name','frequency','delivery_type','file_type');
            foreach($fields as $field) {
                if(isset($params[$field]) && $params[$field] != '' && $params[$field] != '-1') {
                    if($field == 'name')
                        $aCustomers = $aCustomers->where_raw('(c.name = "%' . $params[$field] . '%" OR c.panorama_name LIKE "%' . $params[$field] . '%"');
                    else
                        $aCustomers = $aCustomers->where($field,$params[$field]);
                }
            }
            $view = $this->app->view();
            $view->setData(array('customers' => $aCustomers->find_array(),'has_edit_permission' => $params['has_edit_permission']));
            $res['html'] = $view->fetch('client/table.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function form($id = 0) {
        $data['header_title'] = 'Customers';
        $bInsert = $id == 0;
        $data['id'] = $id;
        $aCustomer = array();
        if(!$bInsert) {
            $oCustomer = Model::factory('Customer')->find_one($id);
            if(!$oCustomer) {
                $this->app->flash('error','No Customer found');
                $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
            }
            $aCustomer = $oCustomer->as_array();
        }
        $data['customer'] = $aCustomer;
        $data['aPublisher'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_equal('publisher','ITI')->where_raw('IFNULL(publisher,"") != ""')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['aCountries'] = CHtml::listData(ORM::for_table('countries')->select('name')->find_array(),'name','name');
        $data['defaultCountry'] = $this->app->siteConfig->get('company_information','default_country');
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/client/form.js';
        $this->app->render('client/form.php',$data);
    }

    public function save($id = 0) {
        $res = array();
        try {
            $params = $this->app->request()->post();
            $bInsert = $id == 0;
            if(!$bInsert) {
                $oClient = Model::factory('Customer')->find_one($id);
                if(!$oClient)
                    throw new Exception('An error occurred while processing your request');
            }
            else
                $oClient = Model::factory('Customer')->create();
            $params['publishers'] = isset($params['publisher']) && !empty($params['publisher']) ? implode(',', $params['publisher']) : '';
            $oClient->setFields($params);
            $oClient->save();
            if ($oClient->hasErrors())
                throw new Exception(CHtml::errorSummary($oClient));
            $res['success'] = 'Customer ' . ($bInsert ? 'added' : 'updated') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function delete($id) {
        $res = array();
        try {
            $oObj = Model::factory('Customer')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oObj->is_deleted = 1;
            $oObj->save();
            if ($oObj->hasErrors())
                throw new Exception(CHtml::errorSummary($oObj));
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function reportConfig($id = 0) {
        if($id == 0) {
            if($_SESSION['panorama_id'] == 0) {
                $this->app->flash('error',"You don't have the required permissions to view this page");
                $this->app->redirect(HTTP_MAIN_SERVER . 'dashboard');
            }
            $id = $_SESSION['panorama_id'];
        }
        $oCustomer = Model::factory('Customer')->find_one($id);
        if(!$oCustomer) {
            $this->app->flash('error','No Customer found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
        }
        $data['header_title'] = 'Report Configurations - ' . $oCustomer->name;
        $data['aConfigs'] = ORM::for_table('customer_reports')->where('customer_id',$id)->where('is_deleted',0)->find_array();
        $data['aReports'] = $this->app->siteConfig->get('company_information','reports');
        foreach ($data['aReports'] as $key => $value) {
            $data[$key . '_filters'] = CHtml::listData(ORM::for_table($key . '_filters')->find_array(),'report_id',function($row) { return $row; });
        }
        $data['aContent'] = CHtml::listData(ORM::for_table('content_actions_log')->distinct()->select('content_title')->where_not_equal('content_title','')->where('customer_id',$id)->find_array(),'content_title','content_title');
        $data['aContentType'] = CHtml::listData(ORM::for_table('content_actions_log')->distinct()->select('content_type')->where_not_equal('content_type','')->where('customer_id',$id)->find_array(),'content_type','content_type');
        $data['aType'] = CHtml::listData(ORM::for_table('content_actions_log')->distinct()->select('type')->where_not_equal('type','')->where('customer_id',$id)->find_array(),'type','type');
        $data['aSource'] = CHtml::listData(ORM::for_table('content_actions_log')->distinct()->select('source')->where_not_equal('source','')->where('customer_id',$id)->find_array(),'source','source');
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->distinct()->select('email')->where('customer_id',$id)->find_array(),'email','email');
        $data['aCertSources'] = CHtml::listData(ORM::for_table('certificates_log')->distinct()->select('source')->where_not_equal('source','')->where('customer_id',$id)->find_array(),'source','source');
        $data['aCertCourses'] = CHtml::listData(ORM::for_table('courses')->table_alias('c')->distinct()->select_many('c.title','c.sku')->inner_join('certificates_log','cl.course_name = c.title','cl')->where_not_equal('cl.course_name','')->where('cl.content_type','course')->where('cl.customer_id',$id)->find_array(),'title',function($row) { return ($row['sku'] != '' ? $row['sku'] . ' - ' : '') . $row['title']; });
        $data['aCertLearningPath'] = CHtml::listData(ORM::for_table('certificates_log')->distinct()->select('learning_path')->where_not_equal('learning_path','')->where('customer_id',$id)->find_array(),'learning_path','learning_path');
        $data['aPages'] = CHtml::listData(ORM::for_table('assesment_results_overview')->distinct()->select('page_title')->where_not_equal('page_title','')->where('customer_id',$id)->find_array(),'page_title','page_title');
        $data['aAssesmentCourses'] = CHtml::listData(ORM::for_table('courses')->table_alias('c')->distinct()->select_many('c.title','c.sku','c.id')->inner_join('assesment_results_overview','a.course_id = c.id','a')->where('a.customer_id',$id)->order_by_asc('c.title')->find_array(),'id',function($row) { return ($row['sku'] != '' ? $row['sku'] . ' - ' : '') . $row['title']; });
        $data['aAwardTypes'] = CHtml::listData(ORM::for_table('awards')->distinct()->select('award_type_label')->where_not_equal('award_type_label','')->where('customer_id',$id)->find_array(),'award_type_label','award_type_label');
        $data['aLicenses'] = CHtml::listData(ORM::for_table('learner_log')->distinct()->select('license_name')->where_not_equal('license_name','')->where('customer_id',$id)->find_array(),'license_name','license_name');
        $data['aLearnerContent'] = CHtml::listData(ORM::for_table('learner_content_progress')->distinct()->select('title')->where_not_equal('title','')->where('customer_id',$id)->find_array(),'title','title');
        $data['aLearningPath'] = CHtml::listData(ORM::for_table('learning_path_actions_log')->distinct()->select('learning_path')->where_not_equal('learning_path','')->where('customer_id',$id)->find_array(),'learning_path','learning_path');
        $data['aLearningPathType'] = CHtml::listData(ORM::for_table('learning_path_actions_log')->distinct()->select('type')->where_not_equal('type','')->where('customer_id',$id)->find_array(),'type','type');
        $data['aLearningPathSource'] = CHtml::listData(ORM::for_table('learning_path_actions_log')->distinct()->select('source')->where_not_equal('source','')->where('customer_id',$id)->find_array(),'source','source');
        $data['aContentGroup'] = CHtml::listData(ORM::for_table('testimonial_log')->distinct()->select('content_group')->where_not_equal('content_group','')->where('customer_id',$id)->find_array(),'content_group','content_group');
        $data['id'] = $id;
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/report.php',$data);
    }

    public function saveConfig($customerId = 0) {
        $res = array();
        ORM::get_db()->beginTransaction();
        try {
            if($customerId == 0) {
                if($_SESSION['panorama_id'] == 0) {
                    $this->app->flash('error',"You don't have the required permissions to view this page");
                    $this->app->redirect(HTTP_MAIN_SERVER . 'dashboard');
                }
                $customerId = $_SESSION['panorama_id'];
            }
            $params = $this->app->request()->post();
            $id = $params['id'];
            unset($params['id']);
            $bInsert = $id == 0;
            $filterTbl = str_replace(' ','',ucwords(str_replace('_', ' ', $params['report']))) . 'Filter';
            if(!$bInsert) {
                $oObj = Model::factory('CustomerReport')->find_one($id);
                if(!$oObj)
                    throw new Exception('An error occurred while processing your request');
                $oFilter = Model::factory($filterTbl)->where('report_id',$id)->find_one();
            }
            else
                $oObj = Model::factory('CustomerReport')->create();
            $params['customer_id'] = $customerId;
            $dateTypes = array('daily' => 'day','weekly' => 'week','monthly' => 'month');
            $params['run_date'] = date('Y-m-d');
            if(isset($params['time']) && $params['time'] != '')
                $params['time'] = date('H:i:s',strtotime($params['time']));
            if($params['delivery_type'] == 'web_api')
                $params['time'] = $params['frequency'] = null;
            $oObj->setFields($params);
            $oObj->save();
            if ($oObj->hasErrors())
                throw new Exception(CHtml::errorSummary($oObj));
            if($bInsert)
                $id = $oObj->id();
            if(!$oFilter)
                $oFilter = Model::factory($filterTbl)->create();
            $filters = $params['filters'][$params['report']];
            foreach ($oFilter->_fields as $field) {
                if($field == 'id' || $field == 'report_id')
                    continue;
                $val = isset($filters[$field]) ? $filters[$field] : '';
                if(is_array($val) && !empty($val))
                    $val = implode(',', $val);
                $oFilter->{$field} = $val;
            }
            $oFilter->report_id = $id;
            $oFilter->save();
            if ($oFilter->hasErrors())
                throw new Exception(CHtml::errorSummary($oFilter));
            ORM::get_db()->commit();
            $res['success'] = 'Report configuration ' . ($bInsert ? 'added' : 'updated') . ' successfully';
        }
        catch(Exception $ex) {
            ORM::get_db()->rollBack();
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteConfig($id) {
        $res = array();
        try {
            $oObj = Model::factory('CustomerReport')->find_one($id);
            if(!$oObj)
                throw new Exception('ID provided is incorrect');
            $oObj->is_deleted = 1;
            $oObj->save();
            if ($oObj->hasErrors())
                throw new Exception(CHtml::errorSummary($oObj));
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function testDeliveryType($type) {
        $res = array();
        try {
            $params = $this->request->post();
            $func = 'test' . str_replace(' ','',ucwords(str_replace('_', ' ', $type)));
            $res['success'] = $this->$func($params);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function testSftp($params) {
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
            throw new Exception('Could not establish connection to the SFTP server');
        $sftp = new sftpData($config);
        if(!$sftp->sftp_is_dir(rtrim($config['directory_path'],'/')))
            throw new Exception('Host connected successfully, but directory path does not exist on the host');
        return 'SFTP connection successful';
    }

    public function testWebHook($params) {
        if(!isset($params['hook_url']) || $params['hook_url'] == '')
            throw new Exception('URL is not well formed or unsupported');
        $url = $params['hook_url'];
        if (filter_var($url, FILTER_VALIDATE_URL) === FALSE)
            throw new Exception('URL is not well formed or unsupported');
        $header = get_headers($url)[0];
        if(!strpos($header,"200 OK"))
            throw new Exception('URL does not exist, returned response header of "' . $header . '"');
        return 'URL is valid';
    }

    public function courses($id) {
        $oCustomer = Model::factory('Customer')->find_one($id);
        if(!$oCustomer) {
            $this->app->flash('error','No Customer found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
        }
        $data['header_title'] = $oCustomer->name . ' - Courses';
        $data['aPublisher'] = array_merge(['ITI'],explode(',', $oCustomer->publishers));
        $data['id'] = $id;
        $data['aScript'][] = 'assets/js/course/list.js';
        $this->app->render('client/courses.php',$data);
    }

    public function listClientCourses($id) {
        $params = $this->app->request()->post();
        $res =  array(
            "draw" => intval($params['draw']),
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array()
        );
        try {
            $filters = $params['filters'];
            unset($params['filters']);
            $customFields = ['topic','language','resource-type'];
            $aCourses = ORM::for_table('courses')->table_alias('c')
                        ->select_many_expr('c.id','c.title','c.publisher','c.price',['custom_values' => 'GROUP_CONCAT(CONCAT(cc.title,":",cc.value) SEPARATOR "|")'],['selected' => 'IF(co.id IS NULL,0,1)'])
                        ->left_outer_join('course_custom_fields','cc.course_id = c.id AND cc.title IN ("' . implode('","', $customFields) . '")','cc')
                        ->left_outer_join('customer_courses','co.course_id = c.id AND co.customer_id = ' . $id,'co')
                        ->where('c.is_deleted',0)
                        ->where('c.status','published')
                        ->group_by('c.id');
            if(isset($filters['publisher']) && $filters['publisher'] != '')
                $aCourses = $aCourses->where('c.publisher',$filters['publisher']);
            else
                $aCourses = $aCourses->where_in('c.publisher',array_filter(explode(',', $filters['publishers'])));
            if($filters['selected'] == 1)
                $aCourses = $aCourses->where_not_null('co.id');
            else if($filters['selected'] == 0)
                $aCourses = $aCourses->where_null('co.id');
            $search = (isset($params['search']) && $params['search']['value'] != '' ? $params['search']['value'] : '');
            if ($search != '') {
                $term = '%' . trim(strtolower($search)) . '%';
                $aCourses = $aCourses->where_raw('(' . implode(' OR ',['c.title LIKE ?','c.publisher LIKE ?','cc.value LIKE ?']) . ')',[$term,$term,$term]);
                unset($params['search']);
            }
            $iIdx = 0;
            $columns = [
                ['db' => 'id','dt' => $iIdx++,'formatter' => function($val, $row) {
                    $html = '<input type="checkbox" class="btn-select-course" data-id="' . $val . '" ' . ($row['selected'] == 1 ? 'checked' : '') . ' />';
                    return $html;
                }],
                ['db' => 'publisher','dt' => $iIdx++],
                ['db' => 'title','dt' => $iIdx++],
                ['db' => 'price','dt' => $iIdx++,'formatter' => function($val) {
                    return '$' . number_format(($val / 100),2);
                }]
            ];
            foreach ($customFields as $field) {
                $columns[] = ['db' => 'custom_values','dt' => $iIdx++,'formatter' => function($val) use ($field) {
                    $vals = explode('|', $val);
                    $return = '';
                    foreach ($vals as $val) {
                        $parts = explode(':', $val);
                        if($field == $parts[0]) {
                            $return = $parts[1];
                            break;
                        }
                    }
                    return $return;
                }];
            }
            $res = DTHelper::DT_simple($params,$aCourses, $columns,'courses',true,true);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function selectCourse($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $query = 'INSERT IGNORE INTO customer_courses (customer_id,course_id) SELECT ?,c.id FROM courses c';
            $customFields = ['topic','language','resource-type'];
            $search = (isset($params['search']) && $params['search'] != '' ? trim($params['search']) : '');
            if($search != '')
                $query .= ' LEFT OUTER JOIN course_custom_fields cc ON cc.course_id = c.id AND cc.title IN ("' . implode('","', $customFields) . '")';
            $query .= ' WHERE c.status = ? AND c.is_deleted = 0';
            $queryParams = [$id,'published'];
            if(isset($params['courseId']) && $params['courseId'] != '') {
                $query .= ' AND c.id = ?'; 
                $queryParams[] = $params['courseId'];
            }
            else {
                if(isset($params['publisher']) && $params['publisher'] != '')
                    $query .= ' AND c.publisher = "' . $params['publisher'] . '"';
                else if(isset($params['publishers']) && !empty($params['publishers']))
                    $query .= ' AND c.publisher IN ("' . implode('","', array_filter(explode(',', $params['publishers']))) . '")'; 
                if($search != '') {
                    $term = '%' . trim(strtolower($search)) . '%';
                    $query .= ' AND (c.title LIKE ? OR c.publisher LIKE ? OR cc.value LIKE ?)';
                    $queryParams = array_merge($queryParams,[$term,$term,$term]);
                }
            }
            ORM::raw_execute($query,$queryParams);
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function unselectCourse($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $query = 'DELETE cc FROM customer_courses cc INNER JOIN courses c ON c.id = cc.course_id';
            $customFields = ['topic','language','resource-type'];
            $search = (isset($params['search']) && $params['search'] != '' ? trim($params['search']) : '');
            if($search != '')
                $query .= ' LEFT OUTER JOIN course_custom_fields ccc ON ccc.course_id = c.id AND ccc.title IN ("' . implode('","', $customFields) . '")';
            $query .= ' WHERE cc.customer_id = ?';
            $queryParams = [$id];
            if(isset($params['courseId']) && $params['courseId'] != '')
                $query .= ' AND c.id = "' . $params['courseId'] . '"';
            else {
                if(isset($params['publisher']) && $params['publisher'] != '')
                    $query .= ' AND c.publisher = "' . $params['publisher'] . '"';
                else if(isset($params['publishers']) && !empty($params['publishers']))
                    $query .= ' AND c.publisher IN ("' . implode('","', array_filter(explode(',', $params['publishers']))) . '")';
                if($search != '') {
                    $term = '%' . trim(strtolower($search)) . '%';
                    $query .= ' AND (c.title LIKE ? OR c.publisher LIKE ? OR ccc.value LIKE ?)';
                    $queryParams = array_merge($queryParams,[$term,$term,$term]);
                }
            }
            ORM::raw_execute($query,$queryParams);
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function instance($id) {
        $bInsert = $id == 0;
        $data['id'] = $id;
        $aCustomer = array();
        $oCustomer = Model::factory('Customer')->where('is_deleted',0)->find_one($id);
        if(!$oCustomer) {
            $this->app->flash('error','No Customer found');
            $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
        }
        $oInstance = ORM::for_table('customer_instances')->where('customer_id',$id)->find_one();
        if($oInstance) {
            $this->app->flash('error','Instance has already been created for this customer/panorama');
            $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
        }
        $aCustomer = $oCustomer->as_array();
        $data['customer'] = $aCustomer;
        $data['header_title'] = $aCustomer['name'] . ' - Create Instance';
        $data['password'] = substr(uniqid(), 0,8);
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/instance.php',$data);
    }

    public function createInstance($id) {
        $res = array();
        ORM::get_db()->beginTransaction();
        try {
            $params = $this->request->post();
            $oObj = ORM::for_table('customer_instances')->create();
            if(isset($_FILES['logo']) && !empty($_FILES['logo'])) {
                $attachment =  $_FILES['logo'];
                $name = date('YmdHis') . '_' . $attachment['name'];
                $attachment['new_name'] = $name;
                $result = uploadFile($attachment, 'logos');
                if(isset($result['success']))
                    $params['logo'] = $name;
            }
            $params['created_at'] = $_SESSION['user_id'];
            $params['created_by'] = date('Y-m-d H:i:s');
            unset($params['csrf_token']);
            $oObj->set($params);
            $oObj->save();
            if(isset($params['logo']) && $params['logo'] != '')
                $params['logo'] = HTTP_FILES . '/logos/' . $params['logo'];
            $fields = ['domain' => $params['domain'] . '.learninghubstore.com','customer_id' => $id];
            $fieldKeys = ['name','email','password','logo'];
            foreach ($fieldKeys as $fieldKey)
                $fields['customer_' . $fieldKey] = (isset($params[$fieldKey]) ? $params[$fieldKey] : '');
            $response = callService('POST','http://20.185.230.105:5000/create_instance',json_encode($fields));
            if(isset($response[['error']]) && $response['error'] == 1)
                throw new Exception($response['msg']);
            $res['success'] = 'Process initiated for instance creation.';
            ORM::get_db()->commit();
        }
        catch(Exception $ex) {
            ORM::get_db()->rollBack();
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function bulkAssignment($id) {
        $data = ['aCourses' => [],'aPaths' => []];
        $data['header_title'] = 'Bulk Course Assignment';
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->select_many('id','first_name','last_name','email')->where('customer_id',$id)->where('is_disabled',0)->where_not_null('learner_id')->where('role_type','Learner')->find_array(),'id',function($row) { return trim($row['first_name'] . ' ' . $row['last_name']) . ' - ' . $row['email']; });
        $courses = ORM::for_table('customers')->select_many('c.id','c.title','c.course_type')->table_alias('co')->left_outer_join('customer_course_tags','co.customer_id = ct.customer_id','ct')->inner_join('courses','(c.customer_id = co.id OR find_in_set(ct.tag,c.tags))','c')->where('co.id',$id)->where('c.is_deleted',0)->where_not_equal('c.status','archived')->order_by_expr('c.course_type,c.title')->group_by('c.id')->find_array();
        foreach($courses as $course) {
            $key = 'aCourses';
            if($course['course_type'] == 'Learning Path')
                $key = 'aPaths';
            $data[$key][$course['id']] = $course['title'];
        }
        $data['aLicenses'] = CHtml::listData(ORM::for_table('customer_licenses')->table_alias('cl')->select_many('cl.license_id','cl.name')->inner_join('customers','c.customer_id   = cl.customer_id','c')->where('c.id',$id)->order_by_asc('cl.name')->find_array(),'license_id','name');
        $data['aVarScript'][] = 'var customerId = parseInt("' . $id . '");';
        $data['customerId'] = $id;
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/assignment.php',$data);
    }

    public function tempLearnersUpload($tableName,$customerId = 0,$isEvent = false) {
        try {
            if(empty($_FILES) || !isset($_FILES['file']) || $_FILES['file']['name'] == '')
                throw new Exception('An error occurred while uploading the file');
            $bIssueCert = $this->request->get('issue-certificates',0) == 1;
            $handle = fopen($_FILES['file']['tmp_name'], "r");
            $i = 0; 
            $aRows = [];
            $db = ORM::get_db();
            $aLearners = [];
            $offset = $isEvent ? 3 : 0;
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if($i++ == 0 || trim($row[$offset]) == '' || in_array($row[$offset], $aLearners))
                    continue;
                $cols = [];
                for($j = 0;$j < (4 + $offset);$j++) {
                    $colVal = isset($row[$j]) ? trim($row[$j]) : '';
                    if($j > (0 + $offset) && $j < (3 + $offset) && $colVal != '')
                        $colVal = date('Y-m-d',strtotime($colVal));
                    else if($j == (3 + $offset))
                        $colVal = $bIssueCert || $colVal == 'complete' ? 1 : 0;
                    $cols[] = $db->quote(utf8_encode(addslashes($colVal)));
                }
                $aRows[] = ' (NULL,' . implode(',', $cols) . ')';
                $aLearners[] = trim($row[$offset]);
            }
            fclose($handle);
            if(empty($aRows))
                throw new Exception('File does not contain any learners to import');
            if(!$isEvent)
                $this->createLearnersTempTable($tableName);
            else
                $this->createEventLearnersTempTable($tableName);
            ORM::raw_execute('INSERT INTO ' . $tableName . ' (row_id,' . ($isEvent ? 'first_name,last_name,' : '') . 'learner' . ($isEvent ? ',external_customer_id' : '') . ',issue_date,expiry_date,complete_course) VALUES ' . implode(',', $aRows));
            ORM::raw_execute('UPDATE ' . $tableName . ' l INNER JOIN customer_users cu ON cu.customer_id = ' . $customerId . ' AND (cu.user_id = l.learner OR cu.email = l.learner OR cu.external_customer_id = l.learner) SET l.user_id = cu.id');
            $res['filename'] = $_FILES['file']['name'];
            $view = $this->app->view();
            $aLearners = ORM::for_table($tableName)->table_alias('l')->select_many('l.*',['learner_first_name' => 'cu.first_name'],['learner_last_name' => 'cu.last_name'])->left_outer_join('customer_users','cu.customer_id = ' . $customerId . ' AND cu.id = l.user_id','cu')->order_by_asc('l.row_id');
            $res['totalLearners'] = count($aRows); 
            $oCount = clone $aLearners;
            $res['activeLearners'] = $oCount->where_not_null('cu.id')->distinct()->count('cu.id');
            $res['inactiveLearners'] = $res['totalLearners'] - $res['activeLearners'];
            $view->setData(['learners' => $aLearners->find_array(),'event' => $isEvent]);
            $res['html'] = $view->fetch('client/learner_preview.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        return $res;
    }

    public function tempFileUpload($id) {
        $res = $this->tempLearnersUpload('temp_learners_' . $_SESSION['user_id'],$id);
        echo json_encode($res);
    }

    public function createLearnersTempTable($tableName) {
        ORM::raw_execute('DROP TABLE IF EXISTS ' . $tableName);
        ORM::raw_execute('CREATE TABLE ' . $tableName . '(row_id int(11) unsigned NOT NULL AUTO_INCREMENT,learner varchar(255) NULL,issue_date DATE NULL,expiry_date DATE NULL,user_id int(11) unsigned,complete_course BOOL DEFAULT 0 NOT NULL, PRIMARY KEY (row_id)) ENGINE=InnoDB DEFAULT CHARSET=latin1;');
    }

    public function createEventLearnersTempTable($tableName) {
        ORM::raw_execute('DROP TABLE IF EXISTS ' . $tableName);
        ORM::raw_execute('CREATE TABLE ' . $tableName . '(row_id int(11) unsigned NOT NULL AUTO_INCREMENT,first_name varchar(255) NULL,last_name varchar(255) NULL,learner varchar(255) NULL,external_customer_id varchar(255) NULL,issue_date DATE NULL,expiry_date DATE NULL,user_id int(11) unsigned,complete_course BOOL DEFAULT 0 NOT NULL, PRIMARY KEY (row_id)) ENGINE=InnoDB DEFAULT CHARSET=latin1;');
    }

    public function saveBulkAssignment($id) {
        $res = array();
        try {
            $oCustomer = Model::factory('Customer')->find_one($id);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            $params = $this->request->post();
            $tableName = 'temp_learners_' . $_SESSION['user_id'];
            if(!isset($params['fileupload']))
                $this->createLearnersTempTable($tableName);
            if(!empty($params['learners']))
                ORM::raw_execute('INSERT INTO ' . $tableName . '(user_id) VALUES (' . implode('),(', array_unique($params['learners'])) . ');');
            $aSlugs = ['course' => [],'path' => []];
            $bIssueCert = isset($params['certificates']);
            if((isset($params['courseIds']) && !empty($params['courseIds'])) || (isset($params['learningPathIds']) && !empty($params['learningPathIds'])))
                $aSlugs = CHtml::listData(ORM::for_table('courses')->select_many_expr('id','slug',['type' => 'IF(course_type = "Learning Path","path","course")'])->where_in('id',array_merge((isset($params['courseIds']) ? $params['courseIds'] : []),(isset($params['learningPathIds']) ? $params['learningPathIds'] : [])))->where_not_null('slug')->find_array(),'id','slug','type');
            if((isset($params['licenseIds']) && !empty($params['licenseIds'])) || !empty($aSlugs))
                ORM::raw_execute('INSERT INTO sub_licenses_assignment (user_id,sublicenses,courses,learning_paths,replace_license_access,replace_course_access,replace_path_access,complete_course,completion_dates) SELECT user_id,"' . (isset($params['licenseIds']) ? implode(',', $params['licenseIds']) : '') . '","' . implode(',', $aSlugs['course']) . '","' . implode(',', $aSlugs['path']) . '",' . (isset($params['replace_license_access']) ? $params['replace_license_access'] : 0) . ',' . (isset($params['replace_course_access']) ? $params['replace_course_access'] : 0) . ',' . (isset($params['replace_path_access']) ? $params['replace_path_access'] : 0) . ',' . ($bIssueCert ? '"1"' : 'complete_course') . ',\'' . (isset($params['completion_dates']) && !empty($params['completion_dates']) ? serialize($params['completion_dates']) : '') . '\' FROM `' . $tableName . '`;');
            if($bIssueCert) {
                if(isset($params['certificates']['courses']) && !empty($params['certificates']['courses'])) {
                    foreach ($params['certificates']['courses'] as $courseId) {
                        ORM::raw_execute('INSERT INTO issue_certificates (learner_id,resource_id,resource_type,issue_date,expiry_date,added_by,added_at) SELECT cu.user_id,"' . $courseId . '","course",l.issue_date,l.expiry_date,"' . $_SESSION['user_id'] . '",NOW() FROM ' . $tableName . ' l INNER JOIN customer_users cu ON cu.id = l.user_id AND cu.customer_id = ' . $id);
                    }
                }
                if(isset($params['certificates']['paths']) && !empty($params['certificates']['paths'])) {
                    foreach($params['certificates']['paths'] as $pathId) {
                        ORM::raw_execute('INSERT INTO issue_certificates (learner_id,resource_id,resource_type,issue_date,expiry_date,added_by,added_at) SELECT cu.user_id,"' . $pathId . '","learningPath",l.issue_date,l.expiry_date,"' . $_SESSION['user_id'] . '",NOW() FROM ' . $tableName . ' l INNER JOIN customer_users cu ON cu.id = l.user_id AND cu.customer_id = ' . $id);
                    }
                }
            }
            ORM::raw_execute('DROP TABLE ' . $tableName);
            $res['success'] = 'Your assignment job has been queued.';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function queueBulkAssignment($tableName,$params) {
        $aUsers = ORM::for_table('customer_users')->table_alias('cu')->select_many('cu.first_name','cu.last_name','cu.email','cu.external_customer_id')->inner_join($tableName,'l.user_id = cu.id','l')->group_by('cu.id')->find_array();
        $aRows = [];
        $fields = array('firstName' => 'first_name','lastName' => 'last_name','email' => 'email','externalCustomerId' => 'external_customer_id');
        foreach ($aUsers as $aUser) {
            $row = [];
            foreach ($fields as $field => $col) {
                $row[] = $aUser[$col];
            }
            $aRows[] = $row;
        }
        $filename = '/import/assignments/' . $tableName . '_' . date('YmdHis') . '.csv';
        $file = DIR_FILES . $filename;
        $fp = fopen($file, 'w');
        fputcsv($fp, array_keys($fields));
        foreach ($aRows as $row)
            fputcsv($fp, $row);
        fclose($fp);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
        $params['url'] = HTTP_FILES . $filename;
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        $res = json_decode(curl_exec($ch),true);
        curl_close($ch);
    }

    public function learnersDualRole($id) {
        $data['header_title'] = 'Learners  - Assign Dual Role';
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->distinct()->select_many('first_name','last_name','email','learner_id')->where('customer_id',$id)->where_raw('IFNULL(learner_id,"") != ""')->where('role_type','Learner')->find_array(),'learner_id',function($row) { return implode(' ', array_filter([$row['first_name'],$row['last_name'],('(' . $row['email'] . ')')])); });
        $data['aRoles'] = CHtml::listData(ORM::for_table('learner_roles')->find_array(),'slug','title');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/learners_dual.php',$data);   
    }

    public function assignDualRole($id) {
        $res = array();
        try {
            $oCustomer = Model::factory('Customer')->find_one($id);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            $params = $this->request->post();
            if(empty($params['learners']))
                throw new Exception('No learners selected');
            if($params['role'] == '')
                throw new Exception('Role not selected');
            foreach ($params['learners'] as $learner) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $learner . '/makeDualRole');
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['role' => $params['role']]));
                $res = json_decode(curl_exec($ch),true);
                curl_close($ch);
            }
            $res['success'] = 'The dual roles have been assigned to the selected learners.';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function coupons($id) {
        $view = $this->app->view();
        try {
            $view = $this->app->view();
            $view->setData(['coupons' => ORM::for_table('coupons')->where('customer_id',$id)->where('is_deleted',0)->order_by_expr('publisher, expires_on')->find_array()]);
            $res['html'] = $view->fetch('client/coupons.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function coursesSelection() {
        try {
            if(empty($_FILES) || !isset($_FILES['course_file']) || $_FILES['course_file']['name'] == '')
                throw new Exception('An error occurred while uploading the file');
            $handle = fopen($_FILES['course_file']['tmp_name'], "r");
            $i = 0; 
            $iRows = 0;
            $aNames = ['course' => [],'learning_path' => [],'sub_license' => []];
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if($i++ == 0 || trim($row[0]) == '' || trim($row[1]) == '')
                    continue;
                $key = strtolower(str_replace([' ','-'], '_', $row[1]));
                $aNames[$key][] = ['title' => strtolower(trim($row[0])),'completion_date' => (($key == 'course' || $key == 'learning_path') && strtolower($row[2]) == 'complete' ? ($row[3] != '' ? date('Y-m-d',strtotime($row[3])) : date('Y-m-d')) : '')];
                $iRows++;
            }
            fclose($handle);
            if($iRows == 0)
                throw new Exception('File does not contain any rows to import');
            $res = $aNames;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function sublicenseMigration($id) {
        $data = ['aCourses' => [],'aPaths' => []];
        $data['header_title'] = 'Sublicense Migration';
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->select_many('id','first_name','last_name','email')->where('customer_id',$id)->where('is_disabled',0)->where_not_null('learner_id')->where('role_type','Learner')->find_array(),'id',function($row) { return trim($row['first_name'] . ' ' . $row['last_name']) . ' - ' . $row['email']; });
        $courses = ORM::for_table('courses')->select_many('c.id','c.title','c.course_type')->table_alias('c')->where('c.is_deleted',0)->where_not_equal('c.status','archived')->order_by_expr('c.course_type,c.title')->find_array();
        foreach($courses as $course) {
            $key = 'aCourses';
            if($course['course_type'] == 'Learning Path')
                $key = 'aPaths';
            $data[$key][$course['id']] = $course['title'];
        }
        $data['aLicenses'] = CHtml::listData(ORM::for_table('customer_licenses')->table_alias('cl')->select_many('cl.license_id','cl.name')->inner_join('customers','c.customer_id   = cl.customer_id','c')->where('c.id',$id)->order_by_asc('cl.name')->find_array(),'license_id','name');
        $data['aVarScript'][] = 'var customerId = parseInt("' . $id . '");';
        $data['customerId'] = $id;
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/sublicense_migration.php',$data);
    }

    public function issueCertificates($id) {
        $data = ['aCourses' => [],'aPaths' => []];
        $data['header_title'] = 'Issue Certificates';
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->select_many('id','first_name','last_name','email')->where('customer_id',$id)->where('is_disabled',0)->where_not_null('learner_id')->where('role_type','Learner')->find_array(),'id',function($row) { return trim($row['first_name'] . ' ' . $row['last_name']) . ' - ' . $row['email']; });
        $courses = ORM::for_table('customers')->select_many('c.id','c.title','c.course_type')->table_alias('co')->left_outer_join('customer_course_tags','co.customer_id = ct.customer_id','ct')->inner_join('courses','(c.customer_id = co.id OR find_in_set(ct.tag,c.tags))','c')->where('co.id',$id)->where('c.is_deleted',0)->where_not_equal('c.status','archived')->order_by_expr('c.course_type,c.title')->group_by('c.id')->find_array();
        foreach($courses as $course) {
            $key = 'aCourses';
            if($course['course_type'] == 'Learning Path')
                $key = 'aPaths';
            $data[$key][$course['id']] = $course['title'];
        }
        $data['aVarScript'][] = 'var customerId = parseInt("' . $id . '");';
        $data['aVarScript'][] = 'var bIssueCert = 1;';
        $data['customerId'] = $id;
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/issue_certificates.php',$data);
    }

    public function resetProgress($id) {
        $data['header_title'] = 'Reset Course Progress';
        $data['aLearners'] = CHtml::listData(ORM::for_table('customer_users')->select_many('id','first_name','last_name','email')->where('customer_id',$id)->where('is_disabled',0)->where_not_null('learner_id')->where('role_type','Learner')->find_array(),'id',function($row) { return trim($row['first_name'] . ' ' . $row['last_name']) . ' - ' . $row['email']; });
        $data['aCourses'] = CHtml::listData(ORM::for_table('customers')->select_many('c.id','c.title')->table_alias('co')->left_outer_join('customer_course_tags','co.customer_id = ct.customer_id','ct')->inner_join('courses','(c.customer_id = co.id OR find_in_set(ct.tag,c.tags))','c')->where('co.id',$id)->where('c.is_deleted',0)->where_not_equal('c.course_type','Learning Path')->where_not_equal('c.status','archived')->order_by_expr('c.course_type,c.title')->group_by('c.id')->find_array(),'id','title');
        $data['aVarScript'][] = 'var customerId = parseInt("' . $id . '");';
        $data['customerId'] = $id;
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/reset_progress.php',$data);
    }

    public function queueResetProgress($id) {
        $res = array();
        try {
            $oCustomer = Model::factory('Customer')->find_one($id);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            $params = $this->request->post();
            if(empty($params['courseIds']))
                throw new Exception('Courses not selected.');
            $tableName = 'temp_learners_' . $_SESSION['user_id'];
            if(!isset($params['fileupload']))
                $this->createLearnersTempTable($tableName);
            if(!empty($params['learners']))
                ORM::raw_execute('INSERT INTO ' . $tableName . '(user_id) VALUES (' . implode('),(', array_unique($params['learners'])) . ');');
            $rows = [];
            foreach($params['courseIds'] as $courseId)
                ORM::raw_execute('INSERT INTO reset_course_assignment (user_id,course_id) SELECT user_id,"' . $courseId . '" FROM `' . $tableName . '`;');
            $res['success'] = 'Your reset course progress job has been queued.';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

}