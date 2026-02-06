<?php

class ContentUsageFilter extends Model {
	public static $_table = 'content_usage_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'content_type',
        'license'
    );
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'report_id' => array('required' => true)
            ))
    );
}