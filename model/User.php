<?php
session_start();
require_once("Database.php");

class User {
    protected $_username, $_realname, $logged_in, $_userID, $_userPhoto, $_dbHandle, $_dbInstance, $_secretKey, $_token;
    public function __construct() {
        $this->_username = isset($_SESSION["username"]) ? $_SESSION["username"] : "no user";
        $this->_realname = isset($_SESSION["realname"]) ? $_SESSION["realname"] : "no name";
        $this->_userID = isset($_SESSION["userID"]) ? $_SESSION["userID"] : "no user";
        $this->_userPhoto = isset($_SESSION["profilephoto"]) ? $_SESSION["profilephoto"] : "no user";
        $this->logged_in = isset($_SESSION["logged_in"]);
        $this->_dbInstance = Database::getInstance();
        $this->_dbHandle = $this->_dbInstance->getDBConnection();

        // Generate and store token if not set
        if (!isset($_SESSION["token"])) {
            $this->generateAndStoreToken();
        }
        $this->_token = $_SESSION["token"];

        // Generate and store secret key if not set
        if (!isset($_SESSION["secretKey"])) {
            $_SESSION["secretKey"] = bin2hex(openssl_random_pseudo_bytes(16));
        }
        $this->_secretKey = $_SESSION["secretKey"];
    }


    public function authenticate($username, $password) {
        try {
            // Using filters
            if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
                return "Invalid email address";
            }
            // Using prepared statement to prevent sql injection
            $stmt = $this->_dbHandle->prepare("SELECT id, username, realname, password, profilephoto FROM users WHERE username = :email;");
            $stmt->bindParam(':email', $username);
            $stmt->execute();
            $user = $stmt->fetch();

            // check if email and password match a record in the database
            if ($user && password_verify($password, $user['password'])) {
                // Regenerate the session ID before setting any user-specific data
                session_regenerate_id();
                $this->generateAndStoreToken();

                // if a match is found, set the user as logged and assign values to the session
                $_SESSION['logged_in'] = true;
                $_SESSION['username'] = $user['username'];
                $_SESSION['realname'] = $user['realname'];
                $_SESSION['userID'] = $user['id'];
                $_SESSION['profilephoto'] = $user['profilephoto'];
                return true;
            } else {
                return false; // Return false if the user is not found or the password doesn't match
            }
        } catch (PDOException $e) {
            // Handle the exception
            echo "Error: " . $e->getMessage();
        }
    }


    public function logout() {
        // unset session variables and destroy the session
        unset($_SESSION['logged_in']);
        unset($_SESSION['username']);
        unset($_SESSION['userID']);
        unset($_SESSION['profilephoto']);
        session_unset();
        session_destroy();
        return "You have been logged out successfully!";
    }

    public function isLoggedIn() {
        // check if the user is logged in by checking the session variable
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
            return true;
        }
        return false;
    }

    public function isChargePointOwner($userID) {
        $this->_userID = $userID;
        //Using prepared statement to prevent sql injection
        $stmt = $this->_dbHandle->prepare("SELECT * FROM ev_chargepoints WHERE owner = :id ;");
        $stmt->bindParam(':id', $userID);
        $stmt->execute();
        $row = $stmt->fetch();
        //print_r($userID);
        if($row){
            //echo "you are a charge point owner.";
            return true;
        }else{
            //echo "you are not a charge point owner.";
            return false;
        }

    }
    // Getter methods for user properties
    public function getUsername() {
        return $this->_username;
    }

    public function getRealname() {
        return $this->_realname;
    }

    public function getUserID() {
        return $this->_userID;
    }

    public function getSecretKey() {
        return $this->_secretKey;
    }



    // GenerateAndStoreToken method:
    private function generateAndStoreToken() {
        $userId = $this->getUserID();
        $secretKey = $this->getSecretKey();
        $timestamp = time();
        $token = hash('sha256', $userId . ':' . $timestamp . ':' . $secretKey);

        $_SESSION["token"] = $token;
        $_SESSION["token_expiry"] = $timestamp + 3600; // Token lifetime (3600 seconds = 1 hour)
    }

    // Check token validity:
    public function isTokenValid() {
        $current_time = time();

        // Check if token is set and if it has not expired
        if (isset($_SESSION["token"]) && isset($_SESSION["token_expiry"]) && $current_time < $_SESSION["token_expiry"]) {
            return true;
        }
        return false;
    }

    public function getToken() {
        if (!$this->isTokenValid()) {
            $this->generateAndStoreToken();
        }
        return $_SESSION["token"];
    }

}
