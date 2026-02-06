<?php

class LearningPathActionsLogFilter extends Model {
	public static $_table = 'learning_path_actions_log_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'learning_path',
        'type',
        'source',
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