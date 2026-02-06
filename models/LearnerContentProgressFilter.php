<?php

class LearnerContentProgressFilter extends Model {
	public static $_table = 'learner_content_progress_filters';

    public $_fields = array(
        'id',
        'report_id',
        'content',
        'license',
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