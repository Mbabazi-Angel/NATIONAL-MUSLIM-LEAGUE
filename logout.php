<?php
session_start(); // Start the session to access session variables

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Optional: Set a success message to display on the login page
$_SESSION['success'] = "You have been logged out successfully.";

// Redirect to the login page
header("Location: login.php");
exit();
?>