<?php
// Include necessary files
require_once("model/User.php");
require_once("model/Pagination.php");

// Create a new User instance
$user = new User();

// Check if the user is logged in
if (!$user->isLoggedIn() || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    sendResponse(['message' => 'Access denied: Please log in.'], 401);
    exit;
}

// Handle fetching token via POST
if (isset($_POST['get_token']) && $_POST['get_token'] === 'true') {
    $token = $user->getToken();
    sendResponse(['token' => $token]);
    exit;
}

// Handle token validity check
if (!$user->isTokenValid()) {
    sendResponse(['error' => 'Token expired. Fetch a new token and retry.'], 401);
    exit;
}

// Check if the "sent" token matches the stored session token
$sentToken = isset($_GET['token']) ? $_GET['token'] : '';
$storedToken = $_SESSION["token"];

if ($sentToken !== $storedToken) {
    sendResponse(['error' => 'Invalid token.'], 401);
    exit;
}

// Continue processing with valid token
$view = isset($_GET['view']) ? $_GET['view'] : '';

switch ($view) {
    case 'map':
        $limit = null;
        $offset = null;
        break;
    // For 'map' view, set limit and offset to null
    // Map view has no offset since all points are usually shown at once
    case 'list':
        $limit = isset($_GET['limit']) && $_GET['limit'] ? $_GET['limit'] : 10;
        $offset = isset($_GET['offset']) && $_GET['offset'] ? $_GET['offset'] : 0;
        break;
    // For 'list' view, set limit and offset based on GET parameters
    default:
        sendResponse(['error' => 'Wrong value for view being provided'], 400);
}

// Get query parameters for filtering and sorting
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$sortBy = isset($_GET['sortBy']) ? $_GET['sortBy'] : "id";
$order = in_array($_GET['order'], ["asc", "desc"]) ? $_GET['order'] : "asc";
$lat = isset($_GET['lat']) ? $_GET['lat'] : 0;
$lng = isset($_GET['lng']) ? $_GET['lng'] : 0;
$radius = isset($_GET['radius']) && is_numeric($_GET['radius']) ? $_GET['radius'] : null;
$cost = isset($_GET['cost']) && is_numeric($_GET['cost']) ? number_format($_GET['cost'], 2, '.', '') : null;

try {
    // Create a Pagination instance with provided parameters
    $pagination = new Pagination($radius, $search, $sortBy, $order, $lat, $lng, $limit, $offset, $cost);

    // Get pagination data based on the chosen view
    $data = $pagination->getPaginationData($view);

    // Send appropriate response based on the view
    if ($view === 'map') {
        sendResponse(['data' => $data['data']]);
    } else {
        sendResponse(['data' => $data['data'], 'hasMore' => $data['hasMore']]);
    }
} catch (Exception $e) {
    // Handle exceptions by sending an error response
    sendResponse(['error' => $e->getMessage()], 500);
}

// Function to send a JSON response with optional status code
function sendResponse($data, $statusCode = 200) {
    header('Content-Type: application/json', true, $statusCode);
    echo json_encode($data);
}