<?php
/**
 * Quick Admin Access
 * Direct access to admin panel (for testing)
 * Simulates successful login and redirects
 */

session_start();
require_once 'config.php';
require_once 'check-admin-auth.php';

// If not logged in, do login
if (!isAdminLoggedIn()) {
    loginAdmin('admin', 'password');
}

// Check if login was successful
if (isAdminLoggedIn()) {
    // Redirect to messages page
    header('Location: admin-messages-view.php');
    exit;
} else {
    echo "Login failed. Check database and credentials.";
    exit;
}
?>
