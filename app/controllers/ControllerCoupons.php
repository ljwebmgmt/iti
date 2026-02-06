<?php

class ControllerCoupons extends BaseController {

	public function list() {
		$data['header_title'] = 'Coupons';
		if(isset($_SESSION['coupon_filters']))
            $data['filters'] = $_SESSION['coupon_filters'];
        $data['aCustomers'] = CHTML::listData(ORM::for_table('customers')->select_many('id','name')->distinct()->where('is_deleted',0)->find_array(),'id','name');
		$data['aPublishers'] = CHTML::listData(ORM::for_table('courses')->select('publisher')->distinct()->where_not_null('publisher')->order_by_asc('publisher')->find_array(),'publisher','publisher');
        $data['aScript'][] = 'assets/js/client/list.js';
        $this->app->render('coupons/list.php',$data);
	}

    public function listCoupons() {
        $params = $this->request->post();
        try {
        	$_SESSION['coupon_filters'] = $params;
            $aCoupons = ORM::for_table('coupons')->table_alias('co')->select_many_expr('co.*',['customer' => 'c.name'])->inner_join('customers','c.id = co.customer_id AND c.is_deleted = 0','c')->where('co.is_deleted',0);
            $fields = array('customer_id','publisher');
            foreach($fields as $field) {
                if(isset($params[$field]) && $params[$field] != '' && $params[$field] != '-1')
                	$aCoupons = $aCoupons->where('co.' . $field,$params[$field]);
            }
            $view = $this->app->view();
            $view->setData(array('coupons' => $aCoupons->find_array(),'has_edit_permission' => $params['has_edit_permission']));
            $res['html'] = $view->fetch('coupons/table.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function save($id) {
        $res = array();
        try {
            $params = $this->request->post();
            $bInsert = !isset($params['id']) || $params['id'] == 0;
            $couponId = $params['id'];
            unset($params['id']);
            unset($params['csrf_token']);
            if(!$bInsert) {
                $oObj = Model::factory('Coupon')->find_one($couponId);
                if(!$oObj)
                    throw new Exception('An error occurred while processing your request');
            }
            else
                $oObj = Model::factory('Coupon')->create();
            $params['customer_id'] = $id;
            $oObj->setFields($params);
            $oObj->save();
            if ($oObj->hasErrors())
                throw new Exception(CHtml::errorSummary($oObj));
            $res['success'] = 'Coupon ' . ($bInsert ? 'added' : 'updated') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function delete($id) {
        $res = array();
        try {
            $oObj = Model::factory('Coupon')->find_one($id);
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
}