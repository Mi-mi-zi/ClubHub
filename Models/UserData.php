<?php

class UserData {
    protected $_id, $_name, $_email, $_department, $_interests, $_createdAt;

    public function __construct($dbRow){
        $this->_id = $dbRow['id'];
        $this->_name = $dbRow['name'];
        $this->_email = $dbRow['email'];
        $this->_department = $dbRow['department'];
        $this->_createdAt = $dbRow['created_at'];

        // interests are stored as text
        $this->_interests = $dbRow['interests'] === '' ? [] : array_map('trim', explode(',', $dbRow['interests']));
    }

    public function getId(){ return $this->_id; }
    public function getName(){ return $this->_name; }
    public function getEmail(){ return $this->_email; }
    public function getDepartment(){ return $this->_department; }
    public function getCreatedAt(){ return $this->_createdAt; }
    public function getInterests(){ return $this->_interests; }

    // make initials from names
    public function getInitials() {
        $initials = '';
        foreach(explode('',$this->_name) as $part){
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials;
    }

    public function getMemberSince() {
    return date('F Y',strtotime($this->_createdAt));
    }
}
