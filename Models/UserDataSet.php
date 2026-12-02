<?php
require_once('Models/Database.php');
require_once('Models/UserData.php');

class UserDataSet {
    protected $_bdHandle, $_dbInstance;

    public function __construct() {
        $this->_dbInstance = Database::getInstance();
        $this->_bdHandle = $this->_dbInstance->getdbConnection();
    }

    //one user by id, null if they don't exist
    public function fetchUser($userId)
    {
        $statement = $this->_bdHandle->prepare("SELECT * FROM users WHERE id = ?");
        $statement-> execute([$userId]);
        $row = $statement -> fetch();

        return $row ? new UserData($row) : null;
    }

    //Every user, sorted by name
    public function fetchAllUsers() {
        $statement = $this->_bdHandle->prepare("SELECT * FROM users ORDER BY name");
        $statement-> execute();

        $dataSet = [];
        while($row = $statement -> fetch()) {
            $dataSet[] = new UserData($row);
        }
        return $dataSet;
    }
}
