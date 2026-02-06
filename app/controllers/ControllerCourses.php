<?php

class ControllerCourses extends BaseController {

	public function list() {
        $data['header_title'] = 'Courses';
        if(isset($_SESSION['course_meta_filters']))
            $data['filters'] = $_SESSION['course_meta_filters'];
        if(isset($_COOKIE['meta_columns_' . $_SESSION['user_id']]))
            $columns = explode(',', $_COOKIE['meta_columns_' . $_SESSION['user_id']]);
        else {
            $columns = ['title','publisher','primary_library','discipline'];
            setcookie('meta_columns_' . $_SESSION['user_id'],implode(',', $columns),time() + 31556926);
        }
        $data['columns'] = $columns;
        $data['aMetaFields'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '"),title')->find_array();
        $data['aFilters'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->order_by_asc('title')->find_array();
        $data['aColumns'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->where_in('slug',$columns)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '")')->find_array();
        $data['aCustomers'] = CHtml::listData(ORM::for_table('customers')->select_many('id','name')->where_not_null('customer_id')->where('is_deleted',0)->order_by_asc('name')->find_array(),'id','name');
        $data['aStatus'] = CHtml::listData(ORM::for_table('courses')->select('status')->distinct()->order_by_asc('status')->find_array(),'status',function($row) { return ucfirst($row['status']); });
        $data['aCourseType'] = CHtml::listData(ORM::for_table('courses')->select_expr('TRIM(course_type)','course_type')->distinct()->order_by_asc('course_type')->where_not_null('course_type')->find_array(),'course_type','course_type');
        $data['aPublisher'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['aAuthor'] = CHTML::listData(ORM::for_table('courses')->select('display_author')->distinct()->where_not_null('display_author')->order_by_asc('display_author')->find_array(),'display_author','display_author');
        $data['aCSS'][] = '//code.jquery.com/ui/1.13.1/themes/base/jquery-ui.css';
        $data['aScript'][] = 'assets/js/course/list.js';
        $data['aScript'][] = 'https://code.jquery.com/ui/1.13.1/jquery-ui.js';
        $this->app->render('course/list.php',$data);
    }

    public function coursesData($filters,$search,$columns,$bLPB) {
        $metaSlugs = $columns;
        if($bLPB)
            $metaSlugs[] = 'available_in_lpb';
        $aMeta = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',$metaSlugs)->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '")')->find_array(),'slug','id');
        if($bLPB) {
            $lpbMetaId = isset($aMeta['available_in_lpb']) ? $aMeta['available_in_lpb'] : 0;
            unset($aMeta['available_in_lpb']);
        }
        $aMetaFields = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where('is_deleted',0)->where('ti_field',0)->order_by_asc('title')->find_array(),'slug','id');
        $aTIFields = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where('is_deleted',0)->where('ti_field',1)->order_by_asc('title')->find_array(),'slug','id');
        $aColumns = ['ti' => [],'meta' => []];
        foreach ($columns as $col) {
            if(isset($aTIFields[$col])) {
                $aColumns['ti'][] = 'c.' . $col;
                if($col == 'title')
                    $aColumns['ti'][] = 'c.description';
            }
            else if(isset($aMetaFields[$col]))
                $aColumns['meta'][] = $aMetaFields[$col];
        }
        $aColumns['ti'][] = 'c.id';
        $aCourses = ORM::for_table('courses')->table_alias('c')
                        ->select_many_expr(...$aColumns['ti']);
        if(!empty($aColumns['meta']))
            $aCourses = $aCourses->left_outer_join('course_meta_fields_values','cm.course_id = c.id AND cm.is_deleted = 0 AND cm.meta_field IN ( ' . implode(',', array_filter($aColumns['meta'])) . ')','cm')->select_many_expr(['fields' => 'GROUP_CONCAT(DISTINCT CONCAT(cm.meta_field,"|;",cm.meta_value) SEPARATOR "$;$")'],['titles' => 'GROUP_CONCAT(DISTINCT jt.title SEPARATOR "<br/>")']);
        $aCourses = $aCourses->left_outer_join('course_meta_fields_values','cm1.course_id = c.id AND cm1.is_deleted = 0','cm1')
                        ->left_outer_join('courses_job_title_associations','cj.course_id = c.id','cj')
                        ->left_outer_join('job_titles','jt.id = cj.title_id','jt')
                        ->where('c.is_deleted',0)
                        ->where_not_equal('c.title','')
                        ->group_by('c.id');
        $sOrder = 'c.title';
        $aMetaFilters = [];
        foreach ($filters as $field => $filter) {
            if(strpos($field, '_operator') !== false || $field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission')
                continue;
            if($field == 'filter_job_title') {
                if(!empty($filter)) {
                    $aCourses = $aCourses->where('cj.title_id',$filter);
                    $sOrder = 'cj.order';
                }
                continue;
            }
            $filter = trim($filter);
            if($filter == '' || $filter == '-1')
                continue;
            $operator = isset($filters[$field . '_operator']) ? $filters[$field . '_operator'] : '=';
            if($field == 'tags') {
                $tags = explode(',', trim($filter));
                $clause = [];
                foreach ($tags as $tag) {
                    $tag = '%' . $tag . '%';
                    $clause[] = 'c.tags ' . $operator . ' "' . $tag . '"';
                }
                $aCourses = $aCourses->where_raw('(' . implode(' OR ', $clause) . ')');
            }
            else {
                if($operator == 'LIKE' || $operator == 'NOT LIKE')
                    $filter = '%' . $filter . '%';
                if($field == 'id')
                    $aCourses = $aCourses->where('c.' . $field,$filter);
                else if(isset($aMetaFields[$field]))
                    $aMetaFilters[] = '(cm1.meta_field = ' . $aMetaFields[$field] . ' AND cm1.meta_value ' . $operator . ' "' . $filter . '")';
                else if(isset($aTIFields[$field]))
                    $aMetaFilters[] = '(c.' . $field . ' ' . $operator . ' "' . $filter . '")';
            }
        }
        if(!$bLPB && (!isset($filters['status']) || $filters['status'] == ''))
            $aCourses = $aCourses->where_in('c.status',['published','draft']);
        if(!empty($aMetaFilters))
            $aCourses = $aCourses->where_raw('(' . implode(' AND ', $aMetaFilters) . ')');
        if ($search != '') {
            $term = '%' . trim(strtolower($search)) . '%';
            $searchQuery = ['c.id LIKE ?'];
            $searchParams = [$term];
            foreach ($aMeta as $slug => $metaId) {
                $searchQuery[] = isset($aMetaFields[$slug]) ? '(cm1.meta_field = ' . $metaId . ' AND cm1.meta_value LIKE ?)' : '(c.' . $slug . ' LIKE ?)';
                $searchParams[] = $term;
            }
            $aCourses = $aCourses->where_raw('(' . implode(' OR ',$searchQuery) . ')',$searchParams);
            unset($params['search']);
        }
        if($bLPB && $lpbMetaId > 0)
            $aCourses = $aCourses->inner_join('course_meta_fields_values','cml.course_id = c.id AND cml.is_deleted = 0 AND cml.meta_field = ' . $lpbMetaId,'cml')->where_raw('(LOWER(cml.meta_value) = ?)',['yes']);
        else
            $aCourses = $aCourses->where_raw('(c.course_type != ? OR (c.course_type = ? AND c.start_date > ?))',['Live In-Person Course','Live In-Person Course',date('Y-m-d 00:00:00')]);
        return $aCourses->order_by_asc($sOrder);
    }

    public function coursesTableData($metaColumns,$bLPB = false) {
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
            if(!$bLPB)
                $_SESSION['course_meta_filters'] = $filters;
            $aMeta = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',$metaColumns)->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $metaColumns) . '")')->find_array(),'slug','id');
            $aTIFields = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where('is_deleted',0)->where('ti_field',1)->order_by_asc('title')->find_array(),'slug','id');
            $aCourses = $this->coursesData($filters,(isset($params['search']) && $params['search']['value'] != '' ? $params['search']['value'] : ''),$metaColumns,$bLPB);
            $iIdx = 0;
            $columns = [];
            if(!$bLPB && $filters['show_actions']) {
                $columns[] = array('db' => 'id','dt' => $iIdx++,'formatter' => function($val, $row) {
                    $html = '<a class="btn btn-primary btn-xs" href="' . HTTP_MAIN_SERVER . 'course/' . $row['id'] . '"><i class="fa fa-edit"></i></a>&nbsp;<a class="btn btn-info btn-xs view-course-meta" href="#" data-href="' . HTTP_MAIN_SERVER . 'course/view/' . $row['id'] . '" data-title="' . $row['title'] . '"><i class="fa fa-eye"></i></a>&nbsp;<a class="btn btn-danger btn-xs btn-delete" data-message="Are you sure you want to delete this course?" href="#" data-href="' . HTTP_MAIN_SERVER . 'course/' . $row['id'] . '"><i class="fa fa-trash"></i></a>';
                    return $html;
                });
            }
            else if($bLPB) {
                $columns = [
                    ['db' => 'id','dt' => $iIdx++,'formatter' => function($val, $row) {
                        return '<input type="checkbox" class="course-checkbox" value="' . $val . '" />';
                    }]
                ];
            }
            foreach ($aMeta as $slug => $metaId) {
                $columns[] = array('db' => 'fields','dt' => $iIdx++,'formatter' => function($val,$row) use ($slug,$metaId,$aTIFields) {
                    if(isset($aTIFields[$slug]) && isset($row[$slug])) {
                        $html = '';
                        switch($slug) {
                            case 'tags':
                                $html = '<span class="badge badge-pill badge-light">' . implode('</span><br/><span class="badge badge-pill badge-light">',explode(',', $row[$slug])) . '</span>';
                                break;
                            case 'price':
                                $html = ($row['price'] > 0 ? '$' . number_format(($row['price'] / 100),2) : ' - ');
                                break;
                            case 'image':
                                $html = ($row['image'] != '' ? '<img src="' . $row['image'] . '" width="200" />' : '');
                                break;
                            case 'title':
                                $html = $row['title'];
                                if($row['description'] != '') {
                                    $desc = str_replace('"', '\"', $row['description']);
                                    $html .= '<div><small class="font-weight-italic" title="' . $desc . '">' . (strlen($desc) > 200 ? substr($desc, 0,200) . '...' : $desc) . '</small></div>';
                                }
                                break;
                            case 'duration':
                            default:
                                $html = $row[$slug];
                                break;
                        }
                        return $html;
                    }
                    $fields = explode('$;$', $val);
                    foreach ($fields as $field) {
                        $parts = explode('|;', $field);
                        if($parts[0] == $metaId)
                            return $parts[1];
                    }
                });
            }
            $res = DTHelper::DT_simple($params,$aCourses, $columns,'courses',true,true);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function listCourses() {
        $metaColumns = explode(',', $_COOKIE['meta_columns_' . $_SESSION['user_id']]);
        $this->coursesTableData($metaColumns);
    }

    public function config($id = '') {
        $data['header_title'] = ($id != '' ? 'Course - Meta Values' : 'Add New Course');
        if($id != '') {
            $data['metaValues'] = CHtml::listData(ORM::for_table('course_meta_fields_values')->select_many('meta_field','meta_value')->where('course_id',$id)->where('is_deleted',0)->find_array(),'meta_field','meta_value');
            $oObj = ORM::for_table('courses')->table_alias('c')->select_many_expr('c.*',['customer_id' => 'cu.name'],['customer' => 'c.customer_id'])->left_outer_join('customers','cu.id = c.customer_id','cu')->where('c.is_deleted',0)->where('c.id',$id)->find_one();
            $data['courseValues'] = $oObj ? $oObj->as_array() : [];
            $data['customValues'] = CHtml::listData(ORM::for_table('course_custom_fields')->where('course_id',$id)->find_array(),'title','value');
        }
        $data['aCustomers'] = CHtml::listData(ORM::for_table('customers')->where('is_deleted',0)->find_array(),'id','name');
        $data['id'] = $id;
        $data['fields'] = CHtml::listData(ORM::for_table('course_meta_fields')->select_many_expr('id','title','slug','field_type',['type' => 'IF(ti_field = 1,"ti","meta")'])->where('is_deleted',0)->order_by_expr('field_type <> "longtext" DESC,title')->find_array(),'id',function($row) { return $row; },'type');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('course/meta.php',$data);
    }

    public function viewMeta($id) {
        $res = [];
        try {
            $data['metaValues'] = CHtml::listData(ORM::for_table('course_meta_fields_values')->select_many('meta_field','meta_value')->where('course_id',$id)->where('is_deleted',0)->find_array(),'meta_field','meta_value');
            $oObj = ORM::for_table('courses')->table_alias('c')->select_many_expr('c.*',['customer_id' => 'cu.name'])->left_outer_join('customers','cu.id = c.customer_id','cu')->where('c.is_deleted',0)->where('c.id',$id)->find_one();
            $data['courseValues'] = $oObj ? $oObj->as_array() : [];
            $data['customValues'] = CHtml::listData(ORM::for_table('course_custom_fields')->where('course_id',$id)->find_array(),'title','value');
            $data['fields'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->order_by_expr('field_type <> "longtext" DESC,title')->find_array();
            $view = $this->app->view();
            $view->setData($data);
            $res['html'] = $view->fetch('course/view.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);        
    }

    public function saveMeta($id = '') {
        $res = array();
        $bInsert = false;
        try {
            $post = $this->request->post();
            if(isset($post['course']) && ($id == '' || $post['course']['manual_add'] == 1)) {
                $course = $post['course'];
                if($id == '') {
                    $bInsert = true;
                    if($course['id'] == '' || $course['title'] == '')
                        throw new Exception('Course ID and/or title cannot be blank');
                    $oCourse = ORM::for_table('courses')->create();
                    $course['slug'] = $course['id'];
                    $course['id'] = generateGUID();
                    $course['created_at'] = date('Y-m-d H:i:s');
                    $course['status'] = 'draft';
                    $course['course_type'] = 'Course';
                    $id = $course['id'];
                }
                else {
                    $oCourse = ORM::for_table('courses')->find_one($id);
                    if(!$oCourse)
                        throw new Exception('An error occurred while processing your request');
                }
                if(isset($_FILES['file']) && !empty($_FILES['file'])) {
                    $attachment =  $_FILES['file'];
                    $name = date('YmdHis') . '_' . $attachment['name'];
                    $attachment['new_name'] = $name;
                    $result = uploadFile($attachment, 'courses');
                    if(isset($result['success']))
                        $course['image'] = HTTP_FILES . '/courses/' . $name;
                }
                $oCourse->set($course);
                $oCourse->save();
            }
            $fields = $post['fields'];
            $rows = [];
            $date = date('Y-m-d H:i:s');
            foreach($fields as $field => $value)
                $rows[] = '("' . $id . '",' . $field . ',"' . addslashes($value) . '","' . $date . '",' . $_SESSION['user_id'] . ')';
            if(!empty($rows))
                ORM::raw_execute('INSERT INTO course_meta_fields_values (course_id,meta_field,meta_value,created_at,created_by) VALUES ' . implode(', ', $rows) . ' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value),updated_at = VALUES(created_at),updated_by = VALUES(created_by);');
            $res['success'] = $bInsert ? 'Course added successfully' : 'Course meta values updated successfully';
        }
        catch(Exception $ex) {
            $message = $ex->getMessage();
            $res['error'] = $bInsert && strpos($message, 'Duplicate') !== false ? 'Course ID already exists' : $message;
        }
        echo json_encode($res);
    }

    public function fieldConfig() {
        $data['header_title'] = 'Courses - Meta Fields Configuration';
        $data['fields'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->where('ti_field',0)->order_by_asc('title')->find_array();
        $data['aScript'][] = 'assets/js/course/config.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('course/fields.php',$data);
    }

    public function saveConfigField() {
        $res = array();
        try {
            $params = $this->request->post();
            $id = 0;
            if(isset($params['id']) && $params['id'] > 0)
                $id = $params['id'];
            $bInsert = $id == 0;
            if(!$bInsert) {
                $oObj = ORM::for_table('course_meta_fields')->find_one($id);
                if(!$oObj)
                    throw new Exception('An error occurred while processing your request');
            }
            else
                $oObj = ORM::for_table('course_meta_fields')->create();
            $oObj->set(['title' => $params['title'],'slug' => str_replace(' ', '_', strtolower($params['title'])),'field_type' => $params['field_type']]);
            $oObj->save();
            $res['success'] = 'Field ' . ($bInsert ? 'added' : 'updated') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteConfigField($id) {
        $res = array();
        try {
            $oObj = ORM::for_table('course_meta_fields')->find_one($id);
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

    public function tempImport() {
        $data['header_title'] = 'Upload Courses';
        $data['aPublishers'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['aPublishers']['-1'] = 'Other';
        $data['fields'] = CHtml::listData(ORM::for_table('course_meta_fields')->select_many_expr('id','title',['type' => 'IF(ti_field = 1,"ti","meta")'])->where('is_deleted',0)->order_by_asc('title')->find_array(),'id','title','type');
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/course/import.js';
        $this->app->render('course/upload.php',$data);
    }

    public function tempFileUpload() {
        try {
            if(empty($_FILES) || !isset($_FILES['file']) || $_FILES['file']['name'] == '')
                throw new Exception('An error occurred while uploading the file');
            $tableName = 'temp_courses_' . $_SESSION['user_id'];
            ORM::raw_execute('DROP TABLE IF EXISTS ' . $tableName);
            $handle = fopen($_FILES['file']['tmp_name'], "r");
            $i = 0; 
            $aRows = [];
            $aCols = [];
            $db = ORM::get_db();
            $aPreview = [];
            $columnLen = 0;
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if($i++ == 0) {
                    $len = count($row);
                    for ($j = 0;$j < $len; $j++) {
                        $colText = $row[$j];
                        if($colText == '')
                            continue;
                        $colText = strtolower(str_replace(' ', '_', str_replace(' - ', '', $colText)));
                        $columnLen++;
                        if(in_array($colText, $aCols))
                            $colText .= '_1';
                        $aCols[] = $colText;
                    }
                    continue;
                }  
                if(empty($aCols))
                    break;        
                $aRowCols = [];
                $bEmpty = true;
                for ($j = 0;$j < $columnLen; $j++) { 
                    if($row[$j] != '')
                        $bEmpty = false;
                    $aRowCols[] = $db->quote(utf8_encode(addslashes(trim($row[$j]))));
                }
                if(!$bEmpty) {
                    $aRows[] = ' (NULL,' . implode(',', $aRowCols) . ')';
                    if(count($aPreview) < 2)
                        $aPreview[] = $aRowCols;
                }
            }
            fclose($handle);
            if(empty($aRows))
                throw new Exception('File does not contain any rows to import');
            ORM::raw_execute('CREATE TABLE ' . $tableName . '(row_id int(11) unsigned NOT NULL AUTO_INCREMENT,' . implode(' text,', $aCols) . ' text, PRIMARY KEY (row_id)) ENGINE=InnoDB DEFAULT CHARSET=latin1;');
            ORM::raw_execute('INSERT INTO ' . $tableName . ' (row_id,' . implode(',', $aCols) . ') VALUES ' . implode(',', $aRows));
            $res['columns'] = $aCols;
            $res['preview'] = $aPreview;
            $res['fields'] = CHtml::listData(ORM::for_table('course_meta_fields')->select_many_expr('id',['title' => 'LOWER(title)'])->where('is_deleted',0)->where('ti_field',0)->order_by_asc('title')->find_array(),'title','id');
            $res['filename'] = $_FILES['file']['name'];
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function saveImported() {
        $res = [];
        try {
            ORM::get_db()->beginTransaction();
            $params = $this->request->post();
            $db = ORM::get_db();
            $cols = [];
            foreach ($params['mappings'] as $col => $metaField) {
                if($metaField == 0)
                    continue;
                $cols[$metaField] = $col;
            }
            $colNames = array_values($cols);
            $colNames[] = 'row_id';
            $tempTable = 'temp_courses_' . $_SESSION['user_id'];
            $aRows = ORM::for_table($tempTable)->select_many(...$colNames)->find_array();
            $aInsert = [];
            foreach ($aRows as $aRow) {
                $bEmpty = true;
                $aRowValues = [];
                foreach($cols as $field => $colName) {
                    if(isset($aRow[$colName])) {
                        $bEmpty = false;
                        $aRowValues[$field] = $aRow[$colName];
                    }
                }
                if(!$bEmpty)
                    $aInsert[] = '({{FILE_ID}},' . $aRow['row_id'] . ',' . $db->quote(json_encode($aRowValues)) . ')';
            }
            $oObj = ORM::for_table('imported_files')->create();
            $res['total'] = count($aRows);
            $res['uploaded'] = count($aInsert);
            $sPublisher = ($params['publisher'] == '-1' ? $params['other_publisher'] : $params['publisher']);
            $oObj->set(['publisher' => $sPublisher,'filename' => $params['filename'],'total_rows' => $res['total'],'uploaded_rows' => $res['uploaded'],'uploaded_by' => $_SESSION['user_id'],'uploaded_at' => date('Y-m-d H:i:s'),'mapped_columns' => implode(',',array_keys($cols))]);
            $oObj->save();
            $res['mapped'] = 0;
            ORM::get_db()->commit();
            $id = $oObj->id();
            if(!empty($aInsert))
                ORM::raw_execute('INSERT INTO imported_file_details (file_id,row_number,`values`) VALUES ' . str_replace('{{FILE_ID}}', $id, implode(', ', $aInsert)));
            if(isset($params['primary_column']) && $params['primary_column'] != '' && $params['course_column'] != '') {
                $oField = ORM::for_table('course_meta_fields')->where('id',$params['course_column'])->where('ti_field',1)->find_one();
                if($oField) {
                    $aCourses = CHtml::listData(ORM::for_table('courses')->table_alias('c')
                            ->select_many('c.id','t.row_id')
                            ->inner_join('course_custom_fields','cf.course_id = c.id AND cf.title = "publisher"','cf')
                            ->inner_join($tempTable,'t.' . $params['primary_column'] . ' = c.' . $oField->slug,'t')
                            ->inner_join('imported_file_details','id.row_number = t.row_id AND id.file_id = ' . $id,'id')
                            ->where('cf.value',$sPublisher)
                            ->find_array(),'row_id','id');
                    $this->mapCourses($id, $aCourses, true);
                    $res['mapped'] = count($aCourses);
                    $oObj->rows_mapped = $res['mapped'];
                    $oObj->save();
                }
            }
            $this->app->flash('dismissible-success','<h4 class="alert-heading">File Uploaded!</h4><ul><li><b>Total Rows: ' . $res['total'] . '</b></li><li><b>Rows Successfully Added: ' . $res['uploaded'] . '</b></li><li><b>Rows Failed: ' . ($res['total'] - $res['uploaded']) . '</b></li><li><b>Rows Mapped: ' . $res['mapped'] . '</b></li></ul>');
        }   
        catch(Exception $ex) {
            ORM::get_db()->rollBack();
            $res['error'] = 'An error occurred while processing your request, please try again.';
        }   
        echo json_encode($res);  
    }

    public function mapping($file = 0) {
        $data['header_title'] = 'Course Mappings';
        if($file != 0) {
            $oObj = ORM::for_table('imported_files')->where('is_deleted',0)->find_one($file);
            if(!$oObj || $oObj->mapped_columns == '') {
                $this->app->flash('error','File selected does not exist');
                $this->app->redirect(HTTP_MAIN_SERVER . 'course/mapping');
            }
            $cols = explode(',', $oObj->mapped_columns);
            $cookieName = 'mapping_columns_' . $_SESSION['user_id'];
            if(isset($_COOKIE[$cookieName])) {
                $columns = explode(',', $_COOKIE[$cookieName]);
                unset($_COOKIE[$cookieName]);
                setcookie($cookieName, null, -1); 
            }
            else
                $columns = array_slice($cols, 0,3);
            $data['columns'] = $columns;
            $data['aMetaFields'] = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','title')->where('is_deleted',0)->where('ti_field',0)->where_in('id',$cols)->order_by_expr('FIELD(id,"' . implode('","', $metaColumns) . '"),title')->find_array(),'id','title');
            $data['courseFields'] = ['resource-type' => 'Resource Type','topic' => 'Topic','language' => 'Language','location' => 'Location'];
            foreach ($data['courseFields'] as $field => $label) {
                $data[$field] = CHTML::listData(ORM::for_table('course_custom_fields')->distinct()->select('value')->where('title',$field)->find_array(),'value','value');
            }
            $data['courseFields']['is_mapped'] = 'Map Status';
            $data['is_mapped'] = ['0' => 'Un-Mapped','1' => 'Mapped','2' => 'Both Mapped & Un-Mapped'];
            $data['aScript'][] = 'assets/js/course/list.js';
        }
        $data['aFiles'] = CHTML::listData(ORM::for_table('imported_files')->select_many_expr('id','filename','uploaded_at','mapped_columns','publisher')->where('is_deleted',0)->where_gt('uploaded_rows',0)->where_raw('rows_mapped < uploaded_rows')->where_not_null('mapped_columns')->order_by_desc('uploaded_at')->find_array(),'id',function($row) { return $row; });
        $data['file'] = $file;     
        $data['aScript'][] = 'assets/js/course/mapping.js';  
        $data['aScript'][] = 'assets/js/crud.js';  
        $this->app->render('course/mapping.php',$data);
    }

    public function mappingCourses() {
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
            $oFile = ORM::for_table('imported_files')->where('id',$filters['file'])->find_one();
            if(!$oFile) {
                echo json_encode($res);
                exit();
            }
            $aTempCourses = ORM::for_table('imported_file_details')->table_alias('d')
                            ->select_many('d.id','d.row_number','d.values')
                            ->inner_join('imported_files','f.id = d.file_id AND f.is_deleted = 0','f')
                            ->where('f.id',$filters['file']);
            $aCourses = ORM::for_table('courses')->table_alias('c')
                            ->select_many('c.id','c.title')
                            ->inner_join('course_custom_fields','cf1.course_id = c.id AND cf1.title = "publisher"','cf1')
                            ->left_outer_join('course_custom_fields','cf.course_id = c.id','cf')
                            ->where_in('c.status',['published','draft'])
                            ->where('c.is_salesforce',0)
                            ->where('cf1.value',$oFile->publisher)
                            ->group_by('c.id');
            $aMetaFilters = [];
            foreach ($filters as $field => $filter) {
                if(strpos($field, '_operator') !== false || $field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission' || $field == 'file' || $field == 'is_mapped')
                    continue;
                $filter = trim($filter);
                if($filter == '' || $filter == '-1')
                    continue;
                $aMetaFilters[] = '(cf.title = ' . $title . ' AND cf.value = "' . $filter . '")';
            }
            if(!empty($aMetaFilters))
                $aCourses = $aCourses->where_raw('(' . implode(' OR ', $aMetaFilters) . ')');
            if($filters['is_mapped'] != '' && $filters['is_mapped'] != 2)
                $aCourses = $aCourses->where('c.is_mapped',$filters['is_mapped']);
            if (isset($params['search']) && $params['search']['value'] != '') {
                $term = '%' . trim(strtolower($params['search']['value'])) . '%';
                $searchQuery = ['d.values LIKE ?'];
                $aTempCourses = $aTempCourses->where_raw('(' . implode(' OR ',$searchQuery) . ')',array_fill(0, count($searchQuery), $term));
                unset($params['search']);
            }
            $courses = CHtml::listData($aCourses->find_array(),'id','title');
            $fields = CHtml::listData(ORM::for_table('course_meta_fields')->where('is_deleted',0)->where('ti_field',0)->order_by_asc('title')->find_array(),'id','title');
            $iIdx = 0;
            $columns = [];
            foreach ($filters['columns'] as $colId) {
                $columns[] = array('db' => 'values','dt' => $iIdx++,'formatter' => function($val) use ($colId) {
                    $aVals = json_decode($val,true);
                    return isset($aVals[$colId]) ? $aVals[$colId] : '';
                });
            }
            $columns[] = ['db' => 'id','dt' => $iIdx++,'formatter' => function($val) use ($courses) {
                return CHtml::dropDownList('mapping[' . $val . ']','',$courses,array('class' => 'form-control chosen-select course-map','prompt' => '','data-placeholder' => 'Select Option'));
            }];
            $res = DTHelper::DT_simple($params,$aTempCourses, $columns,'imported_file_details',false,true,'file_id = ' . $filters['file']);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function saveCourseMapping($fileId) {
        $db = ORM::get_db();
        $res = [];
        try {
            $params = $this->request->post();
            $this->mapCourses($fileId, $params['mapping']);
            ORM::raw_execute('UPDATE imported_files SET rows_mapped = uploaded_rows - (SELECT COUNT(id) FROM imported_file_details WHERE file_id = ?) WHERE id = ?',[$fileId,$fileId]);
            $res['success'] = 'Mapping saved for selected courses';
        }
        catch(Exception $ex) {
            $db->rollBack();
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteCourseMapping($fileId) {
        $res = array();
        try {
            $oObj = ORM::for_table('imported_files')->find_one($fileId);
            if(!$oObj)
                throw new Exception('An error occurred while processing your request');
            $oObj->is_deleted = 1;
            $oObj->save();
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }


    public function mapCourses($fileId, $mapping, $isFileRowNum = false) {
        $db = ORM::get_db();
        $db->beginTransaction();
        $aInsert = [];
        $aCourseIds = [];
        $aMetaIds = [];
        $aRowNumbers = [];
        $date = $db->quote(date('Y-m-d H:i:s'));
        $rowNumbers = array_keys($mapping);
        $sRowNumCol = (!$isFileRowNum ? 'id' : 'row_number');
        $aRows = CHtml::listData(ORM::for_table('imported_file_details')->select_many($sRowNumCol,'values')->where('file_id',$fileId)->where_in($sRowNumCol,$rowNumbers)->find_array(),$sRowNumCol,'values');
        foreach ($mapping as $rowNumber => $courseId) {
            if(!isset($aRows[$rowNumber]))
                continue;
            $oObj = ORM::for_table('courses')->where('id',$courseId)->find_one();
            if(!$oObj)
                continue;
            $aValues = json_decode($aRows[$rowNumber],true);
            foreach ($aValues as $metaId => $value) {
                $aInsert[] = '(' . implode(',', [$db->quote($courseId),$metaId,$db->quote($value),$date,1]) . ')';
                if(!in_array($metaId, $aMetaIds))
                    $aMetaIds[] = $metaId;
            }
            $aCourseIds[] = $db->quote($courseId);
            $oObj->is_mapped = 1;
            $oObj->save();
            $aRowNumbers[] = $rowNumber;
        }
        ORM::raw_execute('INSERT INTO course_meta_values_log (course_id,meta_id,value,added_at) SELECT course_id,meta_field,meta_value,' . $date . ' FROM course_meta_fields_values WHERE course_id IN (' . implode(',', $aCourseIds) . ') AND meta_field IN (' . implode(',',$aMetaIds) . ')');
        ORM::raw_execute('INSERT INTO course_meta_fields_values (course_id,meta_field,meta_value,created_at,created_by) VALUES ' . implode(', ', $aInsert) . ' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value),updated_at = VALUES(created_at),updated_by = 1');
        ORM::raw_execute('DELETE FROM imported_file_details WHERE file_id = ? AND ' . $sRowNumCol . ' IN (' . implode(',', $aRowNumbers) . ')',[$fileId]);
        $db->commit();
    }

    public function fileSummary() {
        $data['header_title'] = 'Imported Files Summary';
        if(isset($_SESSION['course_file_summary_filters']))
            $data['filters'] = $_SESSION['course_file_summary_filters'];
        $data['aPublisher'] = CHtml::listData(ORM::for_table('imported_files')->distinct()->select('publisher')->find_array(),'publisher','publisher');
        $data['aMapped'] = ['Not Completely Mapped','Completely Mapped'];
        $data['aScript'][] = 'assets/js/course/list.js';
        $this->app->render('course/file_summary.php',$data);
    }

    public function fileSummaryData() {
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
            $_SESSION['course_file_summary_filters'] = $filters;
            $aFiles = ORM::for_table('imported_files')->select_many_expr('id','filename','uploaded_at','publisher','total_rows','uploaded_rows','rows_mapped')->where('is_deleted',0)->where_not_null('mapped_columns');  
            $aFilters = [];
            foreach ($filters as $field => $filter) {
                if(strpos($field, '_operator') !== false || $field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission')
                    continue;
                $filter = trim($filter);
                if($filter == '' || $filter == '-1')
                    continue;
                $operator = isset($filters[$field . '_operator']) ? $filters[$field . '_operator'] : '=';
                if($operator == 'LIKE' || $operator == 'NOT LIKE')
                    $filter = '%' . $filter . '%';
                if($field == 'mapped_rows')
                    $aFilters[] = '(' . $field . ' ' . ($filter == 0 ? '<' : '>=') . ' upploaded_rows)';
                else
                    $aFilters[] = '(' . $field . ' ' . $operator . ' "' . $filter . '")';
            }
            if(!empty($aFilters))
                $aFiles = $aFiles->where_raw('(' . implode(' OR ', $aFilters) . ')');
            if (isset($params['search']) && $params['search']['value'] != '') {
                $term = '%' . trim(strtolower($params['search']['value'])) . '%';
                $aFiles = $aFiles->where_raw('(' . implode(' OR ',['filename LIKE ? OR publisher LIKE ? OR uploaded_at LIKE ?']) . ')',[$term,$term,$term]);
                unset($params['search']);
            }
            $iIdx = 0;
            $columns = [
                array('db' => 'filename','dt' => $iIdx++),
                array('db' => 'uploaded_at','dt' => $iIdx++,'formatter' => function($val) {
                    return date('m/d/Y h:i A',strtotime($val));
                }),
                array('db' => 'total_rows','dt' => $iIdx++,'formatter' => function($val) {
                    return number_format($val);
                }),
                array('db' => 'uploaded_rows','dt' => $iIdx++,'formatter' => function($val) {
                    return number_format($val);
                }),
                array('db' => 'uploaded_rows','dt' => $iIdx++,'formatter' => function($val,$row) {
                    return number_format(($row['total_rows'] - $val));
                }),
                array('db' => 'rows_mapped','dt' => $iIdx++,'formatter' => function($val,$row) {
                    if($val > $row['uploaded_rows'])
                        $val = $row['uploaded_rows'];
                    return number_format($val);
                }),
                array('db' => 'rows_mapped','dt' => $iIdx++,'formatter' => function($val,$row) {
                    if($val > $row['uploaded_rows'])
                        $val = $row['uploaded_rows'];
                    return number_format(($row['uploaded_rows'] - $val));
                })
            ];
            if($filters['show_actions']) {
                $columns[] = array('db' => 'id','dt' => $iIdx++,'formatter' => function($val,$row) {
                    if(($row['uploaded_rows'] - $row['rows_mapped']) > 0) {
                        $html = '<a class="btn btn-primary btn-xs" href="' . HTTP_MAIN_SERVER . 'course/mapping/' . $val . '" title="Map Courses"><i class="fa fa-edit"></i></a>&nbsp;<a class="btn btn-danger btn-xs btn-delete" data-message="Are you sure you want to delete this file?" href="#" data-href="' . HTTP_MAIN_SERVER . 'course/mapping/' . $row['id'] . '"><i class="fa fa-trash"></i></a>';
                        return $html;
                    }
                });
            }
            $res = DTHelper::DT_simple($params,$aFiles, $columns,'imported_files');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function export() {
        $bError = false;
        $params = $this->request->post();
        try {
            $search = '';
            if(isset($params['wildcard_search'])) {
                $search = $params['wildcard_search'];
                unset($params['wildcard_search']);
            }
            $metaColumns = explode(',', $_COOKIE['meta_columns_' . $_SESSION['user_id']]);
            $aCols = ORM::for_table('course_meta_fields')->select_many('id','title','slug','ti_field')->where_in('slug',$metaColumns)->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $metaColumns) . '")')->find_array();
            $aCourses = $this->coursesData($params,$search,$metaColumns,false)->find_array();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=courses_' . date('YmdHis') . '.csv');
            $output = fopen('php://output', 'w');
            $colNames = [];
            $metaFields = [];
            foreach ($aCols as $aCol) {
                $colNames[] = $aCol['title'];
                if($aCol['ti_field'] == 0)
                    $metaFields[$aCol['id']] = $aCol['slug'];
            }
            fputcsv($output, $colNames);
            foreach ($aCourses as $aCourse) {
                $metaValues = [];
                $fields = explode('$;$', $aCourse['fields']);
                foreach ($fields as $field) {
                    $parts = explode('|;', $field);
                    if(isset($metaFields[$parts[0]]))
                    $metaValues[$metaFields[$parts[0]]] = $parts[1];
                }
                $rowValues = [];
                foreach ($aCols as $aCol) {
                    if($aCol['ti_field'] == 1)
                        $rowValues[] = $aCourse[$aCol['slug']];
                    else
                        $rowValues[] = isset($metaValues[$aCol['slug']]) ? $metaValues[$aCol['slug']] : '';
                }
                if(!empty($rowValues))
                    fputcsv($output, $rowValues);
            }
        }
        catch(Exception $ex) {
            $bError = true;
            $this->app->flash('error','An error occurred while processing your request');
        }
        if($bError)
            $this->app->redirect(HTTP_MAIN_SERVER . 'course/list');
    }

    public function deleteCourse($id) {
        $res = array();
        try {
            $oCourse = ORM::for_table('courses')->find_one($id);
            if(!$oCourse)
                throw new Exception('Course not found');
            $oCourse->is_deleted = 1;
            $oCourse->save();
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function lpbList() {
        $data['header_title'] = 'Learning Path Builder - Courses';
        $columns = ['title','course_type','category','duration'];
        $titles = $this->request->get('titles','');
        $data['is_custom'] = $titles != '' && $titles == 'custom';
        if($data['is_custom'])
            $titles = '';
        $data['aTitles'] = $titles != '' ? array_filter(explode(',', $titles)) : [];
        $data['columns'] = $columns;
        $data['aMetaFields'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '"),title')->find_array();
        $filters = CHtml::listData(ORM::for_table('course_meta_fields')->where('is_deleted',0)->where('cpg_field',1)->order_by_asc('title')->find_array(),'slug',function($row) { return $row; });
        $data['aFilters'] = array_values($filters);
        $data['aFilters'][] = ['title' => 'Existing Learning Path','slug' => 'filter_job_title'];
        $data['aColumns'] = ORM::for_table('course_meta_fields')->where('is_deleted',0)->where_in('slug',$columns)->order_by_expr('FIELD(slug,"' . implode('","', $columns) . '")')->find_array();
        $data['aCourseType'] = CHtml::listData(ORM::for_table('courses')->select_expr('TRIM(course_type)','course_type')->distinct()->order_by_asc('course_type')->where_not_null('course_type')->where_not_in('course_type',['3D Model', 'Article', 'Course Bundle', 'Customizable Document', 'Instructor Q&A', 'Interactive PDF Viewer', 'Learning Path (pay as you go)', 'Learning Path (Pay Upfront)', 'Learning Path (dynamic date)', 'Live In-Person Event', 'Rigging Bundle', 'SCORM', 'test', 'Video', 'xAPI'])->find_array(),'course_type','course_type');
        $data['aJobTitles'] = CHtml::listData(ORM::for_table('job_titles')->where_raw('(status = ? OR status = ?)',['default','approved'])->find_array(),'id','title');
        $data['aPublishers'] = CHtml::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['aCategory'] = CHtml::listData(ORM::for_table('course_meta_fields_values')->select('meta_value')->distinct()->where('meta_field',$filters['category']['id'])->where('is_deleted',0)->find_array(),'meta_value','meta_value');
        $data['lpb_customer_id'] = $this->request->get('id');
        $oObj = ORM::for_table('lpb_customers')->find_one($data['lpb_customer_id']);
        if($oObj && !empty($data['aTitles'])) {
            $data = array_merge($data,$this->fetchTitleCourses($data['aTitles'][0]));
            $courseIds = [];
            foreach($data['selectedCourses'] as $course)
                $courseIds[] = $course['id'];
            $data['aVarScript'][] = "var selectedCourseIds = JSON.parse('" . json_encode($courseIds,JSON_HEX_QUOT | JSON_HEX_APOS) . "');";
        }
        $data['submission_id'] = $this->request->get('submission_id');
        $data['aCSS'][] = '//code.jquery.com/ui/1.13.1/themes/base/jquery-ui.css';
        $data['aScript'][] = 'assets/js/course/list.js';
        $data['aScript'][] = 'assets/js/course/list-lpb.js';
        $data['aScript'][] = 'https://code.jquery.com/ui/1.13.1/jquery-ui.js';
        $this->app->render('course/list-lpb.php',$data);
    }

    public function listCoursesLPB() {
        $columns = ['image','title','course_type','category','duration'];
        if($this->request->get('admin',0) == 1)
            array_splice($columns, 1,0,'publisher');
        $this->coursesTableData($columns,true);
    }

    public function saveLPBCourses() {
        $res = [];
        $bTransaction = true;
        try {
            $params = $this->request->post();
            $oCustomer = ORM::for_table('lpb_customers')->find_one($params['lpb_customer_id']);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            ORM::get_db()->beginTransaction();
            $jobTitle = $params['job_title'];
            if($jobTitle == '' && $params['other_job_title'] != '') {
                $oTitle = ORM::for_table('job_titles')->create();
                $oTitle->set(['title' => $params['other_job_title'],'publishers' => $this->app->siteConfig->get('learning_path_builder','job_title_default_publisher'),'customer_id' => $params['lpb_customer_id']]);
                $oTitle->save();
                $jobTitle = $oTitle->id();
            }
            if(isset($params['submission_id'])) {
                $oOrm = ORM::for_table('lpb_customer_submissions')->find_one($params['submission_id']);
                if(!$oOrm)
                    throw new Exception('An error occurred while processing your request.');
                if($jobTitle != '')
                    $oOrm->job_titles .= ',' . $jobTitle;
            }
            else {
                $oOrm = ORM::for_table('lpb_customer_submissions')->create();
                $oOrm->set(['customer_id' => $params['lpb_customer_id'],'job_titles' => $jobTitle,'submitted_on' => date('Y-m-d H:i:s')]);
            }
            $oOrm->save();
            $id = $oOrm->id();
            if($params['courses'] != '') {
                $courses = json_decode($params['courses'],true);
                $rows = [];
                foreach ($courses as $i => $courseId) {
                    $rows[] = '(' . $id . ',' . $jobTitle . ',"' . $courseId . '",'  . $i  . ')';
                }
                if(!empty($rows))
                    ORM::raw_execute('INSERT INTO lpb_customer_courses (submission_id,job_title,course_id,`order`) VALUES ' . implode(', ', $rows) . ';');
            }
            $oController = new ControllerLPB();
            $filename = $oController->consolidatedReport($oOrm,$id);
            $recommended = $oController->recommendedReport($oOrm,$id);
            $oOrm->set(['consolidated_report' => $filename,'recommended_path_report' => $recommended]);
            $oOrm->save();
            ORM::get_db()->commit();
            $bTransaction = false;
            $bAnother = isset($params['add-another']);
            if(!$bAnother) {
                $aCourses = ORM::for_table('courses')->table_alias('c')->inner_join('lpb_customer_courses','cc.course_id = c.id','cc')->inner_join('job_titles','jt.id = cc.job_title','jt')->where('cc.submission_id',$id)->select_many_expr('c.title','c.course_type','c.description',['job_title' => 'jt.title'])->order_by_asc('jt.title','c.title')->find_array();
                $view = $this->app->view();
                $arr = $oCustomer->as_array();
                $aTitles = ORM::for_table('job_titles')->where_in('id',explode(',', $oOrm->job_titles))->find_array();
                $arr['job_titles'] = implode(', ',array_values(CHtml::listData($aTitles,'id','title')));
                $iTypes = [];
                $aTypes = array_values(CHtml::listData($aTitles,'id','category_ids'));
                foreach($aTypes as $aType) {
                    $ids = array_filter(explode(',', $aType));
                    $iTypes = array_unique(array_merge($iTypes,$ids));
                }
                $aEmails = !empty($iTypes) ? CHtml::listData(ORM::for_table('job_title_categories')->where_not_null('emails')->where_in('id',$iTypes)->find_array(),'id','emails') : [];
                $arr['courses'] = $aCourses;
                $arr['submission_id'] = $id;
                $arr['no_layout'] = true;
                $view->setData($arr);
                $html = $view->fetch('lpb/submission_email.php');
                $emails = [];
                foreach($aEmails as $aEmail) {
                    if($aEmail['emails'] == '')
                        continue;
                    $emails = array_merge($emails,explode(',', $aEmail['emails']));
                }
                if(count($emails) == 0)
                    $emails = explode(',',$this->app->siteConfig->get('learning_path_builder','submission_email_recipients'));
                else
                    $emails = array_unique($emails);
                sendEmail('New Learning Path Builder Submission - ' . date('m/d/Y'),$html,$emails);
                $oObj = ORM::for_table('lpb_submission_status_log')->create();
                $oObj->set(['submission_id' => $id,'status' => 'pending','action_at' => date('Y-m-d H:i:s')]);
                $oObj->save();
            }
            else {
                $meta = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',['category','duration'])->find_array(),'id','slug');
                $aJobTitles = ORM::for_table('lpb_customer_submissions')->table_alias('s')
                        ->select_many_expr('jt.id','jt.title',['courses' => 'GROUP_CONCAT(CONCAT(cc.course_id,":",cc.order))'])
                        ->inner_join('job_titles','FIND_IN_SET(jt.id,s.job_titles)','jt')
                        ->left_outer_join('lpb_customer_courses','cc.submission_id = s.id AND cc.job_title = jt.id','cc')
                        ->where('s.id',$id)
                        ->group_by('cc.job_title')
                        ->find_array();
                $aCourses = CHtml::listData(ORM::for_table('courses')->table_alias('c')->select_many_expr('c.id','c.title','c.course_type',['meta' => 'GROUP_CONCAT(CONCAT(cm.meta_field,"|",cm.meta_value))'])->left_outer_join('course_meta_fields_values','cm.course_id = c.id AND cm.is_deleted = 0 AND cm.meta_field IN (' . implode(',', array_keys($meta)) . ')','cm')->where('c.is_deleted',0)->where_not_equal('c.title','')->group_by('c.id')->order_by_asc('title')->find_array(),'id',function($row) { return $row; });
                $selectedCourses = [];
                foreach ($aJobTitles as $aJobTitle) {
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
                    $courseTitles[$courseId] = '<td>' . $course['title'] . '</td><td class="text-center">' . $course['course_type'] . '</td><td class="text-center">' . $courseMeta['category'] . '</td><td class="text-center">' . $courseMeta['duration'] . '</td>';
                }
                $data['courses'] = $courseTitles;
                $data['selectedCourses'] = $selectedCourses;
                $view = $this->app->view();
                $data['no_layout'] = true;
                $view->setData($data);
                $res['summary'] = $view->fetch('lpb/submission_summary.php');
            }
            $res['success'] = isset($params['add-another']) ? 'Job Title & its recommended courses have been saved' : 'Thank you for your submission, our representative will be in touch with you shortly.';
            $res['submission_id'] = $id; 
        }
        catch(Exception $ex) {
            if($bTransaction)
                ORM::get_db()->rollBack();
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function  fetchTitleCourses($id) {
        $metaColumns = ['category','duration'];
        $data['aMeta'] = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where_in('slug',$metaColumns)->where('is_deleted',0)->order_by_expr('FIELD(slug,"' . implode('","', $metaColumns) . '")')->find_array(),'id','slug');
        $selectedCourses = ORM::for_table('courses')->table_alias('c')
            ->select_many_expr('c.id','c.title','c.publisher','c.course_type','c.description','c.image')
            ->inner_join('courses_job_title_associations','cj.course_id = c.id','cj')
            ->where('c.is_deleted',0)
            ->where('cj.title_id',$id)
            ->order_by_asc('cj.order')
            ->find_array();
        $courseIds = [];
        foreach($selectedCourses as $course) {
            if(!in_array($course['id'], $courseIds))
                $courseIds[] = $course['id'];
        }
        $aMeta = CHtml::listData(ORM::for_table('course_meta_fields_values')->select_many_expr('course_id',['meta_fields' => 'GROUP_CONCAT(DISTINCT CONCAT(meta_field,"|;",meta_value) SEPARATOR "$;$")'])->where_in('course_id',$courseIds)->where_in('meta_field',array_filter(array_keys($data['aMeta'])))->where('is_deleted',0)->group_by('course_id')->find_array(),'course_id','meta_fields');
        $data['selectedCourses'] = [];
        foreach($selectedCourses as $course) {
            if(isset($aMeta[$course['id']]))
                $course['meta_fields'] = $aMeta[$course['id']];
            $data['selectedCourses'][] = $course;
        }
        return $data;
    }

    public function getTitleCourses($id) {
        try {
            $data = $this->fetchTitleCourses($id);
            $res['courseIds'] = [];
            foreach($data['selectedCourses'] as $course)
                $res['courseIds'][] = $course['id'];
            $view = $this->app->view();
            $view->setData($data);
            $res['html'] = $view->fetch('course/title_courses.php');
        }
        catch(Exception $ex) {
            $res['html'] = '';
        }
        echo json_encode($res);
    }
}