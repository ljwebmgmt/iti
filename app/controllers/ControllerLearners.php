<?php

class ControllerLearners extends BaseController {

    public function bulkImport($id) {
        $oCustomer = ORM::for_table('customers')->where('is_deleted',0)->find_one($id);
        if(!$oCustomer)
            $this->app->redirect(HTTP_MAIN_SERVER . 'customer/list');
        $data['header_title'] = 'Bulk Import Learners';
        $data['customerId'] = $id;
        $data['aVarScript'][] = 'var customerId = parseInt("' . $id . '");';
        $data['aScript'][] = 'assets/js/client/assignment.js';
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('client/learners.php',$data);
    }

    public function tempFileUpload($id) {
        try {
            $oCustomer = ORM::for_table('customers')->where('is_deleted',0)->find_one($id);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            if(empty($_FILES) || !isset($_FILES['file']) || $_FILES['file']['name'] == '')
                throw new Exception('An error occurred while uploading the file');
            $tableName = 'temp_learners_sublicense_' . $_SESSION['user_id'];
            $handle = fopen($_FILES['file']['tmp_name'], "r");
            $i = 0; 
            $aRows = [];
            $db = ORM::get_db();
            $aLearners = [];
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if($i++ == 0 || trim($row[0]) == '' || in_array($row[0], $aLearners))
                    continue;
                $cols = [];
                $learnerParts = [];
                for($j = 0;$j < 3;$j++)
                    $learnerParts[] = $db->quote(utf8_encode(addslashes(trim($row[$j]))));
                for($j = 3;$j < 7;$j++) {
                    if(trim($row[$j]) == '')
                        continue;
                    $cols = array_merge($learnerParts,[$db->quote(utf8_encode(addslashes(trim($row[$j]))))]);
                    $aRows[] = ' (NULL,' . implode(',', $cols) . ')';
                }
                $aLearners[] = trim($row[0]);
            }
            fclose($handle);
            if(empty($aRows))
                throw new Exception('File does not contain any learners to import');
            $this->createLearnersTempTable($tableName);
            ORM::raw_execute('INSERT INTO ' . $tableName . ' (row_id,email,first_name,last_name,sub_license) VALUES ' . implode(',', $aRows));
            $res['filename'] = $_FILES['file']['name'];
            $view = $this->app->view();
            $aLearners = ORM::for_table($tableName)->table_alias('l')->left_outer_join('customer_licenses','cl.license_id = l.sub_license AND cl.customer_id = "' . $oCustomer->customer_id . '"','cl')->order_by_asc('l.row_id');
            $oCount = clone $aLearners;
            $res['totalLearners'] = count($aRows);
            $res['activeLicenses'] = $oCount->where_not_null('cl.id')->distinct()->count('l.email');
            $view->setData(['learners' => $aLearners->select_many_expr('l.*',['license' => 'cl.name'])->find_array()]);
            $res['html'] = $view->fetch('client/learner_sublicense_preview.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function createLearnersTempTable($tableName) {
        ORM::raw_execute('DROP TABLE IF EXISTS ' . $tableName);
        ORM::raw_execute('CREATE TABLE ' . $tableName . '(row_id int(11) unsigned NOT NULL AUTO_INCREMENT,email varchar(255) NULL,first_name varchar(255) NULL,last_name varchar(255) NULL,sub_license varchar(255) NULL, PRIMARY KEY (row_id)) ENGINE=InnoDB DEFAULT CHARSET=latin1;');
    }

    public function saveBulkImport($id) {
        $res = array();
        try {
            $oCustomer = ORM::for_table('customers')->where('is_deleted',0)->find_one($id);
            if(!$oCustomer)
                throw new Exception('An error occurred while processing your request.');
            $params = $this->request->post();
            $tableName = 'temp_learners_sublicense_' . $_SESSION['user_id'];
            $this->queueBulkImport($tableName,$oCustomer->customer_id);
            $res['success'] = 'Your bulk import job has been queued.';
            ORM::raw_execute('DROP TABLE ' . $tableName);
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function queueBulkImport($tableName,$clientId) {
        $aLicenses = CHtml::listData(ORM::for_table($tableName)->table_alias('l')->select_expr('l.*')->inner_join('customer_licenses','cl.license_id = l.sub_license AND cl.customer_id = "' . $clientId . '"','cl')->find_array(),'row_id',function($row) { return ['first_name' => $row['first_name'],'last_name' => $row['last_name'],'email' => $row['email']]; },'sub_license');
        $fields = array('firstName' => 'first_name','lastName' => 'last_name','email' => 'email','externalCustomerId' => 'email');
        foreach ($aLicenses as $licenseId => $learners) {
            $rows = [];
            foreach ($learners as $learner) {
                $cols = [];
                foreach ($fields as $field => $col) {
                    $cols[] = $learner[$col];
                }
                $rows[] = $cols;
            }
            $filename = '/import/learners/' . $licenseId . '_' . $_SESSION['user_id'] . '_' . date('YmdHis') . '.csv';
            $file = DIR_FILES . $filename;
            $fp = fopen($file, 'w');
            fputcsv($fp, array_keys($fields));
            foreach ($rows as $row)
                fputcsv($fp, $row);
            fclose($fp);
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['url' => HTTP_FILES . $filename,'licenseIds' => [$licenseId],'clientId' => $clientId]));
            $res = json_decode(curl_exec($ch),true);
            curl_close($ch);
        }
    }
}