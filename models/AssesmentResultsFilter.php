<?php

class AssesmentResultsFilter extends Model {
	public static $_table = 'assesment_results_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'page',
        'learner',
        'role_type',
        'course'
    );
    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'report_id' => array('required' => true)
            ))
    );
}