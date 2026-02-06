<?php

class ContentActionsFilter extends Model {
	public static $_table = 'content_actions_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'content',
        'content_type',
        'type',
        'source',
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