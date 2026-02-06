<?php
/**
 * Admin Messages View Panel
 * Displays all contact form submissions in a table format
 * Protected by admin authentication
 */

// Start session for authentication
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
    header('Location: admin-login.php');
    exit;
}

// Check session timeout (30 minutes)
$timeout = 30 * 60; // 30 minutes in seconds
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
    session_destroy();
    header('Location: admin-login.php?message=Session expired. Please login again.');
    exit;
}

// Refresh session timeout
$_SESSION['login_time'] = time();

// Enable error reporting for development
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Include configuration
require_once 'config.php';

// Get database connection
$conn = getDBConnection();

// Check connection
if (!$conn) {
    die('Database connection failed. Please try again later.');
}

// Set default values for filtering and pagination
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$query = "SELECT * FROM contacts WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM contacts WHERE 1=1";
$params = [];
$param_types = '';

// Add filter by status
if ($filter_status) {
    $query .= " AND status = ?";
    $count_query .= " AND status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

// Add search filter
if ($search_term) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ?)";
    $count_query .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ?)";
    $search = "%$search_term%";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $param_types .= 'sss';
}

// Add pagination and ordering
$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

// Get total count
$stmt_count = $conn->prepare($count_query);
if (!empty($params) && strlen($param_types) > 2) {
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($param_types, 0, -2);
    $stmt_count->bind_param($count_types, ...$count_params);
}
$stmt_count->execute();
$count_result = $stmt_count->get_result();
$total_messages = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_messages / $per_page);

