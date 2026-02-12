<?php
// Include configuration file
require_once 'config.php';

// Initialize the session if it hasn't been already
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if the user is logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    // Unset all session variables
    $_SESSION = array();
    
    // If you're using session cookies, destroy the cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    // Destroy the session
    session_destroy();
}

// Redirect to login page
header("location: login.php");
exit;
?>