<?php

require_once("Models/Database.php");
require_once("Models/EventsData.php");
class EventsDataSet {
    protected $_dbHandle, $_dbInstance;

    // every event will have the same information
    protected $_select = 'SELECT e.id, e.club_id, e.title, e.starts_at, e.location, e.capacity, e.created_by, c.name AS club_name,
    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going FROM events e JOIN clubs c ON c.id = e.club_id';

    public function __construct() {
        $this->_dbInstance = Database::getInstance();
        $this->_dbHandle = $this->_dbInstance->getdbConnection();
    }

    /**
     * events from all clubs in the next 7 days, in order of earliest first
     */
    public function fetchEventsThisWeek($limit = 3) {
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.starts_at BETWEEN :now AND :weekAhead ORDER BY e.starts_at LIMIT :limit");
        $statement->bindVAlue(':now', date('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->bindValue(':weekAhead', date('Y-m-d H:i:s', strtotime('+7 days')), PDO::PARAM_STR);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $this->makeEvents($statement);
    }

    /**
     * turns each row into an eventData object
     * @param $clubId
     * @return void
     */
    public function fetchClubEvents($clubId) {
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.club_id = :clubId AND e.starts_at >= :now ORDER BY e.starts_at");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':now', date('Y-m-d H:i:s'), PDO::PARAM_STR);
        return $this->makeEvents($statement);
        $statement->execute();
    }


    public function fetchUserEvents($userId){
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.id IN (SELECT event_id FROM
            attendance WHERE user_id = :userId) AND e.starts_at >= :now ORDER BY e.starts_at");
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->bindValue(':now', date('Y-m-d H:i:s'), PDO::PARAM_STR);


    }

    public function createEvent($clubId, $title, $startsAt, $location, $capacity, $createdBy)
    {
        $statement = $this->_dbHandle->prepare(
            "INSERT INTO events (club_id, title, starts_at, location, capacity, created_by)
             VALUES (:clubId, :title, :startsAt, :location, :capacity, :createdBy)");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':title', $title);
        $statement->bindValue(':startsAt', $startsAt);
        $statement->bindValue(':location', $location);
        if ($capacity === null) {
            $statement->bindValue(':capacity', null, PDO::PARAM_NULL);   // blank = no limit
        } else {
            $statement->bindValue(':capacity', $capacity, PDO::PARAM_INT);
        }
        $statement->bindValue(':createdBy', $createdBy, PDO::PARAM_INT);
        $statement->execute();
    }
    protected function makeEvents($statement) {
        $dataSet = [];
        while ($row = $statement->fetch()) {
            $dataSet[] = new EventsData($row);
        }
        return $dataSet;
    }


}