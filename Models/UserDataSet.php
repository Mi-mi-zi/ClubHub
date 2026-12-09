<?php
require_once('Models/Database.php');
require_once('Models/UserData.php');

class UserDataSet {
    protected $_dbHandle, $_dbInstance;

    public function __construct() {
        $this->_dbInstance = Database::getInstance();
        $this->_dbHandle = $this->_dbInstance->getdbConnection();
    }

    //one user by id, null if they don't exist
    public function fetchUser($userId)
    {
        $statement = $this->_dbHandle->prepare("SELECT * FROM users WHERE id = ?");
        $statement-> execute([$userId]);
        $row = $statement -> fetch();

        return $row ? new UserData($row) : null;
    }

    //Every user, sorted by name
    public function fetchAllUsers() {
        $statement = $this->_dbHandle->prepare("SELECT * FROM users ORDER BY name");
        $statement-> execute();

        $dataSet = [];
        while($row = $statement -> fetch()) {
            $dataSet[] = new UserData($row);
        }
        return $dataSet;
    }

    /*
 * Saves the information entered during the account setup.
 * Updates the user's name, department, location and interests.
 * Once saved, setup_done changes to 1 so the pop up
 * does not appear again when the user returns to ClubHub.
 */
    public function completeSetup($userId, $name, $department, $location, $interests)
    {
        // Updates the account details for the current user
        $sql = "UPDATE users SET name = :name,
                            department = :department,
                            location = :location,
                            interests = :interests,
                            setup_done = 1
                            WHERE id = :userId AND setup_done = 0";

        // Prepares the SQL statement before passing in the user's details
        $statement = $this->_dbHandle->prepare($sql);

        // Passes the information entered during the account setup
        $statement->bindValue(':name', $name);
        $statement->bindValue(':department', $department);
        $statement->bindValue(':location', $location);

        // Converts the selected interests into comma separated text
        // so they can be stored in the existing interests column
        $statement->bindValue(':interests', implode(',', $interests));

        // Makes sure only the current user's account is updated
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);

        // Saves the information and checks that the user was updated
        return $statement->execute() && $statement->rowCount() === 1;
    }

    /*
     * save the edit profile form. department and email are not changed here
     */
    public function updateProfile($userId, $name, $location, $interests, $vibeTags, $picturePath = null)
    {
        $sql = "UPDATE users SET name = :name, location = :location, interests = :interests, vibe_tags = :vibeTags";
        if ($picturePath != null) {
            $sql .= ", profile_picture = :picture";
        }
        $sql .= " WHERE id = :userId";

        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(':name', $name);
        $statement->bindValue(':location', $location);
        $statement->bindValue(':interests', implode(',', $interests));
        $statement->bindValue(':vibeTags', implode(',', $vibeTags));
        if ($picturePath != null) {
            $statement->bindValue(':picture', $picturePath);
        }
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

        /*
         * save the disappearing messages setting ('off', '24h', or '7d')
         * */
        public function updateDisappearing($userId, $setting)
        {
            $statement = $this->_dbHandle->prepare("UPDATE users SET disappearing = :setting WHERE id = :userId");
            $statement->bindValue(':setting', $setting);
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->execute();
        }


    /*
   * Numbers needed for the profile achievements, all in one query:
   * clubs joined, evens signed up to, chat messages, clubs led,
   * and clubs they're in with members from 3+ departments
   * */
        public function fetchAchievementStats($userId){
            $statement = $this->_dbHandle->prepare(
                "SELECT 
                (SELECT COUNT(*) FROM memberships WHERE user_id = :userId) AS clubs_joined,
                (SELECT COUNT(*) FROM attendance WHERE user_id = :userId) AS events_attended,
                (SELECT COUNT(*) FROM messages WHERE user_id = :userId) AS messages_posted,
                (SELECT COUNT(*) FROM clubs WHERE leader_id = :userId) AS clubs_led,
                (SELECT COUNT(*) FROM memberships m WHERE m.user_id = :userId
                    AND (SELECT COUNT(DISTINCT u.department) FROM memberships m2
                        JOIN users u ON u.id = m2.user_id
                        WHERE m2.club_id = m.club_id) >= 3) AS mixed_clubs");
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->execute();
            //one row back e.g ['clubs_joined' => 4, 'events_attended' => 1, ...]
            return $statement->fetch(PDO::FETCH_ASSOC);
        }

    /*
    * Numbers for the profile achievements, in one query.
    * clubs_joined / clubs_led: clubs the user is in / leads
    * events_attended: events they RSVP'd to that have already happened
    * messages_posted: chat messages they have sent
    * mixed_clubs: clubs they are in that have members from 3+ departments
    */
    public function fetchProfileStats($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT
                (SELECT COUNT(*) FROM memberships WHERE user_id = :userId) AS clubs_joined,
                (SELECT COUNT(*) FROM clubs WHERE leader_id = :userId) AS clubs_led,
                (SELECT COUNT(*) FROM attendance a JOIN events e ON e.id = a.event_id
                    WHERE a.user_id = :userId AND e.starts_at < :now) AS events_attended,
                (SELECT COUNT(*) FROM messages WHERE user_id = :userId) AS messages_posted,
                (SELECT COUNT(*) FROM (
                    SELECT m.club_id FROM memberships m
                    JOIN users u ON u.id = m.user_id
                    WHERE m.club_id IN (SELECT club_id FROM memberships WHERE user_id = :userId)
                    GROUP BY m.club_id
                    HAVING COUNT(DISTINCT u.department) >= 3)) AS mixed_clubs");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }


}
