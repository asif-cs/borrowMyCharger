<?php

class UserData{
    // class for individual user
    protected $_id, $_username, $_realname, $_password, $_profilephoto, $_phonenumber;
    public function __construct ($dbRow) {
        $this->_id = $dbRow['id'];
        $this->_username = $dbRow['username'];
        $this->_realname = $dbRow['realname'];
        $this->_password = $dbRow['password'];
        $this->_profilephoto = $dbRow['profilephoto'];
        $this->_phonenumber = $dbRow['phonenumber'];
    }
    public function getuserID(){
        return $this->_id;
    }
    public function getuserName(){
        return $this->_username;
    }
    public function getuserRealName(){
        return $this->_realname;
    }
    public function getuserProfilePhoto(){
        return $this->_profilephoto;
    }
    public function getuserPassword(){
        return $this->_password;
    }
    public function getuserPhonenumber(){
        return $this->_phonenumber;
    }
}