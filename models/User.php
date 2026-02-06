<?php

class User extends JModel {

    public static $_table = 'users';
    //fields
    protected $_fields = array(
        'id',
        'email',
        'password',
        'name',
        'user_type',
        'phone',
        'avatar',
        'group_members',
        'manager',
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
                'name' => array('required' => true),
                'user_type' => array('required' => true)
            )),
        'update' => array(
            'rules' => array(
                'user_type' => array('required' => true)
            )),
    );

    public function beforeValidate() {
        $bResult = parent::beforeValidate();
        if($this->email == '')
            return $bResult;
        if ($this->getScenario() == 'insert') {
            $iCount = ORM::for_table(self::$_table)->where('email', $this->email)->where('is_deleted',0)->count();
            if ($iCount > 0) {
                $this->addError('user_id', 'Duplicate Entry, Email already exists');
            }
        }
        else if ($this->getScenario() == 'update') {
            $iCount = ORM::for_table(self::$_table)->where('email', $this->email)->where('is_deleted',0)->where_not_equal('id',$this->id)->count();
            if ($iCount > 0) {
                $this->addError('user_id', 'Duplicate Entry, Email already exists');
            }   
        }
        return $bResult;
    }

    public function addresses() {
        return $this->has_many('CustomerAddress','user_id');
    }

    public function groups() {
        return $this->has_many('UserGroupUser','user_id');
    }

    public function authenticate($data) {
        try {
            if (trim($data['email']) == "")
                throw new Exception("Email Required");
            if (trim($data['password']) == "")
                throw new Exception('');

            $oModel = Model::factory('User')->where('email', $data['email'])->where('is_deleted',0)->find_one();
            if (!$oModel)
                throw new Exception('');
            if($oModel->password != hash('sha256',$data['password']))
                throw new Exception('');

            $aResult = $oModel->as_array();
            /* SESSION VARIABLES */
            $_SESSION['user_id'] = $aResult['id'];
            $_SESSION['name'] = $aResult['name'];
            $_SESSION['email'] = $aResult['email'];
            $panoramas = $aResult['panorama_ids'] != '' ? explode(',', $aResult['panorama_ids']) : [];
            $_SESSION['panoramas'] = $panoramas;
            $_SESSION['panorama_id'] = !empty($panoramas) ? $panoramas[0] : 0;
            $roles = CHtml::listData(ORM::for_table('user_types')->where('is_deleted',0)->find_array(),'id','type');
            foreach ($roles as $typeId => $role) {
                if($aResult['user_type'] == $typeId)
                    $_SESSION['is_' . $role] = true;
                else
                    $_SESSION['is_' . $role] = false;
            }
            $_SESSION['permissions'] = CHtml::listData(ORM::for_table('user_type_permissions')
                                            ->select_many('r.route','up.right')
                                            ->table_alias('up')
                                            ->inner_join('resources',array('r.id','=','up.resource_id'),'r')
                                            ->where('up.type_id',$aResult['user_type'])
                                            ->find_array(),'route','right');
            $_SESSION['avatar'] = $aResult['avatar'];
            if(!$_SESSION['is_administrator']) {
                $oOrm = ORM::for_table('users')->where('is_deleted',0)->where('user_type',1)->find_one();
                $_SESSION['admin_email'] = $oOrm->email;
            }
            else
                $_SESSION['admin_email'] = $_SESSION['email'];
            if($aResult['group_members'] != '')
                $_SESSION['group_members'] = explode(',', $aResult['group_members']);
            $_SESSION['manager'] = $aResult['manager'];
        } catch (Exception $ex) {
            $aResult['error'] = "The email address or password you entered was incorrect. Please try again.";
        }
        return $aResult;
    }

    public static function attendance($id) {
        try {
            $oAttendance = Model::factory('Timesheet')->where('user_id',$id)->where('date',date('Y-m-d'))->find_one();
            if(!$oAttendance) {
                $oAttendance = Model::factory('Timesheet')->create();
                $oAttendance->setFields(array('user_id' => $id,'date' => date('Y-m-d')));
                $oAttendance->save();
                if($oAttendance->hasErrors())
                    throw new Exception('');
            }
            $_SESSION['check_in'] = $oAttendance->check_in;
            $_SESSION['check_out'] = $oAttendance->check_out;
            return $oAttendance;
        }
        catch(Exception $ex) {}
    }

    public function resetPassword($data) {
        $aResult = array();
        try {
            if (trim($data['email']) == "")
                throw new Exception("Email Required");

            $oModel = Model::factory('User')->where('email', $data['email'])->find_one();
            if (!$oModel)
                throw new Exception("No user found with given email address");
            $password = substr(md5(time()), 0, 10);
            $oModel->password = hash('sha256',$password);
            $oModel->save();
            $aResult['password'] = $password;
            $aResult['name'] = $oModel->name;
        } catch (Exception $ex) {
            $aResult['error'] = $ex->getMessage();
        }
        return $aResult;
    }

    public static function getUsers($types = array(),$excludeOwn = false) {
        if($_SESSION['is_customer'])
            return array();
        $aUsers = ORM::for_table('users')
                    ->table_alias('u')
                    ->select_many_expr('u.id','u.name','ut.type','u.email')
                    ->inner_join('user_types',array('u.user_type','=','ut.id'),'ut')
                    ->where('u.is_deleted',0);
        if(!empty($types))
            $aUsers = $aUsers->where_in('ut.type',$types);
        else
            $aUsers = $aUsers->where_not_equal('ut.type','customer');
        if($excludeOwn)
            $aUsers = $aUsers->where_not_equal('u.id',$_SESSION['user_id']);
        return $aUsers->order_by_asc('ut.type')->order_by_asc('u.name')->find_array();
    }

    public function checkRole($typeId, $role) {
        $oOrm = ORM::for_table('user_types')->find_one($typeId);
        $bRole = false;
        if($oOrm)
            $bRole = $oOrm->type == $role;
        return $bRole;
    }

    public static function getPTOBalance($userId) {
        $oPTO = ORM::for_table('employee_pto')->where('user_id',$userId)->where('year',date('Y'))->find_one();
        $iBalance = 0;
        if($oPTO)
            $iBalance = $oPTO->total_pto - $oPTO->pto_consumed;
        return $iBalance;
    }
}
?>