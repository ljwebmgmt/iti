<?php

/**
 * User: Moiz Zulfiqar
 * Date: 29/08/14
 * Fund Type Model
 */

class JModel extends Model {
    
    public function  afterValidate() {
        parent::afterValidate();
        if($this->getScenario() == 'insert'){
            $this->created_at = $this->date();
            $this->created_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
        }
        if($this->getScenario() == 'update'){
            $this->updated_at = $this->date();
            $this->updated_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
        }
        return;
    }
    
}