<?php

class Resource extends JModel {
	public static $_table = 'resources';
    //fields
    protected $_fields = array(
        'id',
        'route',
        'page_title',
        'group',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by'
    );
    //validation rules
    protected $_rules = array(
        'insert' => array(
            'rules' => array(
                'route' => array('required' => true)
            )),
        'update' => array(
            'rules' => array(
                'route' => array('required' => true),
            )),
    );
}