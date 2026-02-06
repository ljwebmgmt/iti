<?php

class ControllerUser extends BaseController {
	
    public function login() {
        $req = $this->app->request();
        $data = $req->post();
        $oModel = Model::factory('User')->create();
        $aResult = $oModel->authenticate($data);
        $res = array();
        if (!isset($aResult['error'])) {
            $url = HTTP_MAIN_SERVER . 'dashboard';
            if(isset($_SESSION['redirect_url']) && $_SESSION['redirect_url'])
                $url = HTTP_MAIN_SERVER . $_SESSION['redirect_url'];
            $res['url'] = $url;
        }
        else
            $res['error'] = $aResult['error'];
        echo json_encode($res);
    }
    
    public function loginForm() {
        if (isset($_SESSION['user_id'])) {
            session_unset();
        }
        $data['header_title'] = 'Login'; 
        $data['aScript'][] = 'assets/js/user/login.js';
        $this->app->render('user/login.php',$data);
    }

    public function logout() {
        if(isset($_SESSION['user_id'])) {
            $_SESSION = array();
            session_regenerate_id(); 
            session_destroy();
        }
        $this->app->redirect(HTTP_MAIN_SERVER . 'login');
    }

    public function passwordForm() {
        if (isset($_SESSION['user_id'])) {
            $this->app->redirect(HTTP_MAIN_SERVER . 'dashboard');
        }
        $data['header_title'] = 'Forgot Password'; 
        $data['email'] = $this->request->get('email','');
        $data['aScript'][] = 'assets/js/user/reset_password.js';
        $this->app->render('user/forgot_password.php',$data);
    }

    public function resetPassword() {
        echo json_encode(self::resetPass());
    }

    public static function resetPass() {
        $app = \Slim\Slim::getInstance();
        $req = $app->request();
        $data = $req->post();
        $oModel = Model::factory('User')->create();
        $aResult = $oModel->resetPassword($data);
        if(isset($aResult['password']) && $aResult['password'] != '') {
            $view = $app->view();
            $view->setData($aResult);
            $html = $view->fetch('user/email/reset_password.php');
            sendEmail('Account Password Reset',$html,array($data['email']));
            $res['success'] = 'Your password reset request has been received, please check your email for further instructions';
        }
        else
            $res['error'] = $aResult['error'];
        return $res;
    }

    public function password() {
        $data['header_title'] = 'Change Password'; 
        $data['aUser'] = ORM::for_table('users')->find_one($_SESSION['user_id'])->as_array();
        $data['aScript'][] = 'assets/js/user/change_password.js';
        $this->app->render('user/change_password.php',$data);
    }

    public function changePassword() {
        echo json_encode(self::changeUserPassword($_SESSION['user_id'],$this->app->request()->post()));
    }

