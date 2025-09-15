<?php
session_start();

// Log the logout activity
if(isset($_SESSION['username'])) {
    require_once 'config/database.php';
    require_once 'includes/functions.php';
    
    logActivity('user_logout', "User {$_SESSION['username']} logged out");
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit;
?>
