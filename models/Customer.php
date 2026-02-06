<?php

class Customer extends JModel {
	public static $_table = 'customers';
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'name' => array('required' => true),
                'panorama_name' => array('required' => true)
            ))
    );
}