    public static function changeUserPassword($userId, $params) {
        $res = array();
        try {            
            $oUser = Model::factory('User')->find_one($_SESSION['user_id']);
            if(!$oUser)
                throw new Exception('An error occurred while processing your request, please try again');
            if($oUser->password != hash('sha256',$params['current_password']))
                throw new Exception('Current password is incorrect');
            if($params['new_password'] == $params['current_password'])
                throw new Exception('New password cannot be same to old one');
            if($params['new_password'] != $params['confirm_password'])
                throw new Exception('Passwords do not match');
            if(strlen($params['new_password']) < 8)
                throw new Exception('Password should be atleast 8 characters long');
            $oUser->password = hash('sha256',$params['new_password']);
            $oUser->save();
            if($oUser->hasErrors())
                throw new Exception(CHtml::errorSummary($oUser));
            $res['success'] = 'Password changed successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        return $res;
    }

    public function viewUsers($type = 0) {
        $data['header_title'] = $type == 2 ? 'Customers' : 'Users';
        $aUsers = ORM::for_table('users')
                    ->table_alias('u')
                    ->select_many_expr('u.id','u.name','u.email',array('user_type' => 'ut.title'),'u.created_at','u.phone',array('panoramas' => 'GROUP_CONCAT(c.name SEPARATOR "<br/>")'))
                    ->inner_join('user_types','u.user_type = ut.id AND ut.is_deleted = 0','ut')
                    ->left_outer_join('customers','FIND_IN_SET(c.id,u.panorama_ids) AND c.is_deleted = 0','c')
                    ->where('u.is_deleted',0)
                    ->order_by_asc('u.name')
                    ->group_by('u.id');
        if($type > 0)
            $aUsers = $aUsers->where('u.user_type',$type);
        $data['users'] = $aUsers->find_array();
        $data['aTypes'] = CHtml::listData(ORM::for_table('user_types')->where('is_deleted',0)->find_array(),'id','title');
        $data['iType'] = $type;
        $data['sType'] = ($type > 0 ? $data['aTypes'][$type] : 'All');
        $this->app->render('user/list.php',$data);
    }

    public function userForm($id = 0) {
        $iType = $this->app->request()->get('type',0);
        $data['header_title'] = ($id > 0 ? 'Edit' : 'Add') . ' User';
        $aUser = null;
        if($id > 0) {
            $oUser = Model::factory('User')->table_alias('u')->select_many_expr('u.*','ut.type')->inner_join('user_types',array('ut.id','=','u.user_type'),'ut')->where('u.id',$id)->find_one();
            if(!$oUser) {
                $this->app->flash('error','No user found');
                $this->app->redirect(HTTP_MAIN_SERVER . 'user/list');
            }
            $aUser = $oUser->as_array();
        }
        $data['user'] = $aUser;
        $data['id'] = $id;
        $oTypes = ORM::for_table('user_types')->where('is_deleted',0);
        if($iType > 0)
            $oTypes = $oTypes->where('id',$iType);
        $aTypes = $oTypes->find_array();
        $data['aTypes'] = CHtml::listData($aTypes,'id','title');
        $data['aPanoramas'] = CHtml::listData(ORM::for_table('customers')->select_many('id','name')->where('is_deleted',0)->find_array(),'id','name');
        $data['iType'] = $iType;
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aVarScript'][] = 'var userTypes = JSON.parse(\'' . json_encode(CHtml::listData($aTypes,'id','type')) . '\');';
        $this->app->render('user/form.php',$data);
    }

    public function saveUser($id = 0) {
        $res = array();
        ORM::get_db()->beginTransaction();
        try {
            $params = $this->app->request()->post();
            if($params['password'] != '' && $params['password'] != $params['confirm_password'])
                throw new Exception('Passwords do not match');
            if($params['password'] != '' && strlen($params['password']) < 8)
                throw new Exception('Password should be atleast 8 characters long');
            $bInsert = $id == 0;
            if(!$bInsert) {
                $oUser = Model::factory('User')->find_one($id);
                if(!$oUser)
                    throw new Exception('An error occurred while processing your request, please try again');
            }
            else
                $oUser = Model::factory('User')->create();
            if($params['password'] != '')
                $params['password'] = hash('sha256',$params['password']);
            else
                unset($params['password']);
            if(isset($_FILES['avatar']) && !empty($_FILES['avatar'])) {
                $attachment =  $_FILES['avatar'];
                $name = date('YmdHis') . '_' . $attachment['name'];
                $attachment['new_name'] = $name;
                $result = uploadFile($attachment, 'avatars');
                if(isset($result['success']))
                    $params['avatar'] = $name;
            }
            $params['panorama_ids'] = !empty($params['panorama_ids']) ? implode(',', $params['panorama_ids']) : '';
            $oUser->setFields($params);
            $oUser->save();
            if ($oUser->hasErrors())
                throw new Exception(CHtml::errorSummary($oUser));
            if($bInsert)
                $id = ORM::get_db()->lastInsertId();
            if($bInsert && $params['send_email'] == 1) {
                self::userEmail($params);
            }
            $res['success'] = ($oUser->user_type == 2 ? 'Customer' : 'User') . ' ' . (!$bInsert ? 'edited' : 'created') . ' successfully';
            ORM::get_db()->commit();
        }
        catch(Exception $ex) {
            ORM::get_db()->rollBack();
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function userEmail($params) {
        $view = $this->app->view();
        $view->setData($params);
        $html = $view->fetch('user/email/user_created.php');
        return sendEmail((isset($params['confirm_password']) ? 'New Account Created' : 'User Account Information'),$html,array($params['email']));
    }

    public function getCityState($code) {
        $res = array();
        try {
            $oOrm = ORM::for_table('us_city_state_county_zip')->select_many('city','state')->where('zip',$code)->find_one();
            if($oOrm)
                $res = $oOrm->as_array();
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteUser($id) {
        $res = array();
        try {
            $oUser = Model::factory('User')->find_one($id);
            if(!$oUser)
                throw new Exception('User not found');
            $oUser->is_deleted = 1;
            $oUser->save();
            if ($oUser->hasErrors())
                throw new Exception(CHtml::errorSummary($oUser));
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function permission() {
        $data['header_title'] = 'User Permissions';
        $data['aUserTypes'] = CHtml::listData(ORM::for_table('user_types')->where('is_deleted',0)->find_array(),'id',function($row) { return array('type' => $row['type'],'title' => $row['title']); });
        $data['aPermissions'] = CHtml::listData(ORM::for_table('user_type_permissions')->where('is_deleted',0)->find_array(),'resource_id','right','type_id');
        $data['aResources'] = CHtml::listData(ORM::for_table('resources')->where('is_deleted',0)->find_array(),'id','page_title','group');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('user/permission.php',$data);
    }

    public function savePermissions() {
        $res = array();
        ORM::get_db()->beginTransaction();
        try {
            $params = $this->app->request()->post();
            foreach ($params['permissions'] as $typeId => $resources) {
                foreach($resources as $resourceId => $right) {
                    $oObj = Model::factory('UserTypePermission')->where('type_id',$typeId)->where('resource_id',$resourceId)->find_one();
                    if(!$oObj)
                        $oObj = Model::factory('UserTypePermission')->create();
                    $oObj->setFields(array('type_id' => $typeId,'resource_id' => $resourceId,'right' => $right));
                    $oObj->save();
                    if ($oObj->hasErrors())
                        throw new Exception(CHtml::errorSummary($oObj));
                }
            }
            $res['success'] = 'User Permissions have been saved successfully';
            ORM::get_db()->commit();
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
            ORM::get_db()->rollBack();
        }
        echo json_encode($res);
    }

    public function profile($id) {
        $data['header_title'] = 'Edit Profile';
        $oUser = Model::factory('User')->find_one($id);
        if(!$oUser) {
            $this->app->flash('error','An error occcurred while processing your request.');
            $this->app->redirect(HTTP_MAIN_SERVER . 'dashboard');
        }
        $aUser = $oUser->as_array();
        $data['user'] = $aUser;
        $data['id'] = $id;
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('user/profile.php',$data);
    }

    public function editProfile($id) {
        $params = $this->app->request()->post();
        $res = self::updateProfile($id,$params);
        if(isset($res['success']) && $res['success'] != '') {
            $_SESSION['name'] = $params['name'];
            $_SESSION['email'] = $params['email'];
            if(isset($res['avatar']) && $res['avatar'] != '')
                $_SESSION['avatar'] = $avatar;
        }
        echo json_encode($res);
    }

    public static function updateProfile($userId, $params) {
        $res = array();
        ORM::get_db()->beginTransaction();
        try {
            $oUser = Model::factory('User')->find_one($userId);
            if(!$oUser)
                throw new Exception('An error occurred while processing your request, please try again');
            if(isset($_FILES['avatar']) && !empty($_FILES['avatar']) && $_FILES['avatar']['name'] != '') {
                $attachment =  $_FILES['avatar'];
                $avatar = date('YmdHis') . '_' . $attachment['name'];
                $attachment['new_name'] = $avatar;
                $result = uploadFile($attachment, 'avatars');
                if(isset($result['success']))
                    $params['avatar'] = $avatar;
            }
            $oUser->setFields($params);
            $oUser->save();
            if ($oUser->hasErrors())
                throw new Exception(CHtml::errorSummary($oUser));
            $res['success'] = 'Profile updated successfully';
            ORM::get_db()->commit();
            if(isset($avatar))
                $res['avatar'] = $avatar;
        }
        catch(Exception $ex) {
            ORM::get_db()->rollBack();
            $res['error'] = $ex->getMessage();
        }
        return $res;
    }

    public function resendEmail($id) {
        $res = array();
        try {
            $oUser = Model::factory('User')->find_one($id);
            if(!$oUser)
                throw new Exception('An error occurred while processing your request, please try again');
            $params = array('name' => $oUser->name,'email' => $oUser->email);
            self::userEmail($params);
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function attendance($field) {
        echo json_encode(self::userAttendance($field,$_SESSION['user_id']));
    }

    public static function userAttendance($field,$userId) {
        $res = array();
        try {
            $oAttendance = User::attendance($userId);
            if(!$oAttendance)
                throw new Exception('An error occurred while processing your request');
            $time = date('H:i:s');
            $oAttendance->{$field} = $time;
            if($field == 'check_out')
                $oAttendance->num_hours = round(abs(strtotime($oAttendance->check_out) - strtotime($oAttendance->check_in)) / 3600,2);
            $oAttendance->save();
            if($oAttendance->hasErrors())
                throw new Exception(CHtml::errorSummary($oAttendance));
            $res['time'] = date('h:i A',strtotime($time));
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        return $res;
    }

    public function address($userId) {
        $res = array();
        try {
            $params = $this->app->request()->post();
            $this->saveAddress($params,$userId,$params['id']);
            $res['success'] = 'Address saved successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public static function saveAddress($params, $userId, $id = 0) {
        if($id > 0) {
            $oAddress = Model::factory('CustomerAddress')->find_one($id);
            if(!$oAddress)
                throw new Exception('An error occurred while processing your request');
        }
        else
            $oAddress = Model::factory('CustomerAddress')->create();
        if($params['is_default'] == 1)
            ORM::raw_execute('UPDATE customer_addresses SET is_default = 0 WHERE user_id = ? AND address_type = ?',array($userId,$params['address_type']));
        $params['user_id'] = $userId;
        $oAddress->setFields($params);
        $oAddress->save();
        if($oAddress->hasErrors())
            throw new Exception(CHtml::errorSummary($oAddress));
        return $oAddress->id();
    }

    public function deleteAddress($id) {
        $res = array();
        try {
            $oAddress = Model::factory('CustomerAddress')->find_one($id);
            if(!$oAddress)
                throw new Exception('Address not found');
            $oAddress->is_deleted = 1;
            $oAddress->save();
            if ($oAddress->hasErrors())
                throw new Exception(CHtml::errorSummary($oAddress));
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function groups() {
        $data['header_title'] = 'User Groups';
        $data['aGroups'] = ORM::for_table('user_groups')
                                ->table_alias('g')
                                ->select_many_expr('g.id','g.title',array('users' => 'GROUP_CONCAT(DISTINCT gu.user_id)'),array('usernames' => 'GROUP_CONCAT(DISTINCT u.name)'),'g.created_at')
                                ->left_outer_join('user_group_users','g.id = gu.group_id AND gu.is_deleted = 0','gu')
                                ->left_outer_join('users',array('u.id','=','gu.user_id'),'u')
                                ->where('g.is_deleted',0)
                                ->group_by('g.id')
                                ->find_array();
        $data['aUsers'] = CHtml::listData(User::getUsers(),'id','name');
        $data['aScript'][] = 'assets/js/crud.js';
        $this->app->render('user/groups.php',$data);
    }
  
    public function saveGroup() {
        $res = array();
        try {
            $params = $this->app->request()->post();
            $id = $params['id'];
            $bInsert = $id == 0;
            if(!$bInsert) {
                $oGroup = Model::factory('UserGroup')->find_one($id);
                if(!$oGroup)
                    throw new Exception('An error occurred while processing your request, please try again');
            }
            else
                $oGroup = Model::factory('UserGroup')->create();
            $oExist = Model::factory('UserGroup')->where('title',$params['title'])->where('is_deleted',0);
            if(!$bInsert)
                $oExist = $oExist->where_not_equal('id',$id);
            $oExist = $oExist->find_one();
            if($oExist)
                throw new Exception('Duplicate entry for User Group Title, please enter a unique title');
            unset($params['id']);
            $oGroup->title = $params['title'];
            $oGroup->save();
            if ($oGroup->hasErrors())
                throw new Exception(CHtml::errorSummary($oGroup));
            if($bInsert)
                $id = ORM::get_db()->lastInsertId();
            else
                ORM::raw_execute('DELETE FROM user_group_users WHERE group_id = ?',array($id));
            foreach($params['users'] as $user) {
                $oUser = Model::factory('UserGroupUser')->create();
                $oUser->setFields(array('group_id' => $id,'user_id' => $user));
                $oUser->save();
                if ($oUser->hasErrors())
                    throw new Exception(CHtml::errorSummary($oUser));
            }
            $res['success'] =  'User Group ' . (!$bInsert ? 'edited' : 'created') . ' successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function deleteGroup($id) {
        $res = array();
        try {
            $oGroup = Model::factory('UserGroup')->find_one($id);
            if(!$oGroup)
                throw new Exception('An error occurred while processing your request, please try again');
            $oGroup->is_deleted = 1;
            $oGroup->save();
            if ($oGroup->hasErrors())
                throw new Exception(CHtml::errorSummary($oGroup));
            $oUsers = $oGroup->details()->find_many();
            if($oUsers) {
                foreach($oUsers as $oUser) {
                    $oUser->is_deleted = 1;
                    $oUser->save();
                    if ($oUser->hasErrors())
                        throw new Exception(CHtml::errorSummary($oUser));
                }
            }
            $res['success'] = true;
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function changePanorama($id) {
        if($id != $_SESSION['panorama_id'])
            $_SESSION['panorama_id'] = $id;
        $this->app->flash('success','Panorama instance switched to ' . $this->request->post('name'));
        echo json_encode(['success' => true]);
    }
}