<?php
session_start();
include 'config.php';

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin-login.php");
    exit;
}

// Initialize database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$project = null;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $project = $result->fetch_assoc();
    $stmt->close();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $category = $conn->real_escape_string($_POST['category']);
    $client = $conn->real_escape_string($_POST['client']);
    $duration = $conn->real_escape_string($_POST['duration']);
    $technologies = $conn->real_escape_string($_POST['technologies']);

    $stmt = $conn->prepare("UPDATE projects SET title=?, description=?, category=?, client=?, duration=?, technologies=? WHERE id=?");
    $stmt->bind_param("ssssssi", $title, $description, $category, $client, $duration, $technologies, $id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Project updated successfully";
        header("Location: admin-projects.php");
        exit;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin - Edit Project</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 100px auto 40px;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .form-container h1 {
            color: var(--dark);
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 25px;
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            color: var(--text);
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--text);
            transition: 0.3s;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            background: white;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        .form-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn-submit {
            padding: 12px 30px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.4);
        }
        .btn-cancel {
            padding: 12px 30px;
            background: #f8fafc;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn-cancel:hover {
            background: #e2e8f0;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <header class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-code"></i>
                <span>Technova Admin</span>
            </div>
            <nav class="nav-menu">
                <a href="admin-messages-view.php" class="nav-link">Messages</a>
                <a href="admin-projects.php" class="nav-link">Projects</a>
                <span style="color: #666; margin: 0 15px;">User: <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span>
                <form method="POST" action="admin-logout.php" style="display: inline;">
                    <button type="submit" style="padding: 10px 20px; background: #dc3545; color: white; border-radius: 8px; border: none; cursor: pointer; font-weight: 600;">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <div class="form-container">
        <h1><?= $project ? 'Edit Project' : 'Project Not Found' ?></h1>

        <?php if ($project): ?>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $project['id'] ?>">
                <input type="hidden" name="update" value="1">

                <div class="form-group">
                    <label for="title">Project Title *</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($project['title']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" required><?= htmlspecialchars($project['description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <input type="text" id="category" name="category" value="<?= htmlspecialchars($project['category']) ?>" placeholder="e.g., Web Development" required>
                </div>

                <div class="form-group">
                    <label for="client">Client *</label>
                    <input type="text" id="client" name="client" value="<?= htmlspecialchars($project['client']) ?>" placeholder="e.g., Tech Startup" required>
                </div>

                <div class="form-group">
                    <label for="duration">Duration *</label>
                    <input type="text" id="duration" name="duration" value="<?= htmlspecialchars($project['duration']) ?>" placeholder="e.g., 3 months" required>
                </div>

                <div class="form-group">
                    <label for="technologies">Technologies (comma-separated) *</label>
                    <input type="text" id="technologies" name="technologies" value="<?= htmlspecialchars($project['technologies']) ?>" placeholder="e.g., PHP, MySQL, JavaScript" required>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Update Project
                    </button>
                    <a href="admin-projects.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <p>Project not found.</p>
            <a href="admin-projects.php" class="btn-cancel">Back to Projects</a>
        <?php endif; ?>
    </div>

    <script src="script.js"></script>
</body>
</html>
