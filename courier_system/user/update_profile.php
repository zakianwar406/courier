<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if customer is logged in
if (!isLoggedIn('customer')) {
    redirect('login.php');
}

$customer_id = $_SESSION['customer_id'];
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    $postal_code = sanitize($_POST['postal_code']);
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Check if email is already used by another customer
    $check_query = "SELECT customer_id FROM customers WHERE email = ? AND customer_id != ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "si", $email, $customer_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error'] = 'Email already exists for another account!';
        mysqli_stmt_close($check_stmt);
        redirect('dashboard.php');
    }
    mysqli_stmt_close($check_stmt);
    
    // Validate password if provided
    if (!empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $_SESSION['error'] = 'Passwords do not match!';
            redirect('dashboard.php');
        }
        
        if (strlen($new_password) < 6) {
            $_SESSION['error'] = 'Password must be at least 6 characters long!';
            redirect('dashboard.php');
        }
        
        // Update with new password
        $password_hash = md5($new_password);
        $query = "UPDATE customers 
                  SET full_name = ?, email = ?, phone = ?, address = ?, 
                      city = ?, state = ?, postal_code = ?, password = ?
                  WHERE customer_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssssssssi", 
            $full_name, $email, $phone, $address, $city, $state, $postal_code, $password_hash, $customer_id);
    } else {
        // Update without changing password
        $query = "UPDATE customers 
                  SET full_name = ?, email = ?, phone = ?, address = ?, 
                      city = ?, state = ?, postal_code = ?
                  WHERE customer_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssssssi", 
            $full_name, $email, $phone, $address, $city, $state, $postal_code, $customer_id);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        // Update session variables
        $_SESSION['customer_name'] = $full_name;
        $_SESSION['customer_email'] = $email;
        
        // Log activity
        logActivity('Customer', $customer_id, 'Profile Update', 'Customer updated their profile');
        
        $_SESSION['success'] = 'Profile updated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to update profile: ' . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
    redirect('dashboard.php');
}

// If not POST request, redirect to dashboard
redirect('dashboard.php');
?>
