<?php

class ControllerSetting extends BaseController {

    public function form() {
        $data['header_title'] = 'Site Configuration';
        $aUser = null;
        $data['aPublisher'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['settings'] = CHtml::listData(ORM::for_table('setting')->find_many('group','key','value')->where('is_deleted',0)->find_array(),'key','value','group');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('setting/form.php',$data);
    }

    public function save() {
        $res = array();
        try {
            $params = $this->app->request()->post();
            foreach($params['settings'] as $group => $props) {
            	foreach ($props as $key => $value) {
            		if($value == '')
            			continue;
            		$this->app->siteConfig->set($group,$key,$value);
            	}
            }
            $res['success'] = 'Site configuration saved successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function thumbnails() {
        try {
            $dirs = array('tasks','tickets');
            foreach($dirs as $dir) {
                $path = DIR_FILES . '/' . $dir . '/*.';
                $images = array_merge(glob($path . 'jpg'), glob($path . 'jpeg'), glob($path . 'png'), glob($path . 'gif'));
                foreach ($images as $image) {
                    if(filesize($image) <= 200000)
                        continue;
                    $ext = pathinfo($image, PATHINFO_EXTENSION);
                    $thumb = str_replace('.' . $ext, '-thumb.' . $ext, basename($image));
                    if(!file_exists(DIR_FILES . '/' . $dir . '/' . $thumb))
                        resize_image($image, 300,200,true);
                }
            }
        }
        catch(Exception $ex) {
        }
    }

    public function holidaysForm() {
        $data['header_title'] = 'Holidays Configuration';
        $data['year'] = date('Y');
        $data['aHolidays'] = ORM::for_table('holidays')->where_raw('YEAR(date) >= ?',array(date('Y')))->find_array();
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('setting/holidays.php',$data);
    }

    public function saveHoliday($id = 0) {
        $res = array();
        try {
            $params = $this->app->request()->post();
            $bEdit = false;
            if($id > 0) {
                $oHoliday = Model::factory('Holidays')->find_one($id);
                if(!$oHoliday)
                    throw new Exception('An error occurred while processing your request, please try again');
                $bEdit = true;
            }
            else {
                $oOrm = Model::factory('Holidays')->where('date',date('Y-m-d',strtotime($params['date'])))->where('is_deleted',0)->find_one();
                if($oOrm)
                    throw new Exception('A holiday with the given date has already been added');
                $oHoliday = Model::factory('Holidays')->create();
            }
            $params['date'] = date('Y-m-d',strtotime($params['date']));
            $oHoliday->setFields($params);
            $oHoliday->save();
            if ($oHoliday->hasErrors())
                throw new Exception(CHtml::errorSummary($oHoliday));
            $res['success'] = 'Holiday ' . ($bEdit ? 'edited' : 'added') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function taxes() {
        $data['header_title'] = 'Taxes';
        $data['aTaxes'] = ORM::for_table('taxes')->table_alias('t')->select_many_expr('t.*',array('state_name' => 's.name'))->inner_join('US_states','s.abr = t.state','s')->where('t.is_deleted',0)->find_array();
        $data['aStates'] = CHtml::listData(ORM::for_table('US_states')->find_array(),'abr','name');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('setting/taxes.php',$data);
    }

    public function stateCities($state) {
        $res = array();
        try {
            $res = array_values(CHtml::listData(ORM::for_table('us_city_state_county_zip')->select('city')->distinct()->where('state',$state)->find_array(),'city','city'));
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function saveTax($id = 0) {
        $res = array();
        try {
            $params = $this->app->request()->post();
            $bEdit = $id > 0;
            if($bEdit) {
                $oTax = Model::factory('Tax')->find_one($id);
                if(!$oTax)
                    throw new Exception('An error occurred while processing your request, please try again');
            }
            else
                $oTax = Model::factory('Tax')->create();
            $params['city'] = implode(',', $params['city']);
            $oTax->setFields($params);
            $oTax->save();
            if ($oTax->hasErrors())
                throw new Exception(CHtml::errorSummary($oTax));
            $res['success'] = 'Tax ' . ($bEdit ? 'edited' : 'added') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteTax($id) {
        $res = array();
        try {
            $oTax = Model::factory('Tax')->find_one($id);
            if(!$oTax)
                throw new Exception('Tax not found');
            $oTax->is_deleted = 1;
            $oTax->save();
            if ($oTax->hasErrors())
                throw new Exception(CHtml::errorSummary($oTax));
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }
}