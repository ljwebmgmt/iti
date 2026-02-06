<?php

class SiteConfig {

    private $_aConfig = array();

    public function __construct() {
        $aModels = ORM::for_table('setting')->find_many();
        foreach ($aModels as $oModel) {
            $val = $oModel->value;
            if($oModel->key == 'reports') {
                $arr = explode(',', $val);
                $val = [];
                foreach ($arr as $item) {
                    $parts = explode(':', $item);
                    $val[$parts[0]] = $parts[1];
                }
            }
            $this->_aConfig[$oModel->group . '_' . $oModel->key] = $val;
        }
        $_SESSION['config'] = $this->_aConfig;
    }

    public function get($group, $key) {
        return isset($this->_aConfig[$group . '_' . $key]) ? $this->_aConfig[$group . '_' . $key] : '';
    }

    public function getAll() {
        return $this->_aConfig;
    }

    public function set($group, $key, $value) {
        $oModel = ORM::for_table('setting')
                ->where('group', $group)
                ->where('key', $key)
                ->find_one();

        if (!$oModel) {
            $oModel = ORM::for_table('setting')->create();
            $oModel->key = $key;
            $oModel->group = $group;
        }
        $oModel->value = $value;
        $oModel->save();
        return $this->_aConfig[$key] = $value;
    }

}
