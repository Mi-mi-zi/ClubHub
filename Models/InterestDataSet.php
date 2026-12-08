<?php
require_once('Models/Database.php');

// Reads and creates the shared interests
class InterestDataSet
{
    protected $_dbHandle;

    public function __construct() {
        $this->_dbHandle = Database::getInstance()->getdbConnection();
    }

    // every interest name, oldest first (starter interests first, newest custom ones last)
    public function fetchAllNames() {
        $statement = $this->_dbHandle->prepare("SELECT name FROM interests ORDER BY id");
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    // Return the stored spelling of the interest. If nobody has made it yet, it is created now.
    // The name column is UNIQUE + NOCASE, so INSERT OR IGNORE means two people adding
    // 'Photography' at the same moment never made a duplicate.
    public function findOrCreate($name, $userId) {
        $insert = $this->_dbHandle->prepare("INSERT OR IGNORE INTO interests (name, created_by) VALUES (?, ?)");
        $insert->execute([$name, $userId]);

        $select = $this->_dbHandle->prepare("SELECT name FROM interests WHERE name = ?");
        $select->execute([$name]);
        return $select->fetchColumn();
    }

}

