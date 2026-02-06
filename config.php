<?php
/**
 * Database Configuration File
 * Contains database connection settings and helper functions
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'technova_db');
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'Technova IT Solutions');
define('APP_EMAIL', 'contact@technova.com');
define('ADMIN_EMAIL', 'admin@technova.com');
define('COMPANY_PHONE', '+91 8735011717');

// Error logging
define('LOG_ERRORS', true);
define('LOG_PATH', __DIR__ . '/logs/');

// Create connection function
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        error_log('Database Connection Error: ' . $conn->connect_error);
        return false;
    }
    
    // Set charset
    $conn->set_charset(DB_CHARSET);
    
    return $conn;
}

// Log errors to file
function logError($message, $level = 'ERROR') {
    if (LOG_ERRORS && !is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    if (LOG_ERRORS) {
        $log_file = LOG_PATH . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] $level: $message\n", FILE_APPEND);
    }
}

// JSON response helper
function jsonResponse($success, $message, $data = null, $errors = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    if ($errors !== null) {
        $response['errors'] = $errors;
    }
    
    return json_encode($response);
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Get client IP
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'Unknown';
}

// Send email helper
function sendEmail($to, $subject, $body, $headers = null) {
    if ($headers === null) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . APP_EMAIL . "\r\n";
    }
    
    return @mail($to, $subject, $body, $headers);
}

// Get email template
function getEmailTemplate($template, $data = []) {
    $templates_path = __DIR__ . '/templates/emails/';
    
    if (!file_exists($templates_path . $template . '.html')) {
        return null;
    }
    
    $content = file_get_contents($templates_path . $template . '.html');
    
    // Replace placeholders
    foreach ($data as $key => $value) {
        $content = str_replace('{' . $key . '}', $value, $content);
    }
    
    return $content;
}
?>
