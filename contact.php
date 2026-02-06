<?php
// Enable error reporting for development (disable in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set response headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS, GET');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Only allow POST and GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    die(json_encode([
        'success' => false,
        'message' => 'Method Not Allowed'
    ]));
}

// Include configuration
require_once 'config.php';

// Get database connection
$conn = getDBConnection();

// Check connection
if (!$conn) {
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please try again later.'
    ]));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate required fields
    $errors = [];
    
    if (empty($_POST['name'])) {
        $errors['name'] = 'Name is required';
    }
    
    if (empty($_POST['email'])) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    
    if (empty($_POST['subject'])) {
        $errors['subject'] = 'Subject is required';
    }
    
    if (empty($_POST['message'])) {
        $errors['message'] = 'Message is required';
    }
    
    if (!isset($_POST['terms']) || $_POST['terms'] !== 'on') {
        $errors['terms'] = 'You must agree to the privacy policy';
    }
    
    // If validation fails, return errors
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Please fix the errors below',
            'errors' => $errors
        ]);
        exit;
    }
    
    // Sanitize inputs
    $name = htmlspecialchars(trim($_POST['name']), ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars(trim($_POST['email']), ENT_QUOTES, 'UTF-8');
    $phone = htmlspecialchars(trim($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
    $subject = htmlspecialchars(trim($_POST['subject']), ENT_QUOTES, 'UTF-8');
    $service = htmlspecialchars(trim($_POST['service'] ?? ''), ENT_QUOTES, 'UTF-8');
    $message = htmlspecialchars(trim($_POST['message']), ENT_QUOTES, 'UTF-8');
    $created_at = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO contacts (name, email, phone, subject, service, message, ip_address, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error. Please try again later.'
        ]);
        exit;
    }
    
    $status = 'new';
    $stmt->bind_param('sssssssss', $name, $email, $phone, $subject, $service, $message, $ip_address, $created_at, $status);
    
    if ($stmt->execute()) {
        // Send confirmation email to user
        $to = $email;
        $subject_email = "We received your message - Technova IT Solutions";
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@technova.com" . "\r\n";
        
        $email_body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; background: #f9f9f9; padding: 20px; border-radius: 8px; }
                    .header { background: linear-gradient(135deg, #6366f1, #00d4ff); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
                    .content { background: white; padding: 20px; }
                    .footer { background: #f9f9f9; padding: 15px; text-align: center; font-size: 0.9rem; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Thank you for contacting us!</h2>
                    </div>
                    <div class='content'>
                        <p>Hi $name,</p>
                        <p>We have received your message and appreciate you getting in touch with Technova IT Solutions.</p>
                        <p><strong>Your Message Details:</strong></p>
                        <ul>
                            <li><strong>Subject:</strong> $subject</li>
                            <li><strong>Service:</strong> " . (!empty($service) ? $service : 'Not specified') . "</li>
                            <li><strong>Message:</strong> $message</li>
                        </ul>
                        <p>Our team will review your inquiry and respond within 24 hours. If your matter is urgent, please call us at <strong>+91 8735011717</strong>.</p>
                        <p>Best regards,<br><strong>Technova IT Solutions Team</strong></p>
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 Technova IT Solutions. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        // Send email (suppress error if email fails)
        @mail($to, $subject_email, $email_body, $headers);
        
        // Send notification email to admin
        $admin_email = "admin@technova.com";
        $admin_subject = "New Contact Form Submission - $subject";
        $admin_headers = "MIME-Version: 1.0" . "\r\n";
        $admin_headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $admin_headers .= "From: noreply@technova.com" . "\r\n";
        
        $admin_body = "
            <html>
            <head>
                <style>
                    table { width: 100%; border-collapse: collapse; }
                    td { padding: 10px; border-bottom: 1px solid #ddd; }
                    .label { font-weight: bold; width: 150px; background: #f5f5f5; }
                </style>
            </head>
            <body>
                <h2>New Contact Form Submission</h2>
                <table>
                    <tr><td class='label'>Name:</td><td>$name</td></tr>
                    <tr><td class='label'>Email:</td><td>$email</td></tr>
                    <tr><td class='label'>Phone:</td><td>" . (!empty($phone) ? $phone : 'Not provided') . "</td></tr>
                    <tr><td class='label'>Subject:</td><td>$subject</td></tr>
                    <tr><td class='label'>Service:</td><td>" . (!empty($service) ? $service : 'Not specified') . "</td></tr>
                    <tr><td class='label'>Message:</td><td>$message</td></tr>
                    <tr><td class='label'>IP Address:</td><td>$ip_address</td></tr>
                    <tr><td class='label'>Submitted:</td><td>$created_at</td></tr>
                </table>
            </body>
            </html>
        ";
        
        @mail($admin_email, $admin_subject, $admin_body, $admin_headers);
        
        echo json_encode([
            'message' => 'Thank you for your message! We will get back to you within 24 hours.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error saving message. Please try again later.'
        ]);
    }
    
    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method Not Allowed'
    ]);
}

$conn->close();
?>
