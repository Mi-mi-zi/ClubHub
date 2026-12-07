<?php

class UserData {
    protected $_id, $_name, $_email, $_department, $_interests, $_createdAt, $_location, $_vibeTags, $profilePicture;

    public function __construct($dbRow){
        $this->_id = $dbRow['id'];
        $this->_name = $dbRow['name'];
        $this->_email = $dbRow['email'];
        $this->_department = $dbRow['department'];
        $this->_createdAt = $dbRow['created_at'];

        //new columns: ?? keeps this working if a row has no value yet
        $this->_location = $dbRow['location'] ?? '';
        $this->_profilePicture = $dbRow['profile_picture'] ?? null;

        //interests and personal tags are stored as comma separated text
        $this->_interests = $this->splitList($dbRow['interests']) ?? '';
        $this->_vibeTags = $this->splitList($dbRow['vibe_tags'] ?? '');
    }


    protected function splitList($text){
        if ($text === null || trim($text) === '') {
            return [];
        }
        return array_map('trim', explode(",", $text));
    }

    public function getId(){ return $this->_id; }
    public function getName(){ return $this->_name; }
    public function getEmail(){ return $this->_email; }
    public function getDepartment(){ return $this->_department; }
    public function getCreatedAt(){ return $this->_createdAt; }
    public function getInterests(){ return $this->_interests; }
    public function getLocation(){ return $this->_location; }
    public function getProfilePicture(){ return $this->_profilePicture; }
    public function getVibeTags(){ return $this->_vibeTags; }

    // make initials from names
    public function getInitials() {
        $initials = '';
        //explode() needs a separator (' '), an empty string throws an error
        foreach(explode(' ',trim($this->_name)) as $part){
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }
        }
        return $initials;
    }

    public function getMemberSince() {
    return date('F Y',strtotime($this->_createdAt));
    }
}
