<?php
/**
 * Admin Setup - Create Initial Admin User
 * Run this once to create the first admin user
 * DELETE this file after creating the first admin user for security
 */

require_once 'config.php';

$message = '';
$error = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validation
    if (empty($username) || strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($password) || strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Create database connection
        $conn = getDBConnection();
        
        if (!$conn) {
            $error = 'Database connection failed.';
        } else {
            // Check if user already exists
            $stmt = $conn->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
            $stmt->bind_param('ss', $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'Username or email already exists in the system.';
                $stmt->close();
            } else {
                $stmt->close();
                
                // Hash the password
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert new admin user
                $stmt = $conn->prepare(
                    "INSERT INTO admin_users (username, email, password_hash, role, is_active) 
                     VALUES (?, ?, ?, 'admin', 1)"
                );
                
                if (!$stmt) {
                    $error = 'Database error: ' . $conn->error;
                } else {
                    $role = 'admin';
                    $stmt->bind_param('sss', $username, $email, $password_hash);
                    
                    if ($stmt->execute()) {
                        $success = true;
                        $message = "✅ Admin user '{$username}' created successfully! ";
                        $message .= "You can now login at <a href='admin-login.php'>admin-login.php</a>";
                    } else {
                        $error = 'Failed to create admin user: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// Check if any admin users exist
$conn = getDBConnection();
$adminCount = 0;
if ($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM admin_users");
    if ($result) {
        $row = $result->fetch_assoc();
        $adminCount = $row['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - TechNova</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a192f 0%, #1e3a5f 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .setup-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 500px;
            padding: 40px;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .setup-header h1 {
            color: #0a192f;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .setup-header p {
            color: #666;
            font-size: 14px;
        }

        .warning-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            color: #856404;
            font-size: 14px;
            line-height: 1.6;
        }

        .info-box {
            background: #e7f3ff;
            border: 2px solid #2196F3;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            color: #004085;
            font-size: 14px;
            line-height: 1.6;
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
            font-size: 14px;
        }

        .success-message {
            background: #efe;
            color: #3c3;
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #3c3;
            font-size: 14px;
        }

        .success-message a {
            color: #3c3;
            text-decoration: underline;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0a192f;
        }

        .form-group input::placeholder {
            color: #999;
        }

        .setup-button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #0a192f 0%, #1e3a5f 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .setup-button:hover {
            transform: translateY(-2px);
        }

        .setup-button:active {
            transform: translateY(0);
        }

        .setup-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .existing-admins {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            text-align: center;
            color: #666;
            font-size: 14px;
        }

        .setup-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #999;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .back-button {
            flex: 1;
            padding: 12px;
            background: #e0e0e0;
            color: #333;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }

        .back-button:hover {
            background: #d0d0d0;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <h1>🔐 Admin Setup</h1>
            <p>Create Your First Administrator Account</p>
        </div>

        <!-- Warning Message -->
        <div class="warning-box">
            <strong>⚠️ Important Security Warning:</strong> This setup file should be deleted after creating your first admin user. Anyone with access to this file can create admin accounts!
        </div>

        <!-- Existing Admins Info -->
        <?php if ($adminCount > 0): ?>
            <div class="info-box">
                <strong>ℹ️ Admin Accounts Found:</strong> There are currently <strong><?php echo $adminCount; ?></strong> admin user(s) in the system. You can still create additional admin accounts using this form, but remember to delete this file afterward.
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Success Message -->
        <?php if ($success && !empty($message)): ?>
            <div class="success-message">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Setup Form -->
        <?php if (!$success): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Admin Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="e.g., admin"
                        required
                        minlength="3"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                    >
                    <small style="color: #666; display: block; margin-top: 5px;">Must be at least 3 characters</small>
                </div>

                <div class="form-group">
                    <label for="email">Admin Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="e.g., admin@technova.com"
                        required
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter a strong password"
                        required
                        minlength="6"
                    >
                    <small style="color: #666; display: block; margin-top: 5px;">Must be at least 6 characters</small>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirm Password</label>
                    <input 
                        type="password" 
                        id="password_confirm" 
                        name="password_confirm" 
                        placeholder="Confirm your password"
                        required
                        minlength="6"
                    >
                </div>

                <button type="submit" class="setup-button">Create Admin User</button>
            </form>
        <?php else: ?>
            <div class="info-box">
                Admin user created successfully! You can now proceed to login.
            </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="index.html" class="back-button">← Back to Website</a>
            <a href="admin-login.php" class="back-button">Login →</a>
        </div>

        <div class="existing-admins">
            <p><strong>Remember:</strong> After setting up your admin account, delete this <code>admin-setup.php</code> file for security!</p>
        </div>

        <div class="setup-footer">
            <p>TechNova IT Solutions © 2024-2026</p>
        </div>
    </div>
</body>
</html>
