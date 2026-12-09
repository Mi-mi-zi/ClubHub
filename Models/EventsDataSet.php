<?php
/*
 * finding club events, creating, editing, cancelling, RSVP
 */

require_once("Models/Database.php");
require_once("Models/EventsData.php");
class EventsDataSet {
    protected $_dbHandle, $_dbInstance;

    // every event will have the same information
    protected $_select = 'SELECT e.id, e.club_id, e.title, e.starts_at, e.location, e.capacity, e.created_by, c.name AS club_name,
    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going FROM events e JOIN clubs c ON c.id = e.club_id';

    // connect to the database when a new EventDataSet is made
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
     * @return EventsData
     */
    public function fetchClubEvents($clubId) {
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.club_id = :clubId AND e.starts_at >= :now ORDER BY e.starts_at");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->execute();
        return $this->makeEvents($statement);
    }


    /**
     * future events the user has RSVP's to, soonest first
     */
    public function fetchUserEvents($userId){
        $statement = $this->_dbHandle->prepare(
            $this->_select . " WHERE e.id IN (SELECT event_id FROM
            attendance WHERE user_id = :userId) AND e.starts_at >= :now ORDER BY e.starts_at");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->execute();
        return $this->makeEvents($statement);
    }

    /*
     * leader creates new events for their club
     * leader is automatically RSVP'd
     */
    public function createEvent($clubId, $title, $startsAt, $location, $capacity, $createdBy)
    {
        // saves new event
        $statement = $this->_dbHandle->prepare(
            "INSERT INTO events (club_id, title, starts_at, location, capacity, created_by)
             VALUES (:clubId, :title, :startsAt, :location, :capacity, :createdBy)");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':title', $title);
        $statement->bindValue(':startsAt', $startsAt);
        $statement->bindValue(':location', $location);

        // capacity is optional, NULL if unlimited
        if ($capacity === null) {
            $statement->bindValue(':capacity', null, PDO::PARAM_NULL);   // blank = no limit
        } else {
            $statement->bindValue(':capacity', $capacity, PDO::PARAM_INT);
        }
        $statement->bindValue(':createdBy', $createdBy, PDO::PARAM_INT);
        $statement->execute();

        // the leader is automatically going to their own club's events
        $eventId = (int) $this->_dbHandle->lastInsertId();
        $statement = $this->_dbHandle->prepare(
            "INSERT OR IGNORE INTO attendance (user_id, event_id, registered_at)
            VALUES (:userId, :eventId, :now)");
        $statement->bindValue(':userId', $createdBy, PDO::PARAM_INT);
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'), PDO::PARAM_STR);
        $statement->execute();
    }

    // turns every row from the query into an EventsData object
    // returns them as a list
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
                    (SELECT COUNT(*) FROM memberships m WHERE m.club_id = e.club_id AND m.user_id = :userId) AS is_member,
                    (SELECT COUNT(*) FROM clubs lc WHERE lc.id = e.club_id AND lc.leader_id = :userId) AS is_leader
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
               AND EXISTS (SELECT 1 FROM memberships m 
                                    WHERE m.club_id = e.club_id AND m.user_id = :userId)
               AND (e.capacity IS NULL
                    OR (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) < e.capacity)");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->rowCount() > 0;
    }

    /*
     * "Can't go"
     * removes their RSVP (future events only, past attendance is kept)
     * */
    public function cancelRsvp($eventId, $userId)
    {
        $statement = $this->_dbHandle->prepare(
            "DELETE FROM attendance WHERE user_id = :userId AND event_id = :eventId
             AND event_id IN (SELECT id FROM events WHERE starts_at >= :now)
             AND NOT EXISTS (SELECT 1 FROM events e JOIN clubs c ON c.id = e.club_id
                                      WHERE e.id = :eventId AND c.leader_id = :userId)");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
    }

    // ids of the events this user is going to (used to pick RSVP or cancel button)
    public function fetchGoingEventIds($userId) {

        $statement = $this->_dbHandle->prepare(
            "SELECT event_id FROM attendance WHERE user_id = :userId");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    // one event as an array with going count, or null
    public function fetchEvent($eventId) {

        $statement = $this->_dbHandle->prepare(
            "SELECT e.*, (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going 
                FROM events e WHERE e.id = :eventId");
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // who is going to an event
    public function fetchAttendees($eventId) {

        $statement = $this->_dbHandle->prepare(
            "SELECT u.id, u.name, u.department, a.registered_at FROM attendance a JOIN users u ON u.id = a.user_id
                WHERE a.event_id = :eventId ORDER BY a.registered_at");
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC
        );

    }

    // leader edits on events details
    public function updateEvent($eventId, $title, $startsAt, $location, $capacity) {

        $statement = $this->_dbHandle->prepare(
            "UPDATE events SET title = :title, starts_at = :startsAt, location = :location, capacity = :capacity
                WHERE id = :eventId"
        );
        $statement->bindValue(':title', $title);
        $statement->bindValue(':startsAt', $startsAt);
        $statement->bindValue(':location', $location);
        if ($capacity === null) {
            $statement->bindValue(':capacity', null, PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':capacity', $capacity, PDO::PARAM_INT);
        }
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->execute();
    }

    //deletes the event and everyone's RSVP to it
    public function cancelEvent($eventId)
    {
        $this->_dbHandle->beginTransaction();
        $statement = $this->_dbHandle->prepare("DELETE FROM attendance WHERE event_id = :eventId");
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->execute();
        $statement = $this->_dbHandle->prepare("DELETE FROM events WHERE id = :eventId");
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->execute();
        $this->_dbHandle->commit();

    }

    // bell notification for everyone going to the event (except the leader making the change)
    public function notifyAttendees($eventId, $type, $message, $link, $exceptUserId)
    {
        $statement = $this->_dbHandle->prepare(
            "INSERT INTO notifications (user_id, type, club_id, event_id, message, link, is_read, created_at)
            SELECT a.user_id, :type, e.club_id, CASE WHEN :type = 'event_cancelled' THEN NULL ELSE e.id END,
                   :message, :link, 0, :now 
                   FROM attendance a JOIN events e ON e.id = a.event_id
                   WHERE a.event_id = :eventId AND a.user_id != :exceptUserId");
        $statement->bindValue(':type', $type);
        $statement->bindValue(':message', $message);
        $statement->bindValue(':link', $link);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':eventId', $eventId, PDO::PARAM_INT);
        $statement->bindValue(':exceptUserId', $exceptUserId, PDO::PARAM_INT);
        $statement->execute();

    }

}