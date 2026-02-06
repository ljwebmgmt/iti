<?php

class LearningPathCategory extends JModel {
	public static $_table = 'job_title_categories';

    //validation rules
    protected $_rules = array(
        'insert|update' => array(
            'rules' => array(
                'title' => array('required' => true)
            ))
    );
}