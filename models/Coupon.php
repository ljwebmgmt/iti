<?php

class Coupon extends JModel {
	public static $_table = 'coupons';
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'customer_id' => array('required' => true),
                'publisher' => array('required' => true),
                'code' => array('required' => true),
                'amount' => array('required' => true),
                'starts_on' => array('required' => true),
                'expires_on' => array('required' => true)
            ))
    );
}