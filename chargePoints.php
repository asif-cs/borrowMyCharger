<?php
require_once "model/User.php";
require_once "model/UserData.php";
require_once "model/UserDataSet.php";
require_once "model/ChargePointDataSet.php";

// Create a new User object and start the session
$user = new User();

try {
    // Check if the user is logged in
    $user = new User();
    if (!$user->isLoggedIn()) {
        header('Location: index.php?page=home');
        exit();
    }

    // Initialize models
    $userDataSet = new UserDataSet();
    $chargePointDataSet = new ChargePointDataSet();

    // Get current user's data
    $userID = $user->getUserID();
    $currentUser = $userDataSet->getUserByID($userID);

    if (!$currentUser) {
        throw new Exception("User data not found for userID: $userID");
    }

    // Create UserData object for the current user
    $userData = new UserData($currentUser);

} catch (PDOException $e) {
    // Handle database errors
    error_log("Database Error: " . $e->getMessage());
    $errorMessage = "An error occurred while fetching user data. Please try again later.";
} catch (UserNotFoundException $e) {
    // Handle specific user not found exception
    error_log("User Not Found Error: " . $e->getMessage());
    $errorMessage = "User data not found. Please contact the system administrator.";
} catch (Exception $e) {
    // Handle unexpected errors
    error_log("Unexpected Error: " . $e->getMessage());
    $errorMessage = "An unexpected error occurred. Please contact the system administrator.";
}

// Pass the error message to the view
if (isset($errorMessage)) {
    $this->view->result = $errorMessage;
}