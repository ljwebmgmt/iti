<?php

class TestimonialLogFilter extends Model {
	public static $_table = 'testimonial_log_filters';

    public $_fields = array(
        'id',
        'report_id',
        'date',
        'num_days',
        'content_group',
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