<?php

class TestUser extends BaseTestModel {
    protected $table = 'pm_users';
    
    public function isRealNameVerified() {
        return $this->is_real_name_verified == 1;
    }
    
    public function isFaceVerified() {
        return $this->is_face_verified == 1;
    }
}