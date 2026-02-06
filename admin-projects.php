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

// Handle delete
if (isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['message'] = "Project deleted successfully";
}

// Fetch all projects
$stmt = $conn->prepare("SELECT id, title, description, category, client, duration, technologies FROM projects ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
$projects = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin - Manage Projects</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 100px auto 40px;
            padding: 20px;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .admin-header h1 {
            color: var(--dark);
            margin: 0;
        }
        .admin-header .btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .admin-header .btn:hover {
            transform: translateY(-2px);
        }
        .message {
            padding: 15px;
            background: #d4edda;
            color: #155724;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .projects-table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .projects-table thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        .projects-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        .projects-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #666;
        }
        .projects-table tbody tr:hover {
            background: #f8f9fa;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .action-buttons a, .action-buttons button {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
        }
        .edit-btn {
            background: #0052a3;
            color: white;
        }
        .edit-btn:hover {
            background: #003d7a;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        .delete-btn:hover {
            background: #c82333;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
        }
        .empty-state i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 20px;
        }
        .logout-btn {
            padding: 10px 20px;
            background: #dc3545;
            color: white;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }
        .logout-btn:hover {
            background: #c82333;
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
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <div class="admin-container">
        <div class="admin-header">
            <h1>Manage Projects</h1>
            <a href="admin-add-project.php" class="btn">
                <i class="fas fa-plus"></i> Add New Project
            </a>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="message">
                <?= htmlspecialchars($_SESSION['message']) ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if (count($projects) > 0): ?>
            <table class="projects-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Client</th>
                        <th>Duration</th>
                        <th>Technologies</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($project['title']) ?></strong></td>
                            <td><?= htmlspecialchars($project['category']) ?></td>
                            <td><?= htmlspecialchars($project['client']) ?></td>
                            <td><?= htmlspecialchars($project['duration']) ?></td>
                            <td>
                                <small>
                                    <?php 
                                    $techs = explode(',', $project['technologies']);
                                    echo htmlspecialchars(implode(', ', array_slice($techs, 0, 2)));
                                    if (count($techs) > 2) echo "...";
                                    ?>
                                </small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin-edit-project.php?id=<?= $project['id'] ?>" class="edit-btn">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this project?');">
                                        <input type="hidden" name="delete_id" value="<?= $project['id'] ?>">
                                        <button type="submit" class="delete-btn">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-briefcase"></i>
                <h3>No Projects Found</h3>
                <p>Start by adding your first project</p>
                <a href="admin-add-project.php" class="btn" style="margin-top: 20px; justify-content: center;">
                    <i class="fas fa-plus"></i> Add New Project
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="script.js"></script>
</body>
</html>
