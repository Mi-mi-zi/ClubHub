<?php
require_once('Models/DataSet.php');
require_once('Models/ClubData.php');

/*
 * ClubDataSet - queries for the clubs tables
 * Inherits $this->_dbHandle (the database connection) from DataSet
 * */

class ClubDataSet extends DataSet
{

    /*
 * Create a club. The creator becomes its leader and first member.
 * $tags is the text stored in the tags column
 * Return the new club's id, or false if the name is already taken
 */
    public function createClub($name, $description, $tags, $leaderId){

        //names must be unique (ignoring upper/lower case)
        $check = $this->_dbHandle->prepare(
            "SELECT COUNT(*) FROM clubs WHERE LOWER(name) = LOWER(:name)");
        $check->bindValue(':name', $name);
        $check->execute();
        if ($check->fetchColumn() > 0){
            return false;
        }

        $now = gmdate('Y-m-d H:i:s');

        $this->_dbHandle->beginTransaction();
        try {
            // MY FIX: the club row itself was never inserted in the original
            $statement = $this->_dbHandle->prepare(
                "INSERT INTO clubs (name, description, tags, leader_id, created_at)
                 VALUES (:name, :description, :tags, :leaderId, :createdAt)");
            $statement->bindValue(':name', $name);
            $statement->bindValue(':description', $description);
            $statement->bindValue(':tags', $tags);
            $statement->bindValue(':leaderId', $leaderId, PDO::PARAM_INT);
            $statement->bindValue(':createdAt', $now);
            $statement->execute();

            // MY FIX: $clubId was never defined, SQLite gives us the new id here
            $clubId = (int)$this->_dbHandle->lastInsertId();

            // friend's part: the leader also becomes the first member
            $statement = $this->_dbHandle->prepare(
                "INSERT INTO memberships (user_id, club_id, joined_at) VALUES (:userId, :clubId, :joinedAt)");
            $statement->bindValue(':userId', $leaderId, PDO::PARAM_INT);
            $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
            $statement->bindValue(':joinedAt', $now);
            $statement->execute();

            $this->_dbHandle->commit();
        } catch (PDOException $e){
            $this->_dbHandle->rollBack();
            if ($e->getCode() == 23000){
                return false; //UNIQUE rule on clubs name
            }
            throw $e;
        }
        return $clubId;
    }

    /*
     * The SELECT part shared by fetchClubs() and fetchClub()
     * so both return the same columns for ClubData
     * */
    public function clubSelect()
    {

        $sql = "SELECT c.id, c.name, c.description, c.tags, c.leader_id,
                c.created_at, leader.name AS leader_name,
                COUNT(DISTINCT m.user_id) AS member_count,
                COUNT(DISTINCT u.department) AS department_count,
                (SELECT MIN(e.starts_at) FROM events e 
                WHERE e.club_id = c.id AND e.starts_at >= :now)
                AS next_event, 
                (SELECT COUNT(*) FROM memberships me
                    WHERE me.club_id = c.id AND me.user_id = :userId) AS is_member
                    FROM clubs c
                    JOIN users leader ON leader.id = c.leader_id
                    LEFT JOIN memberships m ON m.club_id = c.id
                    LEFT JOIN users u ON u.id = m.user_id";
        return $sql;
    }

    /*
     * US2 + US3: all clubs for the Discover page
     * $search - text from the search box ('' = no search)
     * $tag - tag button that was clicked ('ALL' = no filter)
     * $sort - 'active' (most members), 'name' or 'newest'
     * $userId - current user, so we know which clubs they've joined
     * */

    public function fetchClubs($search, $tag, $sort, $userId)
    {
        $sql = $this->clubSelect() . "
            WHERE (c.name LIKE :search OR c.description LIKE :search OR c.tags LIKE :search)";

        //Tags are a comma list. Remove spaces after commas, the wrap in commas,
        //so only whole tags match (stops "Outdoors" matching a search for "Doors")
        if ($tag !== 'All') {
            $sql .= " AND (',' || REPLACE(c.tags, ', ', ',') || ',')
                 LIKE :tag";
        }

        $sql .= " GROUP BY c.id";

        //only allow known sort options (never put user input straight into ORDER BY)
        if ($sort === 'name') {
            $sql .= " ORDER BY c.name";
        } elseif ($sort === 'newest') {
            $sql .= " ORDER BY c.created_at DESC";
        } else {
            $sql .= " ORDER BY member_count DESC, c.name"; //most active
        }

        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT); //times are stored in UTC
        $statement->bindValue(':search', '%' . $search . '%');
        if ($tag !== 'All') {
            $statement->bindValue(':tag', '%,' . $tag . ',%');
        }
        $statement->execute();

        $dataSet = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $dataSet[] = new ClubData($row);
        }
        return $dataSet;

    }

    /*
     * US4: one club, as a ClubData object (null if the id doesn't exist)
     * */
    public function fetchClub($clubId, $userId)
    {
        $sql = $this->clubSelect() . " WHERE c.id = :clubId GROUP BY c.id";

        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        return new ClubData($row);
    }


    /**
     * for the member page
     * teh clubs the user has joined but does not lead
     * @param $userId
     * @return ClubData[]
     */
    public function fetchMemberClubs($userId)
    {
        $sql = $this->clubSelect() . " WHERE c.id IN (SELECT club_Id FROM memberships WHERE user_id = :userId)
        AND c.leader_id != :userId GROUP BY c.id ORDER BY c.name";

        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();

        $dataSet = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $dataSet[] = new ClubData($row);
        }
        return $dataSet;
    }

    /*
     * Every tag used by any club, for the filter buttons
     * e.g. ['Beginners welcome', 'Games' ...]
     * */
    public function fetchAllTags()
    {
        $statement = $this->_dbHandle->prepare("SELECT tags FROM clubs");
        $statement->execute();

        $tags = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            foreach (explode(',', $row['tags']) as $tag) {
                $tag = trim($tag);
                if ($tag !== '' && !in_array($tag, $tags)) {
                    $tags[] = $tag;
                }
            }
        }
        sort($tags);
        return $tags;
    }

    /*
     * the current user's name, department and interest (for the header and suggestions).
     * returns null if the user doesn't exist
     * */
    public function fetchUser($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT id, name, department, interests FROM users WHERE id = :userId");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if ($user === false) {
            return null;
        }

        //'Books,Sport and fitness' -> ['Books', 'Sport and fitness']
        $interests = [];
        if ($user['interests'] !== '') {
            $interests = array_map('trim', explode(',',
                $user['interests']));
        }
        $user['interests'] = $interests;

        //'Sarah k' -> 'SK'
        $user['initials'] = '';
        foreach (explode(' ', $user['name']) as $part) {
            $user['initials'] .= strtoupper(substr($part, 0, 1));
        }
        return $user;
    }

    /*
     * clubs that match the user's interests and that they haven't joined yet
     * an interest matches if it appears in the club's name. descriptin or tags
     * */
    public function fetchSuggestedClubs($userId, $interests, $limit = 3)
    {
        $suggested = [];
        $statement = $this->_dbHandle->prepare(
            "SELECT c.id, c.name,
                    (SELECT COUNT(*) FROM memberships m WHERE m.club_id
                    = c.id) AS member_count
                    FROM clubs c
                    WHERE (c.name LIKE :interest OR c.description LIKE :interest OR c.tags LIKE :interest)
                    AND c.id NOT IN (SELECT club_id FROM memberships WHERE user_id = :userId)");

        foreach ($interests as $interest) {
            $statement->bindValue(':interest', '%' . $interest . '%');
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->execute();

            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $suggested[$row['id']] = $row; //keyed by id so a club isn't listed twice
            }
        }
        return array_slice(array_values($suggested), 0, $limit);
    }

    /*
     * US4: a club's future events, soonest first, with how many people are going
     * */
    public function fetchUpcomingEvents($clubId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT e.*, (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS going
                FROM events e
                WHERE e.club_id = :clubId AND e.starts_at >= :now
                ORDER BY e.starts_at");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
     * US4: a club's latest chat messages, newest first
     * */
    public function fetchMessages($clubId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT m.body, m.created_at, m.user_id, u.name, u.department FROM messages m JOIN users u 
                ON u.id = m.user_id WHERE m.club_id = :clubId AND (m.expires_at IS NULL OR m.expires_at > :now) ORDER BY m.created_at DESC LIMIT 50");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);

    }

    /*
     * US7: add the user to a club. Does nothing if they're already a member
     */
    public function joinClub($clubId, $userId)
    {
        $statement = $this->_dbHandle->prepare(
            "INSERT OR IGNORE INTO memberships (user_id, club_id, joined_at) VALUES (:userId, :clubId, :joinedAt)");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':joinedAt', gmdate('Y-m-d H:i:s'));
        $statement->execute();

    }

    /*
     * USB: remove the user from a club, and their RSVPs to its future events
     * (past attendance is kept), The controller must stop the leader calling this
     */
    public function leaveClub($clubId, $userId)
    {
        $this->_dbHandle->beginTransaction();

        $statement = $this->_dbHandle->prepare(
            "DELETE FROM attendance WHERE user_id = :userId AND event_id IN 
                (SELECT id FROM events WHERE club_id = :clubId AND starts_at >= :now)");
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();

        $statement = $this->_dbHandle->prepare(
            "DELETE FROM memberships WHERE user_id = :userId AND club_id = :clubId");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();

        $this->_dbHandle->commit();
    }

    public function fetchLedClubs($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT id, name FROM clubs WHERE leader_id = :userId ORDER BY name");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);

    }

    public function fetchLedClubId($userId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT id FROM clubs WHERE leader_id = :userId ORDER BY id LIMIT 1");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return 0;
        }
        return (int) $row['id'];
    }



    // everyone in a club, leader first, then A-Z. Rows: id, name, department, joined_at
    public function fetchMembers($clubId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT u.id, u.name, u.department, m.joined_at
                FROM memberships m
                JOIN users u ON u.id = m.user_id
                JOIN clubs c ON c.id = m.club_id
                WHERE m.club_id = :clubId
                ORDER BY (u.id = c.leader_id) DESC, u.name");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    public function updateClub($clubId, $name, $description, $tags)
    {
        try {
            $statement = $this->_dbHandle->prepare(
                "UPDATE clubs SET name = :name, description = :description, tags = :tags WHERE id = :clubId");
            $statement->bindValue(':name', $name);
            $statement->bindValue(':description', $description);
            $statement->bindValue(':tags', implode(',', $tags));    // same format as the seed data: 'Tag one,Tag two'
            $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
            $statement->execute();
        } catch (PDOException $e) {
            return false;                                       // the name column is UNIQUE, so a duplicate name ends up here
        }
        return true;
    }

    /*US11: save a new chat message. Returns false if it is empty or too long*/
    public function postMessage($clubId, $userId, $body)
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 1000){
            return false;
        }

        $expiresAt = null; //null = never disappears
        $setting = $this->fetchDisappearing($userId);
        if ($setting === '24h'){
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 24 * 60 * 60);
        } elseif ($setting === '7d'){
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 7 * 24 * 60 * 60);
        }


        $statement = $this->_dbHandle->prepare(
            "INSERT INTO messages (club_id, user_id, body, created_at, expires_at)
                    VALUES (:clubId, :userId, :body, :createdAt, :expiresAt)");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':body', $body);
        $statement->bindValue(':createdAt', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':expiresAt', $expiresAt);
        $statement->execute();
        return true;

    }

    /*
     *a user's disappearing messages setting: 'Off '24h', '7d'
     * */
    public function fetchDisappearing($userId){
        $statement = $this->_dbHandle->prepare("
        SELECT disappearing FROM users WHERE id = :userId");
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->execute();
        $setting = $statement->fetchColumn();
        if ($setting === '24h' || $setting === '7d'){
            return $setting;
        }
        return 'off';
    }

    /*
     * US11: everything Views/chat.phtml needs, in one array
     * */
    public function fetchChat($club, $userId, $returnTo)
    {
        $error = '';
        if (isset($_SESSION['chat_error'])){
            $error = $_SESSION['chat_error'];
            unset($_SESSION['chat_error']);
        }
        return [
            'clubId' => $club->getId(),
            'messages' => array_reverse($this->fetchMessages($club->getId())),
            'leaderId' => $club->getLeaderId(),
            'canPost' => $club->isMember() || $club->getLeaderId() == $userId,
            'userId' => $userId,
            'returnTo' => $returnTo,
            'error' => $error,
            'disappearing' => $this->fetchDisappearing($userId),
        ];
    }


    /*
     * Hand the club over to another member (they must already be in the club)
     * The old leader stays in the club as a normal member
     * Returns false if the new leader isn't a member
     * */
    public function transferLeadership($clubId, $newLeaderId)
    {
        $statement = $this->_dbHandle->prepare(
            "UPDATE clubs SET leader_id = :newLeaderId
                    WHERE id = :clubId
                    AND EXISTS (SELECT 1 FROM memberships WHERE club_id = :clubId
                    AND user_id = :newLeaderId)");
        $statement->bindValue(':newLeaderId', $newLeaderId, PDO::PARAM_INT);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->rowCount() > 0;

    }

    // every photo of a club, oldest first.
    // each row: id, file_path (e.g. 'images/gallery/climbing_1.jpg'), caption, uploaded_at
    public function fetchClubPhotos($clubId)
    {
        $statement = $this->_dbHandle->prepare(
            "SELECT id, file_path, caption, uploaded_at
                FROM club_photos
                WHERE club_id = :clubId
                ORDER BY uploaded_at DESC, id DESC");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // save one uploaded photo for a club
    public function addClubPhoto($clubId, $filePath, $userId)
    {
        try {
            $statement = $this->_dbHandle->prepare(
                "INSERT INTO club_photos (club_id, file_path, caption, uploaded_by, uploaded_at)
                    VALUES (:clubId, :filePath, '', :userId, :uploadedAt)");
            $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
            $statement->bindValue(':filePath', $filePath);
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
            $statement->bindValue(':uploadedAt', gmdate('Y-m-d H:i:s'));
            $statement->execute();
        } catch (PDOException $e) {
            return false;
        }
        return true;
    }

}