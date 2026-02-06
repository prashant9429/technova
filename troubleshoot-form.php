<?php
/**
 * Contact Form Troubleshooting - Live Website Diagnosis
 * Use this script to diagnose form submission issues
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

$diagnostics = [];
$errors = [];

// 1. Check PHP version
$diagnostics['php_version'] = phpversion();

// 2. Check if contact.php exists
$diagnostics['contact_php_exists'] = file_exists('contact.php');
if (!file_exists('contact.php')) {
    $errors[] = 'contact.php not found in ' . __DIR__;
}

// 3. Check if form-handler.js exists
$diagnostics['form_handler_js_exists'] = file_exists('form-handler.js');

// 4. Check database connection
require_once 'config.php';
$conn = @getDBConnection();
$diagnostics['database_connected'] = ($conn !== false);

if (!$conn) {
    $errors[] = 'Database connection failed';
} else {
    // Check if contacts table exists
    $table_check = @$conn->query("SELECT 1 FROM contacts LIMIT 1");
    $diagnostics['contacts_table_exists'] = ($table_check !== false);
    
    if ($table_check === false) {
        $errors[] = 'Contacts table not found or not accessible';
    }
    
    $conn->close();
}

// 5. Check PHP mail function
$diagnostics['mail_function_available'] = function_exists('mail');

// 6. Check write permissions
$diagnostics['logs_writable'] = is_writable('logs');
if (!is_writable('logs')) {
    $errors[] = 'logs/ directory is not writable';
}

// 7. Get server info
$diagnostics['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$diagnostics['request_method'] = $_SERVER['REQUEST_METHOD'];
$diagnostics['current_url'] = $_SERVER['REQUEST_URI'] ?? 'Unknown';
$diagnostics['remote_addr'] = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

// 8. Check POST data if form was submitted
$diagnostics['has_post_data'] = ($_SERVER['REQUEST_METHOD'] === 'POST');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Form Troubleshooting</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0052a3;
            border-bottom: 2px solid #0052a3;
            padding-bottom: 10px;
        }
        h2 {
            color: #333;
            margin-top: 20px;
        }
        .diagnostic-section {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .status {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-left: 4px solid #ccc;
        }
        .status.success {
            border-left-color: #27ae60;
            background: #e8f5e9;
        }
        .status.error {
            border-left-color: #e74c3c;
            background: #fadbd8;
        }
        .status.warning {
            border-left-color: #f39c12;
            background: #fef5e7;
        }
        .label {
            font-weight: bold;
            min-width: 200px;
        }
        .value {
            color: #666;
        }
        .error-list {
            background: #fadbd8;
            border: 1px solid #e74c3c;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
        .error-list h3 {
            color: #c0392b;
            margin-top: 0;
        }
        .error-list ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .error-list li {
            color: #721c24;
            margin: 5px 0;
        }
        .success-message {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
            color: #155724;
        }
        .test-form {
            background: #e3f2fd;
            border: 1px solid #0052a3;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
        .test-form h3 {
            margin-top: 0;
            color: #0052a3;
        }
        button {
            background: #0052a3;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
        }
        button:hover {
            background: #003d7a;
        }
        code {
            background: #f0f0f0;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Contact Form Troubleshooting Diagnostic</h1>
        
        <p><strong>Purpose:</strong> Diagnose why the contact form cannot submit on your live website.</p>
        
        <?php if (count($errors) > 0): ?>
            <div class="error-list">
                <h3>⚠️ Issues Found:</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p><strong>Action Required:</strong> Please fix the issues listed above and try again.</p>
            </div>
        <?php else: ?>
            <div class="success-message">
                ✓ No critical issues detected. Your form setup appears to be correct!
            </div>
        <?php endif; ?>

        <div class="diagnostic-section">
            <h2>System Diagnostics</h2>
            
            <div class="status success">
                <span class="label">PHP Version:</span>
                <span class="value"><?php echo htmlspecialchars($diagnostics['php_version']); ?></span>
            </div>
            
            <div class="status <?php echo $diagnostics['contact_php_exists'] ? 'success' : 'error'; ?>">
                <span class="label">contact.php File:</span>
                <span class="value"><?php echo $diagnostics['contact_php_exists'] ? '✓ Found' : '✗ Not Found'; ?></span>
            </div>
            
            <div class="status <?php echo $diagnostics['form_handler_js_exists'] ? 'success' : 'error'; ?>">
                <span class="label">form-handler.js File:</span>
                <span class="value"><?php echo $diagnostics['form_handler_js_exists'] ? '✓ Found' : '✗ Not Found'; ?></span>
            </div>
            
            <div class="status <?php echo $diagnostics['database_connected'] ? 'success' : 'error'; ?>">
                <span class="label">Database Connection:</span>
                <span class="value"><?php echo $diagnostics['database_connected'] ? '✓ Connected' : '✗ Failed'; ?></span>
            </div>
            
            <?php if ($diagnostics['database_connected']): ?>
                <div class="status <?php echo $diagnostics['contacts_table_exists'] ? 'success' : 'error'; ?>">
                    <span class="label">Contacts Table:</span>
                    <span class="value"><?php echo $diagnostics['contacts_table_exists'] ? '✓ Exists' : '✗ Not Found'; ?></span>
                </div>
            <?php endif; ?>
            
            <div class="status <?php echo $diagnostics['mail_function_available'] ? 'success' : 'warning'; ?>">
                <span class="label">Mail Function:</span>
                <span class="value"><?php echo $diagnostics['mail_function_available'] ? '✓ Available' : '⚠ Not Available'; ?></span>
            </div>
            
            <div class="status <?php echo $diagnostics['logs_writable'] ? 'success' : 'warning'; ?>">
                <span class="label">logs/ Directory Writable:</span>
                <span class="value"><?php echo $diagnostics['logs_writable'] ? '✓ Yes' : '✗ No'; ?></span>
            </div>
            
            <div class="status success">
                <span class="label">Server Software:</span>
                <span class="value"><?php echo htmlspecialchars($diagnostics['server_software']); ?></span>
            </div>
            
            <div class="status success">
                <span class="label">Request Method:</span>
                <span class="value"><?php echo $diagnostics['request_method']; ?></span>
            </div>
        </div>

        <div class="diagnostic-section">
            <h2>Common Issues & Solutions</h2>
            
            <h3>1. Form Path Issues</h3>
            <p><strong>Issue:</strong> Form cannot find contact.php</p>
            <p><strong>Solution:</strong> The form-handler.js now automatically detects the correct path. This should work on live websites in different folder structures.</p>
            
            <h3>2. Database Connection</h3>
            <p><strong>Issue:</strong> Database connection failed on live server</p>
            <p><strong>Solutions:</strong></p>
            <ul>
                <li>Check <code>config.php</code> has correct database credentials for your live server</li>
                <li>Verify database exists on your hosting provider</li>
                <li>Ensure database user has correct permissions</li>
                <li>Check if your hosting has MySQL/MariaDB running</li>
            </ul>
            
            <h3>3. Contact Table Missing</h3>
            <p><strong>Issue:</strong> contacts table doesn't exist</p>
            <p><strong>Solution:</strong> Run the SQL from <code>db-setup.sql</code> in phpMyAdmin on your live server</p>
            
            <h3>4. Form Not Submitting (No Error)</h3>
            <p><strong>Issue:</strong> Form submits but nothing happens</p>
            <p><strong>Solutions:</strong></p>
            <ul>
                <li>Open browser console (F12) and check for JavaScript errors</li>
                <li>Check Network tab to see if request reaches contact.php</li>
                <li>Check if response is JSON (not HTML error page)</li>
                <li>Verify CORS headers are not blocked</li>
            </ul>
            
            <h3>5. Email Not Sending</h3>
            <p><strong>Issue:</strong> Form submits but emails don't arrive</p>
            <p><strong>Solutions:</strong></p>
            <ul>
                <li>Check PHP mail() is configured on your server</li>
                <li>Update admin email in <code>config.php</code></li>
                <li>Check spam folder</li>
                <li>Some hosting requires SMTP configuration</li>
            </ul>
        </div>

        <div class="test-form">
            <h2>🧪 Test Form Submission</h2>
            <p>Click the button below to test a form submission:</p>
            
            <form id="testForm">
                <label for="testEmail">Email:</label><br>
                <input type="email" id="testEmail" name="email" value="test@example.com" required><br><br>
                
                <label for="testMessage">Message:</label><br>
                <textarea id="testMessage" name="message" required>This is a test message from the troubleshooting page.</textarea><br><br>
                
                <button type="submit">Send Test Message</button>
            </form>
            
            <div id="testResult" style="margin-top: 15px;"></div>
        </div>

        <div class="diagnostic-section">
            <h2>Debugging Tips</h2>
            
            <h3>1. Check Browser Console</h3>
            <ul>
                <li>Press F12 to open Developer Tools</li>
                <li>Go to Console tab</li>
                <li>Try submitting the form</li>
                <li>Look for JavaScript errors in red</li>
                <li>Check the Network tab to see requests</li>
            </ul>
            
            <h3>2. Check PHP Error Logs</h3>
            <ul>
                <li>Contact your hosting provider for PHP error logs location</li>
                <li>Look for errors related to database or mail</li>
                <li>Check contact.php is being accessed</li>
            </ul>
            
            <h3>3. Verify Form Action Path</h3>
            <ul>
                <li>The form now automatically detects the correct path</li>
                <li>It checks if project is in /technova/ folder</li>
                <li>Falls back to relative path if needed</li>
            </ul>
            
            <h3>4. Test Database Directly</h3>
            <ul>
                <li>Use phpMyAdmin to verify database works</li>
                <li>Insert test record manually</li>
                <li>Check database credentials match config.php</li>
            </ul>
        </div>

        <div class="diagnostic-section">
            <h2>Next Steps</h2>
            <ol>
                <li><strong>Review the diagnostics above</strong> - Check for red/warning indicators</li>
                <li><strong>Fix any issues found</strong> - Use the solutions provided</li>
                <li><strong>Test the form</strong> - Use the test form above or contactus.html</li>
                <li><strong>Check browser console</strong> - Open F12 and look for errors</li>
                <li><strong>Review PHP logs</strong> - Check your hosting control panel</li>
                <li><strong>Contact hosting support</strong> - If issues persist</li>
            </ol>
        </div>
    </div>

    <script>
        // Test form submission
        document.getElementById('testForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const resultDiv = document.getElementById('testResult');
            resultDiv.innerHTML = '<p><em>Sending test message...</em></p>';
            
            const formData = new FormData(this);
            
            // Try different possible paths
            const paths = [
                '/technova/contact.php',
                'contact.php',
                '../contact.php'
            ];
            
            let attemptCount = 0;
            const tryNextPath = () => {
                if (attemptCount >= paths.length) {
                    resultDiv.innerHTML = '<p style="color: red;"><strong>Error:</strong> Could not reach contact.php at any expected path. Check your file structure.</p>';
                    return;
                }
                
                const path = paths[attemptCount];
                console.log('Trying path:', path);
                
                fetch(path, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success || data.message) {
                        resultDiv.innerHTML = '<p style="color: green;"><strong>✓ Success!</strong> Form handler is working correctly at: <code>' + path + '</code><br>Message: ' + data.message + '</p>';
                    } else {
                        resultDiv.innerHTML = '<p style="color: orange;"><strong>⚠ Partial Success</strong> Server responded but with error: ' + (data.message || 'Unknown error') + '</p>';
                    }
                })
                .catch(error => {
                    attemptCount++;
                    if (attemptCount < paths.length) {
                        tryNextPath();
                    } else {
                        resultDiv.innerHTML = '<p style="color: red;"><strong>Error:</strong> ' + error.message + '</p>';
                    }
                });
            };
            
            tryNextPath();
        });
    </script>
</body>
</html>
