<?php
session_start();
require_once '../config/database.php';

// Log the logout activity
if (isset($_SESSION['agent_id'])) {
    log_activity('Agent', $_SESSION['agent_id'], 'Logout', 'Agent logged out');
}

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page
header("Location: login.php?message=logged_out");
exit();
?>