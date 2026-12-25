<?php

class Database{
    protected static $_dbInstance = null;

    /**
     * @var PDO
     */
    protected $_dbHandle;

    /**
     * @return Database
     */
    public static function getInstance(){
        if(self::$_dbInstance === null){
            self::$_dbInstance = new self();
        }
        return self::$_dbInstance;
    }

    /**
     * Demo version: opens a SQLite database, building it from database/demo.sql if it doesn't exist yet.
     */
    private function __construct(){
        $file = sys_get_temp_dir() . '/borrowMyCharger-demo.sqlite';
        try{
            if(!file_exists($file)){
                $newFile = $file . '.' . uniqid('', true);
                $newDb = new PDO("sqlite:$newFile");
                $newDb->exec(file_get_contents(__DIR__ . '/../database/demo.sql'));
                $newDb = null;
                rename($newFile, $file);
            }
            $this->_dbHandle = new PDO("sqlite:$file");
            // MySQL has these built in, but not every SQLite version does. The distance search needs them.
            $this->_dbHandle->sqliteCreateFunction('RADIANS', 'deg2rad', 1);
            $this->_dbHandle->sqliteCreateFunction('SIN', 'sin', 1);
            $this->_dbHandle->sqliteCreateFunction('COS', 'cos', 1);
            $this->_dbHandle->sqliteCreateFunction('ACOS', fn($x) => acos(max(-1, min(1, $x))), 1);
        }
        catch (PDOException $e){ //catch any failure to connect to the database
            error_log($e->getMessage());
        }
    }

    /**
     * @return PDO
     */
    public function getDBConnection(){
        return $this->_dbHandle; //return the PDO handle to be used
    }

    public function __destroy(){
        $this->_dbHandle =null; //destroys the PDO handle when no longer needed
    }
}