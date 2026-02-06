<?php

class CustomerReport extends JModel {
	public static $_table = 'customer_reports';
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'customer_id' => array('required' => true),
                'title' => array('required' => true),
                'delivery_type' => array('required' => true),
                'file_type' => array('required' => true)
            ))
    );
}