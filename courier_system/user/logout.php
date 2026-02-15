<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['customer_id'])) {
    logActivity('Customer', $_SESSION['customer_id'], 'Logout', 'Customer logged out');
}

session_destroy();
header("Location: login.php");
exit();
?>
