<?php
require_once('Models/DataSet.php');
require_once('Models/NotificationData.php');

/*
 * NotificationDataSet - reads and creates notifications for the bell dropdown
 * Inherits the database connection from DataSet
 * */
class NotificationDataSet extends DataSet
{
    /* ---------------- reading (for the header) ---------------- */

    // newest notifications for a user
    public function fetchNotifications(int $userId, int $limit = 10)
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?';
        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->execute();

        $notifications = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $notifications[] = new NotificationData($row);
        }
        return $notifications;
    }

    // number for the red badge on the bell
    public function countUnread(int $userId)
    {
        $statement = $this->_dbHandle->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $statement->execute([$userId]);
        return (int) $statement->fetchColumn();
    }

    // one notification, only if it belongs to this user (stops people opening other users' ones)
    public function fetchNotification(int $id, int $userId)
    {
        $statement = $this->_dbHandle->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ? new NotificationData($row) : null;
    }

    // clicking a notification marks it as read
    public function markRead(int $id, int $userId)
    {
        $statement = $this->_dbHandle->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
    }

    // marks all notifications as read
    public function markAllRead(int $userId)
    {
        $statement = $this->_dbHandle->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $statement->execute([$userId]);
    }

    /* ---------------- creating ---------------- */

    /**
     * New club: notify every user whose interests match the club's tags, name or description.
     * Interests are free text
     */
    public function notifyInterestedUsers(int $clubId, string $clubName, string $tags, string $description, int $leaderId)
    {
        $searchText = strtolower($clubName . ' ' . $tags . ' ' . $description);

        // notifies every user except the leader who made the club
        $statement = $this->_dbHandle->prepare('SELECT id, interests FROM users WHERE id != ?');
        $statement->execute([$leaderId]);

        $insert = $this->_dbHandle->prepare(
            "INSERT INTO notifications (user_id, type, club_id, message, link, created_at)
             VALUES (?, 'club_created', ?, ?, ?, ?)"
        );
        $message = 'New club: ' . $clubName . ' matches your interests';
        $link = 'view_club.php?id=' . $clubId;
        $now = gmdate('Y-m-d H:i:s');

        while ($user = $statement->fetch(PDO::FETCH_ASSOC)) {
            $interests = array_filter(array_map('trim', explode(',', strtolower($user['interests']))));

            // if interests appear in the clubs text, notify the user
            foreach ($interests as $interest) {
                if (strpos($searchText, $interest) !== false) {
                    $insert->execute([$user['id'], $clubId, $message, $link, $now]);
                    break; // one notification per user, even if several interests match
                }
            }
        }
    }

    /**
     * Notify every member of a club, except the person who did the action
     */
    public function notifyClubMembers(int $clubId, string $type, string $message, int $exceptUserId, ?int $eventId = null)
    {
        $link = 'view_club.php?id=' . $clubId;
        $now = gmdate('Y-m-d H:i:s');

        // for chat, replace the old unread "new message" notification instead of adding one per message
        if ($type === 'message') {
            $delete = $this->_dbHandle->prepare(
                "DELETE FROM notifications WHERE type = 'message' AND club_id = ? AND is_read = 0 AND user_id != ?"
            );
            $delete->execute([$clubId, $exceptUserId]);
        }

        // one INSERT that adds a notification for every member of the club at once
        $sql = 'INSERT INTO notifications (user_id, type, club_id, event_id, message, link, created_at)
                SELECT user_id, ?, ?, ?, ?, ?, ?
                FROM memberships
                WHERE club_id = ? AND user_id != ?';
        $statement = $this->_dbHandle->prepare($sql);
        $statement->execute([$type, $clubId, $eventId, $message, $link, $now, $clubId, $exceptUserId]);
    }
}
