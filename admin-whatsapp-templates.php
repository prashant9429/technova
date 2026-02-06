<?php
session_start();

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin-login.php');
    exit;
}

// Check session timeout
$timeout = 30 * 60;
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
    session_destroy();
    header('Location: admin-login.php?message=Session expired. Please login again.');
    exit;
}

$_SESSION['login_time'] = time();

require_once 'config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('Database connection failed');
}

// API: Get templates as JSON
if (isset($_GET['action']) && $_GET['action'] === 'get_templates') {
    header('Content-Type: application/json');
    $result = $conn->query("SELECT id, name, category, message_template FROM whatsapp_templates ORDER BY category, name");
    $templates = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'templates' => $templates]);
    exit;
}


// Handle delete
if (isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM whatsapp_templates WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $_SESSION['message'] = "Template deleted successfully";
    header('Location: admin-whatsapp-templates.php');
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name = htmlspecialchars($_POST['name']);
    $category = htmlspecialchars($_POST['category']);
    $message = $_POST['message'];
    
    if (empty($name) || empty($message)) {
        $error = "Name and message are required";
    } else {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO whatsapp_templates (name, category, message_template) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $category, $message);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Template added successfully";
            } else {
                $error = "Template name already exists";
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['template_id']);
            $stmt = $conn->prepare("UPDATE whatsapp_templates SET name = ?, category = ?, message_template = ? WHERE id = ?");
            $stmt->bind_param('sssi', $name, $category, $message, $id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Template updated successfully";
            } else {
                $error = "Error updating template";
            }
        }
        header('Location: admin-whatsapp-templates.php');
        exit;
    }
}

// Get edit template if requested
$edit_template = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM whatsapp_templates WHERE id = ?");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_template = $stmt->get_result()->fetch_assoc();
}

// Get all templates
$result = $conn->query("SELECT * FROM whatsapp_templates ORDER BY category, name");
$templates = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Templates | Admin Panel</title>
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

        .admin-nav {
            background: white;
            border-bottom: 2px solid #e0e0e0;
            padding: 0;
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

        .admin-nav a {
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
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #0052a3 0%, #003d7a 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 2rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #0052a3;
            color: white;
        }

        .btn-primary:hover {
            background: #003d7a;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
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

        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .template-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-buttons {
            display: flex;
            gap: 10px;
        }

        .templates-list {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .template-item {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background 0.2s;
        }

        .template-item:hover {
            background: #f9f9f9;
        }

        .template-item:last-child {
            border-bottom: none;
        }

        .template-info {
            flex: 1;
        }

        .template-info h3 {
            color: #0052a3;
            margin-bottom: 5px;
        }

        .template-category {
            display: inline-block;
            background: #e7f3ff;
            color: #0052a3;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            margin-right: 10px;
        }

        .template-preview {
            color: #666;
            font-size: 13px;
            margin-top: 8px;
            line-height: 1.4;
            max-width: 500px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: pre-wrap;
        }

        .template-actions {
            display: flex;
            gap: 10px;
        }

        .template-actions a,
        .template-actions button {
            padding: 8px 15px;
            font-size: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            background: #0052a3;
            color: white;
            transition: all 0.2s;
        }

        .template-actions a:hover {
            background: #003d7a;
        }

        .template-actions .btn-danger {
            background: #dc3545;
        }

        .template-actions .btn-danger:hover {
            background: #c82333;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }

        .no-templates {
            padding: 40px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
    <!-- Admin Navigation -->
    <div class="admin-nav">
        <div class="admin-nav-menu">
            <a href="admin-messages-view.php">
                <i class="fas fa-envelope"></i> Messages
            </a>
            <a href="admin-projects.php">
                <i class="fas fa-briefcase"></i> Projects
            </a>
            <a href="admin-whatsapp-templates.php" class="active">
                <i class="fab fa-whatsapp"></i> WhatsApp Templates
            </a>
        </div>
    </div>

    <div class="container">
        <div class="header">
            <div>
                <h1><i class="fab fa-whatsapp"></i> WhatsApp Templates</h1>
                <p>Manage message templates for customer communication</p>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Add/Edit Template Form -->
        <div class="template-form">
            <h2><?php echo $edit_template ? 'Edit Template' : 'Add New Template'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_template ? 'edit' : 'add'; ?>">
                <?php if ($edit_template): ?>
                    <input type="hidden" name="template_id" value="<?php echo $edit_template['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Template Name *</label>
                    <input type="text" id="name" name="name" value="<?php echo $edit_template ? htmlspecialchars($edit_template['name']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">Select Category</option>
                        <option value="follow-up" <?php echo ($edit_template && $edit_template['category'] === 'follow-up') ? 'selected' : ''; ?>>Follow-up</option>
                        <option value="offer" <?php echo ($edit_template && $edit_template['category'] === 'offer') ? 'selected' : ''; ?>>Offer</option>
                        <option value="proposal" <?php echo ($edit_template && $edit_template['category'] === 'proposal') ? 'selected' : ''; ?>>Proposal</option>
                        <option value="meeting" <?php echo ($edit_template && $edit_template['category'] === 'meeting') ? 'selected' : ''; ?>>Meeting</option>
                        <option value="update" <?php echo ($edit_template && $edit_template['category'] === 'update') ? 'selected' : ''; ?>>Update</option>
                        <option value="support" <?php echo ($edit_template && $edit_template['category'] === 'support') ? 'selected' : ''; ?>>Support</option>
                        <option value="billing" <?php echo ($edit_template && $edit_template['category'] === 'billing') ? 'selected' : ''; ?>>Billing</option>
                        <option value="closing" <?php echo ($edit_template && $edit_template['category'] === 'closing') ? 'selected' : ''; ?>>Closing</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="message">Message Template *</label>
                    <textarea id="message" name="message" required><?php echo $edit_template ? htmlspecialchars($edit_template['message_template']) : ''; ?></textarea>
                    <small style="color: #666; display: block; margin-top: 5px;">💡 Tip: Use variable placeholders like {name} or {company} for dynamic content</small>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> <?php echo $edit_template ? 'Update Template' : 'Add Template'; ?>
                    </button>
                    <?php if ($edit_template): ?>
                        <a href="admin-whatsapp-templates.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Templates List -->
        <div class="templates-list">
            <div style="background: #f9f9f9; padding: 15px; font-weight: 600; border-bottom: 2px solid #ddd;">
                <i class="fas fa-list"></i> All Templates (<?php echo count($templates); ?>)
            </div>

            <?php if (empty($templates)): ?>
                <div class="no-templates">
                    <i class="fas fa-inbox"></i>
                    <p>No templates yet. Create your first one!</p>
                </div>
            <?php else: ?>
                <?php foreach ($templates as $template): ?>
                    <div class="template-item">
                        <div class="template-info">
                            <h3><?php echo htmlspecialchars($template['name']); ?></h3>
                            <?php if ($template['category']): ?>
                                <span class="template-category"><?php echo htmlspecialchars($template['category']); ?></span>
                            <?php endif; ?>
                            <div class="template-preview"><?php echo htmlspecialchars($template['message_template']); ?></div>
                        </div>
                        <div class="template-actions">
                            <a href="?edit=<?php echo $template['id']; ?>">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this template?');">
                                <input type="hidden" name="delete_id" value="<?php echo $template['id']; ?>">
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
