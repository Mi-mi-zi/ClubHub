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


}
