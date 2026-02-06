<?php

class CertificateLogFilter extends Model {
	public static $_table = 'certificate_log_filters';

    public $_fields = array(
        'id',
        'report_id',
        'issue_date',
        'issue_num_days',
        'expiration_date',
        'expiration_num_days',
        'content_type',
        'source',
        'course',
        'learning_path',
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