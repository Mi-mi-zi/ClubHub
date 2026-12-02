<?php

/*
 * Class Database
 *
 * makes one shared connection to the SQLite file (friendbook.sqlite) for the whole site
 * the constructor is private so nobody can create a second connection
 * everyone calls Database::getInstance() instead so reusing one connection
 *
 * */

class Database {
    /**
     * @var Database the only and only database object (null until first needed))
     */
    protected static $_dbInstance = null;

    /**
     * @var PDO the actual databse connection
     */
    protected $_dbHandle;

    /**
     * returns the one shared database object, creating it the first time
     * @return Database
     */
    public static function getInstance() {

        if(self::$_dbInstance === null) { //checks if the PDO exists
            // creates new instance if not, sending in connection info
            self::$_dbInstance = new self();
        }
        return self::$_dbInstance;
    }

    private function __construct() {
        try {
            $this->_dbHandle = new PDO("sqlite:" . __DIR__ . "/../clubhub.sqlite"); //DIR makes the path work wherever the project is unzipped
            $this->_dbHandle->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->_dbHandle->exec('PRAGMA foreign_keys = ON');//makes sure sqlite doesnt ignore reference rules
        } // makes PDO throw an exception on an SQL error instead of failing silently
        catch (PDOException $e) { // catch any failure to connect to the database
            exit('Could not connect to the database.');
        }
    }

    /**
     * @return PDO
     */
    public function getdbConnection() {
        return $this->_dbHandle; // returns the PDO handle to be used elsewhere
    }

    public function __destruct() {
        $this->_dbHandle = null; // destroys the PDO handle when no longer needed
    }
}
