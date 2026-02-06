<?php

class LearnerStatusLogFilter extends Model {
	public static $_table = 'learner_status_log_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'content',
        'content_type',
        'role_type',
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