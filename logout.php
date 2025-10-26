<?php
// logout.php - Logout Handler
session_start();

// Store a temporary message before destroying session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Start a new session to store the logout message
session_start();
$_SESSION['logout_message'] = "Logged out successfully. See you soon, $user_name!";

// Redirect to login page
header("Location: login.php");
exit();
?>