// Get messages
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $message_id = $_POST['id'] ?? 0;
    $new_status = $_POST['status'] ?? '';
    
    // Handle direct status update from form
    if ($action === 'update_status' && !empty($new_status)) {
        $valid_statuses = ['new', 'read', 'replied', 'closed'];
        if (in_array($new_status, $valid_statuses)) {
            $update_stmt = $conn->prepare("UPDATE contacts SET status = ? WHERE id = ?");
            $update_stmt->bind_param('si', $new_status, $message_id);
            
            if ($update_stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update status']);
            }
            exit;
        }
    }
    
    if ($action === 'mark_read' || $action === 'mark_new' || $action === 'mark_replied' || $action === 'mark_closed') {
        $status_map = [
            'mark_read' => 'read',
            'mark_new' => 'new',
            'mark_replied' => 'replied',
            'mark_closed' => 'closed'
        ];
        
        $new_status = $status_map[$action];
        $update_stmt = $conn->prepare("UPDATE contacts SET status = ? WHERE id = ?");
        $update_stmt->bind_param('si', $new_status, $message_id);
        
        if ($update_stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update status']);
        }
        exit;
    } elseif ($action === 'delete') {
        $delete_stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
        $delete_stmt->bind_param('i', $message_id);
        
        if ($delete_stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete message']);
        }
        exit;
    } elseif ($action === 'get_details') {
        $detail_stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
        $detail_stmt->bind_param('i', $message_id);
        $detail_stmt->execute();
        $detail_result = $detail_stmt->get_result();
        $detail = $detail_result->fetch_assoc();
        
        if ($detail) {
            echo json_encode(['success' => true, 'data' => $detail]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Message not found']);
        }
        exit;
    } elseif ($action === 'add_reply') {
        $reply_message = $_POST['reply_message'] ?? '';
        
        if (empty($reply_message)) {
            echo json_encode(['success' => false, 'message' => 'Reply message cannot be empty']);
            exit;
        }
        
        $replied_at = date('Y-m-d H:i:s');
        $status = 'replied';
        
        $reply_stmt = $conn->prepare("UPDATE contacts SET reply_message = ?, replied_at = ?, status = ? WHERE id = ?");
        $reply_stmt->bind_param('sssi', $reply_message, $replied_at, $status, $message_id);
        
        if ($reply_stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Reply added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add reply']);
        }
        exit;
    } elseif ($action === 'send_email') {
        $email_subject = $_POST['email_subject'] ?? '';
        $email_body = $_POST['email_body'] ?? '';
        
        if (empty($email_subject) || empty($email_body)) {
            echo json_encode(['success' => false, 'message' => 'Subject and message cannot be empty']);
            exit;
        }
        
        // Get contact email
        $detail_stmt = $conn->prepare("SELECT email, name FROM contacts WHERE id = ?");
        $detail_stmt->bind_param('i', $message_id);
        $detail_stmt->execute();
        $detail_result = $detail_stmt->get_result();
        $contact = $detail_result->fetch_assoc();
        
        if (!$contact) {
            echo json_encode(['success' => false, 'message' => 'Contact not found']);
            exit;
        }
        
        // Prepare email
        $to = $contact['email'];
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $headers .= "From: Technova IT Solutions <support@technova.com>" . "\r\n";
        $headers .= "Reply-To: support@technova.com" . "\r\n";
        $headers .= "X-Mailer: Technova Admin Panel\r\n";
        
        $html_body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; background: #f9f9f9; padding: 20px; border-radius: 8px; }
                    .header { background: linear-gradient(135deg, #6366f1, #00d4ff); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
                    .content { background: white; padding: 20px; }
                    .footer { background: #f9f9f9; padding: 15px; text-align: center; font-size: 0.9rem; color: #666; border-radius: 0 0 8px 8px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>" . htmlspecialchars($email_subject) . "</h2>
                    </div>
                    <div class='content'>
                        <p>Hi " . htmlspecialchars($contact['name']) . ",</p>
                        <p>" . nl2br(htmlspecialchars($email_body)) . "</p>
                        <p>Best regards,<br><strong>Technova IT Solutions Team</strong></p>
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 Technova IT Solutions. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        // Fallback to PHP mail() if helper not present
        $mail_result = @mail($to, $email_subject, $html_body, $headers);

        if ($mail_result) {
            echo json_encode(['success' => true, 'message' => 'Email sent successfully to ' . $to]);
        } else {
            // Mail failed - provide diagnostic information
            $error_msg = 'Email could not be sent via PHP mail(). ';
            $error_msg .= 'Check server configuration or use external email service. ';
            $error_msg .= 'Email was prepared but not delivered. ';
            $error_msg .= 'Please configure SMTP (see documentation).';

            echo json_encode([
                'success' => false,
                'message' => $error_msg,
                'hint' => 'For production: Configure SMTP via email-config.php or contact hosting provider'
            ]);
        }
        exit;
    }
}

// Close connection
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Messages | Technova IT Solutions</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #0052a3 0%, #003d7a 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-nav {
            background: white;
            border-bottom: 2px solid #e0e0e0;
            padding: 0;
            margin: 0;
            display: flex;
            gap: 0;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .admin-nav-menu {
            display: flex;
            gap: 0;
            align-items: center;
            margin: 0 auto;
        }

        .admin-nav a, .admin-nav span {
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            border-right: 1px solid #e0e0e0;
            display: inline-block;
            transition: 0.3s;
        }

        .admin-nav a:hover {
            background: #f5f5f5;
            color: #0052a3;
        }

        .admin-nav a.active {
            background: #0052a3;
            color: white;
            border-right: 1px solid #0052a3;
        }

        .admin-nav a:last-child {
            border-right: none;
        }

        .admin-nav .logout-section {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .admin-nav .logout-section span {
            border-right: none;
            padding: 15px 10px;
        }

        .admin-nav .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            margin-right: 20px;
        }

        .admin-nav .logout-btn:hover {
            background: #c82333;
        }

        .header-left h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .header-left p {
            opacity: 0.9;
        }

        .header-right {
            text-align: right;
        }

        .admin-info {
            font-size: 14px;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.4);
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: white;
        }

        .controls {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
        }

        .search-box input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
        }

        .filter-select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            background: white;
            cursor: pointer;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-primary {
            background: #0052a3;
            color: white;
        }

        .btn-primary:hover {
            background: #003d7a;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #27ae60;
            color: white;
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .btn-success:hover {
            background: #229954;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        .stat-card h3 {
            font-size: 2rem;
            color: #0052a3;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #666;
            font-size: 0.9rem;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
            border-bottom: 2px solid #ddd;
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-new {
            background: #e3f2fd;
            color: #0052a3;
        }

        .status-read {
            background: #f3e5f5;
            color: #6a1b9a;
        }

        .status-replied {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-closed {
            background: #fce4ec;
            color: #c2185b;
        }

        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .actions-btn {
            padding: 5px 10px;
            font-size: 0.85rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .view-btn {
            background: #0052a3;
            color: white;
        }

        .view-btn:hover {
            background: #003d7a;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .modal-header h2 {
            color: #0052a3;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .close-btn:hover {
            color: #333;
        }

        .detail-row {
            margin-bottom: 15px;
        }

        .detail-label {
            font-weight: 600;
            color: #0052a3;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #555;
            line-height: 1.6;
        }

        .reply-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .reply-section h4 {
            margin-bottom: 10px;
            color: #0052a3;
        }

        .reply-textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            min-height: 100px;
            resize: vertical;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #0052a3;
            cursor: pointer;
        }

        .pagination a:hover {
            background: #0052a3;
            color: white;
        }

        .pagination .active {
            background: #0052a3;
            color: white;
            border-color: #0052a3;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .status-form {
            display: inline;
        }

        .status-select {
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: white;
            color: #333;
            font-size: 14px;
            cursor: pointer;
            min-width: 120px;
            transition: all 0.2s;
        }

        .status-select:hover {
            border-color: #0052a3;
            box-shadow: 0 2px 4px rgba(0, 82, 163, 0.1);
        }

        .status-select:focus {
            outline: none;
            border-color: #0052a3;
            box-shadow: 0 0 5px rgba(0, 82, 163, 0.3);
        }

        .status-select option {
            padding: 8px;
        }

        .email-composer {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin: 15px 0;
        }

        .email-composer h4 {
            color: #0052a3;
            margin-bottom: 15px;
        }

        .email-composer label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
            font-size: 0.9rem;
        }

        .email-composer input,
        .email-composer textarea {
            font-size: 0.95rem;
        }

        .btn-success {
            background: #25D366;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-success:hover {
            background: #1ea752;
            box-shadow: 0 2px 8px rgba(37, 211, 102, 0.3);
        }

        .btn-info {
            background: #0dcaf0;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-info:hover {
            background: #0b5ed7;
            box-shadow: 0 2px 8px rgba(13, 202, 240, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        @media (max-width: 768px) {
            .controls {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box, .filter-select, .btn {
                width: 100%;
            }

            table {
                font-size: 0.9rem;
            }

            th, td {
                padding: 10px;
            }

            .actions {
                flex-direction: column;
            }

            .modal-content {
                width: 95%;
            }
        }
    </style>
</head>
<body>
    <!-- Admin Navigation Bar -->
    <div class="admin-nav">
        <div class="admin-nav-menu">
            <a href="admin-messages-view.php" class="active">
                <i class="fas fa-envelope"></i> Messages
            </a>
            <a href="admin-projects.php">
                <i class="fas fa-briefcase"></i> Projects
            </a>
        </div>
        <div class="logout-section">
            <span>👤 <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
            <form method="POST" action="admin-logout.php" style="display: inline;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-envelope"></i> Message Management Panel</h1>
                <p>View and manage all contact form submissions</p>
            </div>
        </div>

        <!-- Status Summary -->
        <div class="stats" id="statsContainer">
            <div class="stat-card">
                <h3 id="totalCount">0</h3>
                <p>Total Messages</p>
            </div>
            <div class="stat-card">
                <h3 id="newCount">0</h3>
                <p>New Messages</p>
            </div>
            <div class="stat-card">
                <h3 id="readCount">0</h3>
                <p>Read Messages</p>
            </div>
            <div class="stat-card">
                <h3 id="repliedCount">0</h3>
                <p>Replied Messages</p>
            </div>
        </div>

        <!-- Controls -->
        <div class="controls">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search by name, email, or subject...">
            </div>
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="new">New</option>
                <option value="read">Read</option>
                <option value="replied">Replied</option>
                <option value="closed">Closed</option>
            </select>
            <button class="btn btn-primary" onclick="applyFilters()">Apply Filters</button>
            <button class="btn btn-primary" onclick="location.reload()">Reset</button>
        </div>

        <!-- Messages Table -->
        <div class="table-container">
            <?php if (empty($messages)): ?>
                <div class="no-data">
                    <p><i class="fas fa-inbox"></i></p>
                    <p>No messages found</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>From</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($msg['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($msg['email']); ?></td>
                                <td><?php echo htmlspecialchars(substr($msg['subject'], 0, 30)) . (strlen($msg['subject']) > 30 ? '...' : ''); ?></td>
                                <td><?php echo htmlspecialchars($msg['service'] ?: '-'); ?></td>
                                <td>
                                    <form method="POST" class="status-form" data-id="<?php echo $msg['id']; ?>" style="display: inline;">
                                        <select name="status" class="status-select" onchange="updateLeadStatus(this, <?php echo $msg['id']; ?>)">
                                            <option value="new" <?php echo $msg['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                                            <option value="read" <?php echo $msg['status'] === 'read' ? 'selected' : ''; ?>>Contacted</option>
                                            <option value="replied" <?php echo $msg['status'] === 'replied' ? 'selected' : ''; ?>>Interested</option>
                                            <option value="closed" <?php echo $msg['status'] === 'closed' ? 'selected' : ''; ?>>Converted</option>
                                        </select>
                                        <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                        <input type="hidden" name="action" value="update_status">
                                    </form>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($msg['created_at'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <button class="actions-btn view-btn" onclick="viewMessage(<?php echo $msg['id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <button class="actions-btn btn-danger" onclick="deleteMessage(<?php echo $msg['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
                        // Build query string for pagination
                        $query_params = [];
                        if ($filter_status) $query_params[] = "status=" . urlencode($filter_status);
                        if ($search_term) $query_params[] = "search=" . urlencode($search_term);
                        $query_string = !empty($query_params) ? "&" . implode("&", $query_params) : "";
                        ?>

                        <?php if ($page > 1): ?>
                            <a href="?page=1<?php echo $query_string; ?>">« First</a>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $query_string; ?>">‹ Previous</a>
                        <?php endif; ?>

                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);

                        if ($start_page > 1):
                        ?>
                            <span>...</span>
                        <?php endif; ?>

                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo $query_string; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($end_page < $total_pages): ?>
                            <span>...</span>
                        <?php endif; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $query_string; ?>">Next ›</a>
                            <a href="?page=<?php echo $total_pages; ?><?php echo $query_string; ?>">Last »</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Message Detail Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Message Details</h2>
                <button class="close-btn" onclick="closeModal()">×</button>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>

    <script>
        /**
         * View message details
         */
        function viewMessage(messageId) {
            fetch('admin-messages-view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=get_details&id=' + messageId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const msg = data.data;
                    const statusClass = 'status-' + msg.status;
                    const replySection = msg.reply_message ? `
                        <div class="detail-row">
                            <div class="detail-label">Reply:</div>
                            <div class="detail-value">${escapeHtml(msg.reply_message)}</div>
                            <div style="margin-top: 5px; font-size: 0.85rem; color: #666;">
                                Replied at: ${new Date(msg.replied_at).toLocaleString()}
                            </div>
                        </div>
                    ` : '';

                    const html = `
                        <div class="detail-row">
                            <div class="detail-label">Status:</div>
                            <span class="status-badge ${statusClass}">${msg.status.charAt(0).toUpperCase() + msg.status.slice(1)}</span>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Name:</div>
                            <div class="detail-value">${escapeHtml(msg.name)}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Email:</div>
                            <div class="detail-value"><a href="mailto:${escapeHtml(msg.email)}">${escapeHtml(msg.email)}</a></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Phone:</div>
                            <div class="detail-value">${escapeHtml(msg.phone) || '-'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Service:</div>
                            <div class="detail-value">${escapeHtml(msg.service) || '-'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Subject:</div>
                            <div class="detail-value">${escapeHtml(msg.subject)}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Message:</div>
                            <div class="detail-value">${escapeHtml(msg.message).replace(/\n/g, '<br>')}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Date Submitted:</div>
                            <div class="detail-value">${new Date(msg.created_at).toLocaleString()}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">IP Address:</div>
                            <div class="detail-value">${escapeHtml(msg.ip_address)}</div>
                        </div>
                        ${replySection}
                        <div class="reply-section">
                            <h4>Communication Options:</h4>
                            <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                                <button class="btn btn-success" onclick="openWhatsAppWeb('${msg.phone || ''}')">
                                    <i class="fab fa-whatsapp"></i> Open WhatsApp Web
                                </button>
                                <button class="btn btn-success" onclick="openWhatsAppWithMessage(${msg.id}, '${msg.phone || ''}')">
                                    <i class="fab fa-whatsapp"></i> Message Template
                                </button>
                                <button class="btn btn-info" onclick="openEmailComposer(${msg.id}, '${escapeHtml(msg.email)}', '${escapeHtml(msg.name)}')">
                                    <i class="fas fa-envelope"></i> Send Email
                                </button>
                            </div>
                        </div>

                        <div class="reply-section" style="background: #e8f5e9; border-left: 4px solid #25D366;">
                            <h4 style="color: #2e7d32;">💬 Quick Messages</h4>
                            <p style="color: #555; margin-bottom: 10px; font-size: 0.9rem;">Click any message to use it on WhatsApp:</p>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, thanks for reaching out! We are interested in your project. Let\\'s schedule a call to discuss your requirements.', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> Interested
                                </button>
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, thank you for contacting Technova. Can you tell us more about your project requirements?', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> More Info
                                </button>
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, we\\'re currently working on your project and will update you soon. Thank you for your patience!', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> Update
                                </button>
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, your project is ready! Let\\'s discuss the final details. When can we schedule a demo?', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> Ready
                                </button>
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, we have a special offer for your project. Are you interested in discussing this further?', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> Offer
                                </button>
                                <button class="btn btn-success" onclick="useQuickMessage('Hi ${escapeHtml(msg.name)}, thanks for your inquiry! Our team will contact you shortly with more details.', '${msg.phone || ''}')">
                                    <i class="fas fa-comment"></i> Thanks
                                </button>
                            </div>
                        </div>
                        
                        <div id="templateSelector" class="email-composer" style="display: none;">
                            <h4>Send WhatsApp Message</h4>
                            <p style="color: #666; margin-bottom: 10px;">
                                <i class="fas fa-info-circle"></i> 
                                <strong>How it works:</strong> Select/write a message, then click "Open WhatsApp" to send it directly via WhatsApp Web. 
                                <br><small>No API setup required - uses your WhatsApp Web account (whatsapp.com/web)</small>
                            </p>
                            <div style="margin-bottom: 10px;">
                                <label>Select Template:</label>
                                <select id="templateSelect" class="status-select" onchange="loadTemplateContent()">
                                    <option value="">-- Choose a template --</option>
                                </select>
                            </div>
                            <div style="margin-bottom: 10px;">
                                <label>Or Write Custom Message:</label>
                                <textarea id="customMessage" placeholder="Write your custom message here..." style="width: 100%; height: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" onchange="updateMessagePreview()" oninput="updateMessagePreview()"></textarea>
                            </div>
                            <div style="margin-bottom: 10px;">
                                <label>Message Preview:</label>
                                <textarea id="templateContent" style="width: 100%; height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" disabled></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button class="btn btn-success" onclick="sendWhatsAppViaWeb()" style="background: #25D366; color: white;">
                                    <i class="fab fa-whatsapp"></i> Open WhatsApp & Send
                                </button>
                                <button class="btn btn-secondary" onclick="closeTemplateSelector()">Cancel</button>
                            </div>
                        </div>
                        
                        <div id="emailComposer" class="email-composer" style="display: none;">
                            <h4>Compose Email</h4>
                            <div style="margin-bottom: 10px;">
                                <label>To:</label>
                                <input type="text" id="emailTo" disabled style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            <div style="margin-bottom: 10px;">
                                <label>Subject:</label>
                                <input type="text" id="emailSubject" placeholder="Enter subject" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            <div style="margin-bottom: 10px;">
                                <label>Message:</label>
                                <textarea id="emailBody" placeholder="Enter your message..." style="width: 100%; height: 120px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: Arial;"></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button class="btn btn-primary" onclick="sendEmail(${msg.id})">Send Email</button>
                                <button class="btn btn-secondary" onclick="closeEmailComposer()">Cancel</button>
                            </div>
                        </div>
                        
                        <div class="reply-section">
                            <h4>Actions:</h4>
                            <select id="statusSelect" class="filter-select" style="margin-bottom: 10px;">
                                <option value="">Update Status</option>
                                <option value="mark_read">Mark as Read</option>
                                <option value="mark_replied">Mark as Replied</option>
                                <option value="mark_closed">Mark as Closed</option>
                                <option value="mark_new">Mark as New</option>
                            </select>
                            <button class="btn btn-primary" onclick="updateStatus(${msg.id})">Update Status</button>
                        </div>
                    `;

                    document.getElementById('modalBody').innerHTML = html;
                    document.getElementById('messageModal').classList.add('show');
                } else {
                    alert('Error loading message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while loading the message.');
            });
        }

        /**
         * Close modal
         */
        function closeModal() {
            document.getElementById('messageModal').classList.remove('show');
        }

        /**
         * Update message status
         */
        function updateStatus(messageId) {
            const statusSelect = document.getElementById('statusSelect');
            const action = statusSelect.value;

            if (!action) {
                alert('Please select an action');
                return;
            }

            fetch('admin-messages-view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=' + action + '&id=' + messageId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the status.');
            });
        }

        /**
         * Delete message
         */
        function deleteMessage(messageId) {
            if (!confirm('Are you sure you want to delete this message? This action cannot be undone.')) {
                return;
            }

            fetch('admin-messages-view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=delete&id=' + messageId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the message.');
            });
        }

        /**
         * Apply filters
         */
        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;

            let url = '?';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (status) url += 'status=' + encodeURIComponent(status);

            window.location.href = url;
        }

        /**
         * Handle search on Enter key
         */
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });

        /**
         * Close modal on outside click
         */
        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        /**
         * Escape HTML special characters
         */
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        /**
         * Open WhatsApp Web directly (no API needed)
         * Works with WhatsApp Web at web.whatsapp.com
         */
        function openWhatsAppWeb(phone) {
            if (!phone) {
                alert('Phone number not available for this contact.');
                return;
            }
            
            // Clean phone number: remove non-digits
            const cleanPhone = phone.replace(/\D/g, '');
            
            if (cleanPhone.length < 10) {
                alert('Invalid phone number.');
                return;
            }
            
            // Format: Add country code 91 if not present (for India)
            let formattedPhone = cleanPhone;
            if (cleanPhone.length === 10) {
                formattedPhone = '91' + cleanPhone; // India country code
            } else if (!cleanPhone.startsWith('91') && cleanPhone.length === 11) {
                formattedPhone = cleanPhone; // Already has country code
            }
            
            // Open WhatsApp Web - shows chat with this contact
            const whatsappUrl = 'https://web.whatsapp.com/send/?phone=' + formattedPhone;
            window.open(whatsappUrl, '_blank', 'width=800,height=600');
        }

        /**
         * Use quick message for WhatsApp
         */
        function useQuickMessage(messageText, phone) {
            if (!phone) {
                alert('Phone number not available for this contact.');
                return;
            }

            // Set the custom message
            document.getElementById('customMessage').value = messageText;
            updateMessagePreview();
            
            // Show the template selector
            const templateSelector = document.getElementById('templateSelector');
            templateSelector.style.display = 'block';
            
            // Store phone
            templateSelector.dataset.phone = phone;
            
            // Scroll to the selector
            templateSelector.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        /**
         * Open WhatsApp with pre-filled message (no API needed)
         */
        function openWhatsAppWithMessage(messageId, phone) {
            if (!phone) {
                alert('Phone number not available for this contact.');
                return;
            }

            // Store message ID and phone
            document.getElementById('templateSelector').dataset.messageId = messageId;
            document.getElementById('templateSelector').dataset.phone = phone;

            // Fetch templates
            fetch('admin-whatsapp-templates.php?action=get_templates', {
                method: 'GET'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const select = document.getElementById('templateSelect');
                    select.innerHTML = '<option value="">-- Choose a template --</option>';
                    data.templates.forEach(template => {
                        const option = document.createElement('option');
                        option.value = template.id;
                        option.textContent = template.name + ' (' + template.category + ')';
                        option.dataset.message = template.message_template;
                        select.appendChild(option);
                    });
                    document.getElementById('templateSelector').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to load templates');
            });
        }

        /**
         * Send WhatsApp message via WhatsApp Web (no API needed)
         * User clicks this, then clicks "Open WhatsApp & Send" to open WhatsApp Web with pre-filled message
         */
        function sendWhatsAppViaWeb() {
            const templateSelect = document.getElementById('templateSelect');
            const customMessageField = document.getElementById('customMessage');
            const phone = document.getElementById('templateSelector').dataset.phone;
            const templateId = templateSelect.value;
            const customMessage = customMessageField.value.trim();

            // Get the message
            let message = '';
            if (templateSelect.value) {
                // Use template
                const selectedOption = templateSelect.options[templateSelect.selectedIndex];
                message = selectedOption.dataset.message || '';
            } else if (customMessage) {
                // Use custom message
                message = customMessage;
            } else {
                alert('Please select a template or write a custom message');
                return;
            }

            if (!phone) {
                alert('Phone number not available');
                return;
            }

            // Clean and format phone
            const cleanPhone = phone.replace(/\D/g, '');
            if (cleanPhone.length < 10) {
                alert('Invalid phone number.');
                return;
            }

            let formattedPhone = cleanPhone;
            if (cleanPhone.length === 10) {
                formattedPhone = '91' + cleanPhone;
            }

            // Encode message for URL
            const encodedMessage = encodeURIComponent(message);
            
            // Open WhatsApp Web with pre-filled message
            const whatsappUrl = 'https://web.whatsapp.com/send/?phone=' + formattedPhone + '&text=' + encodedMessage;
            window.open(whatsappUrl, '_blank', 'width=800,height=600');

            // Close the dialog
            closeTemplateSelector();
            alert('✓ WhatsApp Web opened! The message is pre-filled. Click Send to send it.');
        }

        /**
         * Open WhatsApp chat (legacy function - redirects to web)
         */
        function openWhatsApp(phone) {
            openWhatsAppWeb(phone);
        }

        /**
         * Update lead status via dropdown
         */
        function updateLeadStatus(selectElement, messageId) {
            const newStatus = selectElement.value;
            
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=update_status&id=' + messageId + '&status=' + encodeURIComponent(newStatus)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'alert alert-success';
                    messageDiv.textContent = 'Lead status updated to: ' + newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                    document.body.insertBefore(messageDiv, document.body.firstChild);
                    
                    // Remove alert after 3 seconds
                    setTimeout(() => {
                        messageDiv.remove();
                    }, 3000);
                } else {
                    alert('Error: ' + data.message);
                    // Revert the dropdown to the previous value
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the status.');
                location.reload();
            });
        }

        /**
         * Open template selector
         */
        function openTemplateSelector(messageId, phone) {
            if (!phone) {
                alert('Phone number not available for this contact.');
                return;
            }

            // Store message ID and phone
            document.getElementById('templateSelector').dataset.messageId = messageId;
            document.getElementById('templateSelector').dataset.phone = phone;

            // Fetch templates
            fetch('admin-whatsapp-templates.php?action=get_templates', {
                method: 'GET'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const select = document.getElementById('templateSelect');
                    select.innerHTML = '<option value="">-- Choose a template --</option>';
                    data.templates.forEach(template => {
                        const option = document.createElement('option');
                        option.value = template.id;
                        option.textContent = template.name + ' (' + template.category + ')';
                        option.dataset.message = template.message_template;
                        select.appendChild(option);
                    });
                    document.getElementById('templateSelector').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to load templates');
            });
        }

        /**
         * Load template content
         */
        function loadTemplateContent() {
            const select = document.getElementById('templateSelect');
            const selectedOption = select.options[select.selectedIndex];
            const content = selectedOption.dataset.message || '';
            const previewArea = document.getElementById('templateContent');
            const customArea = document.getElementById('customMessage');
            
            if (content) {
                previewArea.value = content;
                customArea.value = ''; // Clear custom message if template selected
            }
        }

        /**
         * Update message preview when custom message is typed
         */
        function updateMessagePreview() {
            const customMessage = document.getElementById('customMessage').value;
            const previewArea = document.getElementById('templateContent');
            
            if (customMessage.trim()) {
                previewArea.value = customMessage;
                document.getElementById('templateSelect').value = ''; // Clear template selection
            }
        }

        /**
         * Close template selector
         */
        function closeTemplateSelector() {
            document.getElementById('templateSelector').style.display = 'none';
            document.getElementById('templateSelect').value = '';
            document.getElementById('templateContent').value = '';
            document.getElementById('customMessage').value = '';
        }


        /**
         * Open email composer in modal
         */
        function openEmailComposer(messageId, email, name) {
            document.getElementById('emailTo').value = email + ' (' + name + ')';
            document.getElementById('emailSubject').value = 'Re: Your Inquiry at Technova';
            document.getElementById('emailBody').value = 'Dear ' + name + ',\n\n';
            
            document.getElementById('emailComposer').style.display = 'block';
            
            // Store message ID for sending
            document.getElementById('emailComposer').dataset.messageId = messageId;
        }

        /**
         * Close email composer
         */
        function closeEmailComposer() {
            document.getElementById('emailComposer').style.display = 'none';
            document.getElementById('emailSubject').value = '';
            document.getElementById('emailBody').value = '';
        }

        /**
         * Send email via admin panel
         */
        function sendEmail(messageId) {
            const subject = document.getElementById('emailSubject').value.trim();
            const body = document.getElementById('emailBody').value.trim();
            
            if (!subject) {
                alert('Please enter a subject.');
                return;
            }
            
            if (!body) {
                alert('Please enter a message.');
                return;
            }
            
            fetch('admin-messages-view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=send_email&id=' + messageId + '&email_subject=' + encodeURIComponent(subject) + '&email_body=' + encodeURIComponent(body)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeEmailComposer();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while sending the email.');
            });
        }

        /**
         * Update statistics on page load
         */
        document.addEventListener('DOMContentLoaded', function() {
            // Fetch statistics from PHP
            const total = <?php echo $total_messages; ?>;
            document.getElementById('totalCount').textContent = total;

            // These would need server-side implementation to fetch individual counts
            // For now, we'll just display the total
        });
    </script>
</body>
</html>
