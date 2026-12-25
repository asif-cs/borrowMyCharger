<?php

// Require necessary files
require("model/User.php");

class Controller {
    private $user;
    private $view;

    public function __construct() {
        $this->user = new User(); // Create a new User object and start the session
        $this->view = new stdClass(); // Create a new standard class for the view
        $this->view->result = ""; // Initialise result as an empty string
    }

    private function getPage() {
        return isset($_GET['page']) ? $_GET['page'] : 'home'; // Get the page from the GET request, or default to 'home'
    }
    public function handleRequest() {
        try {
            $page = $this->getPage(); // Get the requested page

            if ($page === '404') {
                $this->handle404();
            } elseif (!$this->user->isLoggedIn() && $page !== 'home'){
                $page = 'home'; // If the user is not logged in and trying to access any other page, redirect them to home
            }

            $this->preparePageData($page); // Prepare data for the page

            if ($this->isLogoutRequested()) {
                $this->logoutAndRedirect(); // If logout is requested, log out the user and redirect them
            }

            $this->includePageFiles($page); // Include the necessary files for the page
        } catch (Exception $e) {
            // Log exception and display a user-friendly error message
            error_log($e->getMessage());
            exit('An error occurred. Please try again later.');
        }
    }

    private function preparePageData($page) {
        // Prepare data for the page based on the page name
        switch($page) {
            case 'home':
                $this->view->pageTitle = 'Home';
                $this->view->cssFile = 'home.css';
                $this->view->pageIcon = "/clientServer/borrowMyCharger/images/local/logo2.png";
                $this->view->result = "";
                break;
            case 'profile':
                $this->view->pageTitle = 'Profile';
                $this->view->cssFile = 'profile.css';
                $this->view->pageIcon = "/clientServer/borrowMyCharger/images/local/logo2.png";
                $this->view->result = "";
                break;
            case 'chargePoints':
                $this->view->pageTitle = 'Charge Points';
                $this->view->cssFile = 'chargePoints.css';
                $this->view->pageIcon = "/clientServer/borrowMyCharger/images/local/logo2.png";
                $this->view->result = "";
                break;
        }
    }


    private function isLogoutRequested() {
        return isset($_POST['logout']); // Check if logout has been requested
    }

    private function logoutAndRedirect() {
        $this->user->logout(); // Log out the user
        header('Location: index.php?page=home'); // Redirect the user to the index page after logout
        exit();
    }

    private function handle404(){
        require_once("view/404.phtml");
    }

    private function includePageFiles($page) {
        // Check if the PHP and phtml files exist for the requested page
        if (file_exists("$page.php") && file_exists("view/$page.phtml")) {
            // Include the necessary files for the page
            require("$page.php");
            require("view/$page.phtml");
        } else {
            $this->handle404();
        }
    }
}

$controller = new Controller(); // Create a new Controller object
$controller->handleRequest(); // Handle the request
