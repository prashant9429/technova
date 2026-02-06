<?php
/**
 * Contact Form Setup Verification
 * Checks if all components are properly configured
 * Visit: http://localhost/verify-setup.php
 */

// Don't display PHP errors
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Track status
$checks = [];
$all_passed = true;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Form Setup Verification</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 30px;
            border-radius: 12px 12px 0 0;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        header h1 {
            color: #333;
            font-size: 2rem;
            margin-bottom: 10px;
        }

        header p {
            color: #666;
        }

        .checks-container {
            background: white;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .check-item {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            background: #f9f9f9;
            border-left: 4px solid #ddd;
        }

        .check-item.pass {
            background: #f0fdf4;
            border-left-color: #22c55e;
        }

        .check-item.fail {
            background: #fef2f2;
            border-left-color: #ef4444;
        }

        .check-item.warn {
            background: #fffbeb;
            border-left-color: #f59e0b;
        }

        .check-icon {
            font-size: 1.5rem;
            width: 50px;
            text-align: center;
            margin-right: 20px;
        }

        .check-icon.pass {
            color: #22c55e;
        }

        .check-icon.fail {
            color: #ef4444;
        }

        .check-icon.warn {
            color: #f59e0b;
        }

        .check-text h3 {
            margin-bottom: 5px;
            color: #333;
        }

        .check-text p {
            color: #666;
            font-size: 0.9rem;
        }

        .status-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .summary {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .summary.all-pass {
            background: #f0fdf4;
            color: #22c55e;
            border: 2px solid #22c55e;
        }

        .summary.has-fail {
            background: #fef2f2;
            color: #ef4444;
            border: 2px solid #ef4444;
        }

        .summary.has-warn {
            background: #fffbeb;
            color: #f59e0b;
            border: 2px solid #f59e0b;
        }

        footer {
            background: white;
            padding: 20px 30px;
            border-radius: 0 0 12px 12px;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .test-form {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .test-form h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .test-form input, .test-form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
        }

        .test-form button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: opacity 0.3s;
        }

        .test-form button:hover {
            opacity: 0.9;
        }

        code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-check-circle"></i> Setup Verification</h1>
            <p>Checking your contact form configuration...</p>
        </header>

        <div class="checks-container">
            <?php
            // 1. Check if config.php exists
            $config_exists = file_exists('config.php');
            $pass_status = $config_exists ? 'pass' : 'fail';
            $all_passed = $all_passed && $config_exists;
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $config_exists ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>config.php File</h3>
                    <p><?php echo $config_exists ? '✓ Config file found' : '✗ config.php not found. Create it with database credentials.'; ?></p>
                </div>
            </div>

            <?php
            // 2. Check if contact.php exists
            $contact_exists = file_exists('contact.php');
            $pass_status = $contact_exists ? 'pass' : 'fail';
            $all_passed = $all_passed && $contact_exists;
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $contact_exists ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>contact.php File</h3>
                    <p><?php echo $contact_exists ? '✓ Handler file found' : '✗ contact.php not found. Create the form handler.'; ?></p>
                </div>
            </div>

            <?php
            // 3. Check if form-handler.js exists
            $js_exists = file_exists('form-handler.js');
            $pass_status = $js_exists ? 'pass' : 'fail';
            $all_passed = $all_passed && $js_exists;
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $js_exists ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>form-handler.js File</h3>
                    <p><?php echo $js_exists ? '✓ JavaScript validator found' : '✗ form-handler.js not found. Client-side validation will not work.'; ?></p>
                </div>
            </div>

            <?php
            // 4. Check database connection
            if ($config_exists) {
                require_once 'config.php';
                $conn = getDBConnection();
                $db_connected = $conn !== false;
                $all_passed = $all_passed && $db_connected;
            } else {
                $db_connected = false;
            }
            
            $pass_status = $db_connected ? 'pass' : 'fail';
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $db_connected ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>Database Connection</h3>
                    <p><?php 
                        if ($db_connected) {
                            echo '✓ Connected to database';
                            if ($config_exists) {
                                echo ' (' . DB_NAME . ')';
                            }
                        } else {
                            echo '✗ Cannot connect to database. Check credentials in config.php';
                        }
                    ?></p>
                </div>
            </div>

            <?php
            // 5. Check if contacts table exists
            if ($db_connected) {
                $result = $conn->query("SHOW TABLES LIKE 'contacts'");
                $table_exists = $result && $result->num_rows > 0;
                $all_passed = $all_passed && $table_exists;
            } else {
                $table_exists = false;
            }
            
            $pass_status = $table_exists ? 'pass' : 'fail';
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $table_exists ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>Contacts Table</h3>
                    <p><?php 
                        if ($table_exists) {
                            echo '✓ Contacts table exists';
                        } else {
                            echo '✗ Contacts table not found. Run db-setup.sql in phpMyAdmin.';
                        }
                    ?></p>
                </div>
            </div>

            <?php
            // 6. Check logs directory
            $logs_dir = __DIR__ . '/logs';
            $logs_writable = is_writable(__DIR__) || is_dir($logs_dir);
            $pass_status = $logs_writable ? 'pass' : 'warn';
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $logs_writable ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>Logs Directory</h3>
                    <p><?php 
                        if (is_dir($logs_dir)) {
                            echo '✓ Logs directory exists';
                        } else {
                            echo '⚠ Logs directory will be created on first error';
                        }
                    ?></p>
                </div>
            </div>

            <?php
            // 7. Check PHP version
            $php_version = phpversion();
            $php_ok = version_compare($php_version, '7.4.0', '>=');
            $pass_status = $php_ok ? 'pass' : 'warn';
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $php_ok ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>PHP Version</h3>
                    <p><?php echo 'PHP ' . $php_version . ' (' . ($php_ok ? 'Recommended 7.4+' : 'Older version - upgrade recommended') . ')'; ?></p>
                </div>
            </div>

            <?php
            // 8. Check MySQLi extension
            $mysqli_available = extension_loaded('mysqli');
            $pass_status = $mysqli_available ? 'pass' : 'fail';
            $all_passed = $all_passed && $mysqli_available;
            ?>
            <div class="check-item <?php echo $pass_status; ?>">
                <div class="check-icon <?php echo $pass_status; ?>">
                    <i class="fas <?php echo $mysqli_available ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                </div>
                <div class="check-text">
                    <h3>MySQLi Extension</h3>
                    <p><?php echo $mysqli_available ? '✓ MySQLi is installed' : '✗ MySQLi extension not available. Enable it in php.ini'; ?></p>
                </div>
            </div>

            <div class="status-section">
                <div class="summary <?php echo $all_passed ? 'all-pass' : 'has-fail'; ?>">
                    <?php
                    if ($all_passed) {
                        echo '<i class="fas fa-smile"></i> All checks passed! Your form is ready to use.';
                    } else {
                        echo '<i class="fas fa-exclamation-triangle"></i> Some checks failed. See details above.';
                    }
                    ?>
                </div>
            </div>
        </div>

        <?php if ($db_connected): ?>
        <div class="test-form">
            <h3><i class="fas fa-envelope"></i> Test Form Submission</h3>
            <form id="testForm">
                <input type="text" id="testName" placeholder="Your Name" required>
                <input type="email" id="testEmail" placeholder="Your Email" required>
                <input type="text" id="testSubject" placeholder="Subject" required>
                <textarea id="testMessage" placeholder="Message" rows="4" required></textarea>
                <button type="submit">Test Form Submission</button>
                <div id="testResponse" style="margin-top: 15px; padding: 10px; border-radius: 6px; display: none;"></div>
            </form>
        </div>
        <?php endif; ?>

        <footer>
            <p>Contact Form Setup Verification Tool</p>
            <p>Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
        </footer>
    </div>

    <?php if ($db_connected): ?>
    <script>
        document.getElementById('testForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('name', document.getElementById('testName').value);
            formData.append('email', document.getElementById('testEmail').value);
            formData.append('subject', document.getElementById('testSubject').value);
            formData.append('message', document.getElementById('testMessage').value);
            formData.append('terms', true);
            
            fetch('contact.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const responseDiv = document.getElementById('testResponse');
                if (data.success) {
                    responseDiv.style.background = '#f0fdf4';
                    responseDiv.style.border = '1px solid #22c55e';
                    responseDiv.style.color = '#22c55e';
                    responseDiv.innerHTML = '<strong>✓ Success!</strong> Message submitted to database.';
                    document.getElementById('testForm').reset();
                } else {
                    responseDiv.style.background = '#fef2f2';
                    responseDiv.style.border = '1px solid #ef4444';
                    responseDiv.style.color = '#ef4444';
                    responseDiv.innerHTML = '<strong>✗ Error:</strong> ' + data.message;
                }
                responseDiv.style.display = 'block';
            })
            .catch(error => {
                const responseDiv = document.getElementById('testResponse');
                responseDiv.style.background = '#fef2f2';
                responseDiv.style.border = '1px solid #ef4444';
                responseDiv.style.color = '#ef4444';
                responseDiv.innerHTML = '<strong>✗ Error:</strong> ' + error.message;
                responseDiv.style.display = 'block';
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
