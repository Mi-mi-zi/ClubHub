<?php

class EventsData {
    protected $_id, $_clubId, $_clubName, $_title, $_startsAt, $_location, $_capacity, $_createdBy, $_going;

    public function __construct($dbRow) {
        $this->_id = $dbRow['id'];
        $this->_clubId = $dbRow['club_id'];
        $this->_clubName = $dbRow['club_name'];
        $this->_title = $dbRow['title'];
        $this->_startsAt = $dbRow['starts_at'];
        $this->_location = $dbRow['location'];
        $this->_capacity = $dbRow['capacity'];
        $this->_createdBy = $dbRow['created_by'];
        $this->_going = $dbRow['going'];
    }

    public function getId() { return $this->_id; }
    public function getClubId() { return $this->_clubId; }
    public function getClubName() { return $this->_clubName; }
    public function getTitle() { return $this->_title; }
    public function getStartsAt() { return $this->_startsAt; }
    public function getLocation() { return $this->_location; }
    public function getCapacity() { return $this->_capacity; }
    public function getCreatedBy() { return $this->_createdBy; }
    public function getGoing() { return $this->_going; }

    // for the date box
    public function getDay() {return strtoupper(date('D', strtotime($this->_startsAt))); }
    public function getDate() {return date('H:i', strtotime($this->_startsAt)); }

    // spaces left, or null if theres no limit
    public function getPlacesLeft() {
        if ($this->_capacity === null) {
            return null;
        }
        return max(0, (int) $this->_capacity - $this->_going);
    }

    public function isFull() {
        return $this->getPlacesLeft() === 0;
    }

}