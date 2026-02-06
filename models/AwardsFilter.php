<?php

class AwardsFilter extends Model {
	public static $_table = 'awards_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'award_type',
        'learner',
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