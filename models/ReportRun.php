<?php

class ReportRun extends Model {
	public static $_table = 'report_runs';
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'customer_id' => array('required' => true),
                'report_id' => array('required' => true),
                'type' => array('required' => true)
            ))
    );
}