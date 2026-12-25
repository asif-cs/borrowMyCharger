<?php
// Require necessary files
require_once("model/User.php");
require_once("model/UserData.php");
require_once("model/UserDataSet.php");
require_once("model/ChargePointData.php");
require_once("model/ChargePointDataSet.php");

$user = new User();
$result = ["status" => "error", "message" => "An unexpected error occurred."];  // Default value

$isAjaxRequest = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']));

// Check if user is logged in
if (!$user->isLoggedIn()) {
    header('Location: index.php?page=home'); // Redirect to the login page
    exit();
} else {
    try {
        $userDataSet = new UserDataSet();
        $userID = $user->getUserID();
        $currentUser = $userDataSet->getUserByID($userID);
        $userData = new UserData($currentUser);
        $chargePointDataSet = new ChargePointDataSet();

        // Check the action from form (login or register)
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        switch ($action) {
            case 'user':
                $result = handleUserUpdate($userDataSet);
                break;
            case 'owner':
                $result = handleUserUpdate($userDataSet);
                // Only proceed to handleChargePointUpdate if there's no error from handleUserUpdate
                if ($result["status"] !== "error") {
                    $result = handleChargePointUpdate($userID, $chargePointDataSet, $action);
                }
                break;
            case 'registerPoint':
                $result = handleChargePointUpdate($userID, $chargePointDataSet, $action);
                break;
        }

    } catch (PDOException $e) {
        // Handle database errors
        error_log("Database Error: " . $e->getMessage());
        $this->view->result = "An error occurred while fetching user data. Please try again later.";
    } catch (Exception $e) {
        error_log("Unexpected Error: " . $e->getMessage());
        $this->view->result = "An unexpected error occurred. Please contact the system administrator.";
    }
}
function handleUserUpdate($userDataSet)
{
    try {
        // Get user data to update
        $userDataToUpdate = [
            'firstName' => $_POST['firstName'],
            'lastName' => $_POST['lastName'],
            'phoneNumber' => $_POST['phoneNumber'],
            'username' => $_POST['username'],
            'userID' => $_SESSION['userID'], // Always the logged-in user, never an ID sent by the browser
        ];
        $fileData = $_FILES;
        // Update user data
        $progress = $userDataSet->setUser($userDataToUpdate, $fileData, 'edit');
        if ($progress === true) {
            // Check if any file was uploaded
            if (!isset($fileData['profilephoto']) || $fileData['profilephoto']['error'] == UPLOAD_ERR_NO_FILE) {
                return ["status" => "success", "message" => "Data updated successfully, but no file was uploaded!"];
            } else {
                return ["status" => "success", "message" => "Data updated successfully!"];
            }
        } else {
            return ["status" => "error", "message" => $progress];
        }

    } catch (Exception $e) {
        return ["status" => "error", "message" => "Error updating data: " .  $e->getMessage()];
    }
}

function handleChargePointUpdate($userId, $chargePointDataSet, $action)
{
    try {
        // Get charge point data to update
        $chargePointDataToUpdate = [
            'address1' => $_POST['address1'],
            'address2' => $_POST['address2'],
            'postcode' => $_POST['postcode'],
            'cost' => $_POST['cost'],
            'lat' => $_POST['lat'],
            'lng' => $_POST['lng'],
        ];
        // Update chargePoint data
        $progress = $chargePointDataSet->setChargePoint($userId, $chargePointDataToUpdate);
        if ($progress === true) {
            if ($action === 'registerPoint') {
                return ["status" => "success", "message" => "Charge point has been added successfully."];
            } else {
                return ["status" => "success", "message" => "Data updated successfully!"];
            }
        } else {
            return ["status" => "error", "message" => $progress];
        }
    } catch (Exception $e) {
        return ["status" => "error", "message" => "Error updating data: " .  $e->getMessage()];
    }
}

if ($isAjaxRequest) {
    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}