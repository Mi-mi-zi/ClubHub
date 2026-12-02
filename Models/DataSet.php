<?php

require_once('Models/Database.php');

/*
 * Class DataSet (abstract parent class)
 *
 * every model class this one (inheritance), so the database connection is written
 * once here instead of in every model
 * */
abstract class DataSet {

    protected $_dbHandle; //the PDO database connection, available to all child classes
    protected $_dbInstance; //this is the database object that owns the connection

    //runs automatically whenever a child class is created
    public function __construct() {
        $this->_dbInstance = Database::getInstance(); //a shared connection
        $this->_dbHandle = $this->_dbInstance->getdbConnection();
    }


}