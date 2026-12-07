<?php

require_once("Models/Database.php");
require_once("Models/EventsData.php");
class EventsDataSet {
    protected $_dbHandle, $_dbInstance;

    // every event will have the same information
    protected $_select = 'SELECT e.id, e.club_id, e.title, e.starts_at, e.location, e.capacity, e.created_by, c.name AS club_name,
    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going FROM events e JOIN clubs c ON c.id = e.club_id';

    // connect to the databse when a new EventDataSet is made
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
        // events happening now and 7 seven days from now
        $statement->bindVAlue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->bindValue(':weekAhead', gmdate('Y-m-d H:i:s', strtotime('+7 days')), PDO::PARAM_STR);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $this->makeEvents($statement);
    }

    /**
     * clubs future events
     * fetches earliest event first
     * @param $clubId
     * @return void
     */
    public function fetchClubEvents($clubId) {
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.club_id = :clubId AND e.starts_at >= :now ORDER BY e.starts_at");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->execute();
        return $this->makeEvents($statement);
    }


    public function fetchUserEvents($userId){
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.id IN (SELECT event_id FROM
            attendance WHERE user_id = :userId) AND e.starts_at >= :now ORDER BY e.starts_at");
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->bindValue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);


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

    /*
        * Events page: every future event, soonest first, with its club name,
        * how many are going, and whether this user is going / in the club
        * */
    public function fetchUpcomingEventsForUser($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT e.id, e.club_id, e.title, e.starts_at, e.location, e.capacity,
                    c.name AS club_name,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id AND a.user_id = :userId) AS is_going,
                    (SELECT COUNT(*) FROM memberships m WHERE m.club_id = e.club_id AND m.user_id = :userId) AS is_member
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             WHERE e.starts_at >= :now
             ORDER BY e.starts_at");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }


    /*
     * Future events this user is going to
     * */
    public function fetchEventsUserIsGoingTo($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT e.*, c.name AS club_name
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             JOIN attendance a ON a.event_id = e.id AND a.user_id = :userId
             WHERE e.starts_at >= :now
             ORDER BY e.starts_at");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
     * "I'm going"
     * only adds the RSVP if the event is in the future and not full.
     * INSERT OR IGNORE: does nothing if they're already going
     * */
    public function rsvp($eventId, $userId)
    {
        $statement = $this->_dbHandle->prepare(
            "INSERT OR IGNORE INTO attendance (user_id, event_id, registered_at)
             SELECT :userId, e.id, :now FROM events e
             WHERE e.id = :eventId
               AND e.starts_at >= :now
               AND (e.capacity IS NULL
                    OR (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) < e.capacity)");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
    }

    /*
     * "Can't go"
     * removes their RSVP (future events only, past attendance is kept)
     * */
    public function cancelRsvp($eventId, $userId)
    {
        $statement = $this->_dbHandle->prepare(
            "DELETE FROM attendance WHERE user_id = :userId AND event_id = :eventId
             AND event_id IN (SELECT id FROM events WHERE starts_at >= :now)");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
    }

}