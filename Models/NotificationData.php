<?php
class NotificationData
{
    protected $_id, $user_id, $_type, $_clubId, $_eventId, $_message, $_link, $_isRead, $_createdAt;

    public function __construct($dbRow)
    {
        $this->_id = $dbRow['id'];
        $this->user_id = $dbRow['user_id'];
        $this->_type = $dbRow['type'];
        $this->_clubId = $dbRow['club_id'] !== null ? (int)$dbRow['club_id'] : null;
        $this->_eventId = $dbRow['event_id'] !== null ? (int)$dbRow['event_id'] : null;
        $this->_message = $dbRow['message'];
        $this->_link = $dbRow['link'];
        $this->_isRead = $dbRow['is_read'];
        $this->_createdAt = $dbRow['created_at'];
    }

    public function getId()
    {
        return $this->_id;
    }

    public function getUserId()
    {
        return $this->user_id;
    }

    public function getType()
    {
        return $this->_type;
    }

    public function getClubId()
    {
        return $this->_clubId;
    }

    public function getEventId()
    {
        return $this->_eventId;
    }

    public function getMessage()
    {
        return $this->_message;
    }

    public function getLink()
    {
        return $this->_link;
    }

    public function isRead()
    {
        return $this->_isRead;
    }

    public function getCreatedAt()
    {
        return $this->_createdAt;
    }

    // icon shown next to the notification in the dropdown
    public function getIcon()
    {
        switch ($this->_type) {
            case 'club_created':
                return '✨';
            case 'event_created':
                return '📅';
            case 'event_updated':
                return '✏️';
            case 'event_cancelled':
                return '✖';
            case 'message':
                return '💬';
            default:
                return '🔔';
        }
    }

    // "just now", "5 min ago", "3 hours ago", "2 days ago", etc
    // created_at is stored in UTC
    public function getTimeAgo()
    {
        $created = new DateTime($this->_createdAt, new DateTimeZone('UTC'));
        $seconds = time() - $created->getTimestamp();

        if ($seconds < 60)     return 'just now';
        if ($seconds < 3600)   return floor($seconds / 60) . ' min ago';
        if ($seconds < 86400)  { $h = floor($seconds / 3600);  return $h . ($h == 1 ? ' hour ago' : ' hours ago'); }
        if ($seconds < 604800) { $d = floor($seconds / 86400); return $d . ($d == 1 ? ' day ago' : ' days ago'); }

        $created->setTimezone(new DateTimeZone('Europe/London'));
        return $created->format('j M');
    }

}