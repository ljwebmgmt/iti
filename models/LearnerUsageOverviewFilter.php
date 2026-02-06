<?php

class LearnerUsageOverviewFilter extends Model {
	public static $_table = 'learner_usage_overview_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'license',
        'role_type'
    );
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'report_id' => array('required' => true)
            ))
    );
}