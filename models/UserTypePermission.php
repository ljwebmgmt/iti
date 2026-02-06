<?php

class UserTypePermission extends JModel {

    public static $_table = 'user_type_permissions';
    //fields
    protected $_fields = array(
        'id',
        'type_id',
        'resource_id',
        'right',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
        'is_deleted'
    );
    //validation rules
    protected $_rules = array(
        'insert' => array(
            'rules' => array(
                'type_id' => array('required' => true),
                'resource_id' => array('required' => true)
            )),
        'update' => array(
            'rules' => array(
                'type_id' => array('required' => true),
                'resource_id' => array('required' => true)
            )),
    );

    public function beforeValidate() {
        $bResult = parent::beforeValidate();
        if ($this->getScenario() == 'insert') {
            $iCount = ORM::for_table(self::$_table)->where('type_id', $this->type_id)->where('resource_id',$this->resource_id)->count();
            if ($iCount > 0) {
                $this->addError('resource_id', 'Duplicate Entry, Permission for this resource already exists');
            }
        }
        else if ($this->getScenario() == 'update') {
            $iCount = ORM::for_table(self::$_table)->where('type_id', $this->type_id)->where('resource_id',$this->resource_id)->where_not_equal('id',$this->id)->count();
            if ($iCount > 0) {
                $this->addError('resource_id', 'Duplicate Entry, Permission for this resource already exists');
            }   
        }
        return $bResult;
    }
}
?>