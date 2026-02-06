<?php
/**
 * Admin Authentication Handler
 * Manages session checks and authentication for admin pages
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once 'config.php';

/**
 * Check if admin is logged in
 * Returns true if logged in, false otherwise
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && 
           isset($_SESSION['admin_username']) && 
           !empty($_SESSION['admin_id']);
}

/**
 * Require admin login
 * If not logged in, redirects to login page
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: admin-login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
}

/**
 * Get current admin user info
 * Returns admin data if logged in, null otherwise
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
        'email' => $_SESSION['admin_email'],
        'role' => $_SESSION['admin_role'] ?? 'moderator'
    ];
}

/**
 * Login admin user with username and password
 * Returns true on success, false on failure
 */
function loginAdmin($username, $password) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return false;
    }
    
    // Prepare query to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, role FROM admin_users WHERE username = ? AND is_active = 1");
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();
    
    if (!$admin) {
        return false;
    }
    
    // Verify password
    if (!password_verify($password, $admin['password_hash'])) {
        return false;
    }
    
    // Set session variables
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_role'] = $admin['role'];
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    return true;
}

/**
 * Logout admin user
 */
function logoutAdmin() {
    if (isset($_SESSION['admin_username'])) {
        error_log("Admin logout: {$_SESSION['admin_username']} at " . date('Y-m-d H:i:s'));
    }
    
    $_SESSION = [];
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
}

?>
