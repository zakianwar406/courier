<?php
session_start();
require_once '../config/database.php';

// Log the logout activity
if (isset($_SESSION['admin_id'])) {
    log_activity('Admin', $_SESSION['admin_id'], 'Logout', 'Admin logged out');
}

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page
header("Location: login.php?message=logged_out");
exit();
?>