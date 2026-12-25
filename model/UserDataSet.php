<?php
require_once('UserData.php');
require_once('Database.php');

class UserDataSet{
    protected $_dbHandle, $_dbInstance;

    public function __construct(){
        $this->_dbInstance = Database::getInstance();
        $this->_dbHandle = $this->_dbInstance->getDBConnection();

    }

    public function checkUserExistence($email)
    {
        $query = $this->_dbHandle->prepare("SELECT COUNT(*) FROM users WHERE username = :email");
        $query->bindValue(':email', $email);
        $query->execute();
        $count = $query->fetchColumn();

        return ($count > 0);
    }
    public function getUserByID($id)
    {
        $query = $this->_dbHandle->prepare("SELECT * FROM users WHERE id = :id");
        $query->bindValue(':id', $id);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            return $result;
        } else {
            throw new Exception("User with ID $id not found.");
        }
    }

    public function fetchMyChargePoint($ownerID){
        $query = $this->_dbHandle->prepare("SELECT * FROM ev_chargepoints WHERE owner = :id");
        $query->bindValue(':id', $ownerID);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        if($result) {
            return $result;
        } else {
            return null;
        }
    }

    public function getProfilePhotoPath($ownerID)
    {
        $query = $this->_dbHandle->prepare("SELECT profilephoto FROM users WHERE id = :id AND profilephoto IS NOT NULL AND profilephoto != ''");
        $query->bindValue(':id', $ownerID);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return isset($result['profilephoto']) ? $result['profilephoto'] : null;
    }



    public function setUser($postData, $fileData, $action)
    {
        try {
            $username = $this->sanitizeInput($postData['username']);
            $first_name = $this->sanitizeInput($postData['firstName']);
            $last_name = $this->sanitizeInput($postData['lastName']);
            $realname = $first_name . " " . $last_name;
            $phonenumber = $this->sanitizeInput($postData['phoneNumber']);
            // input validation
            if (!$this->validateEmail($username) || !$this->validateName($realname) || !$this->validatePhoneNumber($phonenumber)) {
                return "Invalid user input. Please check the form fields.";
            }

            // Check if a profile photo is uploaded by the user
            $profilePhotoPath = ''; // Initialize the variable
            $isDefaultProfilePhotoUsed = false;
            if (isset($fileData['profilephoto'])) {
                $profilePhotoPath = $this->handleFileUpload($username, $fileData['profilephoto']);
            }
            if (empty($profilePhotoPath)) {
                // If no profile photo is uploaded, check if the user already has a profile photo
                $ownerID = $postData['userID'];
                $existingProfilePhoto = $this->getProfilePhotoPath($ownerID);
                if ($existingProfilePhoto) {
                    // User already has a profile photo, use the existing one
                    $profilePhotoPath = $existingProfilePhoto;
                } else {
                    // User does not have a profile photo, use the default (robohash) URL based on the real name
                    $profilePhotoPath = 'https://robohash.org/' . urlencode($realname);
                    $isDefaultProfilePhotoUsed = true;
                }
            }

            if ($action === 'edit') {
                if (isset($postData['userID'])) {
                    $userId = $postData['userID'];
                } else {
                    return "User ID is missing.";
                }

                $updateFields = array();
                $sqlParams = array(':userId' => $userId);

                if (isset($postData['username'])) {
                    $updateFields[] = 'username = :username';
                    $sqlParams[':username'] = $username;
                }

                if (isset($postData['firstName']) && isset($postData['lastName'])) {
                    $updateFields[] = 'realname = :realname';
                    $sqlParams[':realname'] = $realname;
                }

                if (isset($postData['phoneNumber'])) {
                    $updateFields[] = 'phonenumber = :phonenumber';
                    $sqlParams[':phonenumber'] = $phonenumber;
                }

                if (isset($fileData['profilephoto']) || $isDefaultProfilePhotoUsed) {
                    $updateFields[] = 'profilephoto = :profilephoto';
                    $sqlParams[':profilephoto'] = $profilePhotoPath;
                }

                if (count($updateFields) > 0) {
                    $sqlQuery = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :userId";
                    $statement = $this->_dbHandle->prepare($sqlQuery);

                    if ($statement->execute($sqlParams)) {
                        return true;
                    } else {
                        return "Details of User:$userId could not be updated.";
                    }
                } else {
                    return "No fields to update.";
                }
            } elseif ($action === 'register') {
                // password hashing
                $password = $postData['password'];
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                if ($this->checkUserExistence($username)) {
                    return "User with the given email already exists.";
                } else {
                    $sqlQuery = "INSERT INTO users (username, realname, password, profilephoto, phonenumber) VALUES (?, ?, ?, ?, ?)";
                    $statement = $this->_dbHandle->prepare($sqlQuery);

                    $statement->bindParam(1, $username);
                    $statement->bindParam(2, $realname);
                    $statement->bindParam(3, $hashedPassword);
                    $statement->bindParam(4, $profilePhotoPath);
                    $statement->bindParam(5, $phonenumber);
                    if ($statement->execute()) {
                        return true;
                    } else {
                        return "Error creating new user.";
                    }
                }
            } else {
                return "Invalid action.";
            }
        } catch (PDOException $e) {
            return "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    private function sanitizeInput($data) {
        if (!is_string($data)) {
            throw new InvalidArgumentException("Input must be a valid string.");
        }
        $data = trim($data);
        $data = stripslashes($data);
        return htmlspecialchars($data);
    }



    private function validateName($name) {
        if (!preg_match("/^[a-zA-Z ]*$/", $name)) {
            echo "Only letters and white space allowed in name";
            return false;
        }
        return true;
    }

    private function validatePhoneNumber($phoneNumber) {
        if (!preg_match("/^[0-9]{10,11}$/", $phoneNumber)) {
            echo "Invalid phone number format";
            return false;
        }
        return true;
    }


    private function validateEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "Invalid email format";
            return false;
        }
        return true;
    }

    /**
     * @throws Exception
     */
    private function handleFileUpload($userID, $profilePicture)
    {
        // Check if there was an error during file upload
        if ($profilePicture["error"] === UPLOAD_ERR_NO_FILE) {
            return ''; // Return an empty string as the profile photo path when no file is uploaded
        } elseif ($profilePicture["error"] !== UPLOAD_ERR_OK) {
            throw new Exception("Error uploading profile picture. Error code: " . $profilePicture["error"]);
        }

        // Validate the file type
        $allowedMimeTypes = ['image/jpeg', 'image/png'];

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $fileMimeType = finfo_file($fileInfo, $profilePicture["tmp_name"]);
        finfo_close($fileInfo);

        if (!in_array($fileMimeType, $allowedMimeTypes)) {
            throw new Exception("Invalid file type. Only JPEG and PNG images are allowed.");
        }

        // Move the uploaded file to the designated folder
        $targetDir = "images/users/";
        $fileName = $userID . ".jpg";
        $filePath = $targetDir . $fileName;

        if (!move_uploaded_file($profilePicture["tmp_name"], $filePath)) {
            throw new Exception("Error moving the profile picture to the server.");
        }

        return $filePath;
    }

    //to change password
    public function changePassword($username, $newPassword) {
        try {
            // Hash the new password using password_hash()
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            // Update the password for the user with the given ID
            $stmt = $this->_dbHandle->prepare("UPDATE users SET password = :hashedPassword WHERE id = :userID;");
            $stmt->bindParam(':hashedPassword', $hashedPassword);
            $stmt->bindParam(':userID', $username);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                return true;
            } else {
                return "User ID not found.";
            }
        } catch (PDOException $e) {
            // Handle the exception
            echo "Error: " . $e->getMessage();
            return "An error occurred while changing the password.";
        }
    }

}
