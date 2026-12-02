<?php


/*
 * ClubData - one club from the clubs table, plus counts worked out in the query
 * */
class ClubData
{
    protected $_id, $_name, $_description, $_tags, $_leaderId, $_leaderName,
    $_createdAt, $_memberCount, $_departmentCount, $_nextEvent, $_isMember;

    public function __construct($dbRow){
        $this->_id = $dbRow['id'];
        $this->_name = $dbRow['name'];
        $this->_description = $dbRow['description'];
        $this->_leaderId = $dbRow['leader_id'];
        $this->_leaderName = $dbRow['leader_name'];
        $this->_createdAt = $dbRow['created_at'];
        $this->_memberCount = $dbRow['member_count'];
        $this->_departmentCount = $dbRow['department_count'];
        $this->_nextEvent = $dbRow['next_event'];
        $this->_isMember = (bool) $dbRow['is_member'];


        //tags are stored as text, e.g "Sport and fitness, Beginners welcome"
        $this->_tags = [];
        if($dbRow['tags'] !== ''){
            $this->_tags = array_map('trim', explode(',', $dbRow['tags']));
        }
    }

    public function getId(){
        return $this->_id;
    }
    public function getName(){
        return $this->_name;
    }
    public function getDescription(){
        return $this->_description;
    }
    public function getTags(){
        return $this->_tags;
    }
    public function getLeaderId(){
        return $this->_leaderId;
    }
    public function getLeaderName(){
        return $this->_leaderName;
    }
    public function getCreatedAt(){
        return $this->_createdAt;
    }
    public function getMemberCount(){
        return $this->_memberCount;
    }
    public function getDepartmentCount(){
        return $this->_departmentCount;
    }
    public function isMember(){
        return $this->_isMember;
    }

    //e.g "Sun 6 Dec", or null if no events are planned
    public function getNextEvent(){
        if (empty($this->_nextEvent)){
            return null;
        }
        return date('D j M', strtotime($this->_nextEvent));
    }
}