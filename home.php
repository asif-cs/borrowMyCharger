<?php

// Require necessary files
require_once("model/User.php");
require_once("model/UserData.php");
require_once("model/UserDataSet.php");
require_once("model/ChargePointData.php");
require_once("model/ChargePointDataSet.php");

$user = new User(); // Create a new User object and start the session

try {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    switch ($action) {
        case 'register':
            handleRegistration($user, $this->view, $_POST, $_FILES, $_SESSION['captcha']);
            break;
        case 'login':
            handleLogin($user, $this->view, $_POST, $_SESSION['captcha']);
            break;
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $this->view->result = "An error occurred while fetching user data. Please try again later.";
} catch (Exception $e) {
    error_log("Unexpected Error: " . $e->getMessage());
    $this->view->result = "An unexpected error occurred. Please contact the system administrator.";
}

function handleRegistration($user, $view, $postData, $fileData, $sessionCaptcha)
{
    // Validate captcha
    $captcha = $postData['captcha'];
    if ($captcha != $sessionCaptcha) {
        $view->result = "Invalid captcha code.";
        return;
    }

    // Check if passwords match
    if ($postData['password'] !== $postData['verify_password']) {
        $view->result = "Passwords do not match.";
        return;
    }

    // Create the UserDataSet object and register the user
    $userDataSet = new UserDataSet();
    $progress = $userDataSet->setUser($postData, $fileData, 'register');

    // Update the view result based on the registration result
    if ($progress === true) {
        // Registration successful, log in the user
        handleLogin($user, $view, $postData, $sessionCaptcha);
    } else {
        // Registration failed, display the error message to the user
        $view->result = $progress;
    }
}


function handleLogin($user, $view, $postData, $sessionCaptcha)
{
    try {
        $username = $postData['username'];
        $password = $postData['password'];
        $captcha = $postData['captcha'];

        // Validate captcha
        if ($captcha != $sessionCaptcha) {
            $view->result = "Invalid captcha code.";
        } else {
            // Authenticate using the User class
            $progress = $user->authenticate($username, $password);

            if ($progress) {
                // Successful authentication, redirect to profile
                header("Location: index.php?page=profile");
                $view->result = "you have been logged in";
                exit();
            } else {
                $view->result = "Invalid username or password.";
            }
        }
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        $this->view->result = "Something went wrong during login. Please try again later.";
    }
}
