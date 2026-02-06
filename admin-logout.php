<?php
/**
 * Admin Logout Handler
 * Destroys session and redirects to login page
 */

require_once 'check-admin-auth.php';

// Logout the admin user
logoutAdmin();

// Redirect to login page
header('Location: admin-login.php?logout=success');
exit();
?>
