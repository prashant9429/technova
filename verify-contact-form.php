<?php
/**
 * Contact Form Setup Verification Script
 * Tests database connection and form functionality
 */

// Set up error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include configuration
require_once 'config.php';

$results = [
    'database_connection' => false,
    'contacts_table' => false,
    'form_files' => [],
    'config_settings' => [],
    'errors' => []
];

// Test 1: Database Connection
echo "<h2>1. Testing Database Connection...</h2>";
$conn = getDBConnection();
if ($conn) {
    echo "<p style='color: green;'><strong>✓ Database Connection:</strong> SUCCESS</p>";
    echo "<p>Host: " . DB_HOST . "</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
    $results['database_connection'] = true;
} else {
    echo "<p style='color: red;'><strong>✗ Database Connection:</strong> FAILED</p>";
    echo "<p>Error: " . mysqli_connect_error() . "</p>";
    $results['errors'][] = 'Database connection failed: ' . mysqli_connect_error();
}

// Test 2: Check if contacts table exists
echo "<h2>2. Checking Contacts Table...</h2>";
if ($conn) {
    $table_check = $conn->query("SHOW TABLES LIKE 'contacts'");
    if ($table_check && $table_check->num_rows > 0) {
        echo "<p style='color: green;'><strong>✓ Contacts Table:</strong> EXISTS</p>";
        
        // Get table structure
        $columns = $conn->query("DESCRIBE contacts");
        echo "<h3>Table Structure:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th style='padding: 10px;'>Field</th><th style='padding: 10px;'>Type</th><th style='padding: 10px;'>Null</th><th style='padding: 10px;'>Key</th></tr>";
        while ($col = $columns->fetch_assoc()) {
            echo "<tr>";
            echo "<td style='padding: 10px;'>" . $col['Field'] . "</td>";
            echo "<td style='padding: 10px;'>" . $col['Type'] . "</td>";
            echo "<td style='padding: 10px;'>" . $col['Null'] . "</td>";
            echo "<td style='padding: 10px;'>" . ($col['Key'] ?: '-') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $results['contacts_table'] = true;
    } else {
        echo "<p style='color: red;'><strong>✗ Contacts Table:</strong> NOT FOUND</p>";
        echo "<p>You need to create the table. Run the SQL in db-setup.sql</p>";
        $results['errors'][] = 'Contacts table not found';
    }
}

// Test 3: Check form files
echo "<h2>3. Checking Required Files...</h2>";
$required_files = [
    'contactus.html' => 'Contact form page',
    'contact.php' => 'Form handler backend',
    'form-handler.js' => 'Form validation JavaScript',
    'config.php' => 'Database configuration',
    'admin-messages-view.php' => 'Admin panel'
];

foreach ($required_files as $file => $description) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "<p style='color: green;'><strong>✓</strong> $file <em>($description)</em></p>";
        $results['form_files'][$file] = true;
    } else {
        echo "<p style='color: red;'><strong>✗</strong> $file <em>($description)</em> - NOT FOUND</p>";
        $results['form_files'][$file] = false;
        $results['errors'][] = "File not found: $file";
    }
}

// Test 4: Check PHP mail function
echo "<h2>4. Checking PHP Mail Configuration...</h2>";
if (function_exists('mail')) {
    echo "<p style='color: green;'><strong>✓ Mail Function:</strong> AVAILABLE</p>";
    
    // Check sendmail_path or SMTP configuration
    $sendmail = ini_get('sendmail_path');
    $smtp = ini_get('SMTP');
    
    if ($sendmail) {
        echo "<p>Sendmail Path: <code>" . htmlspecialchars($sendmail) . "</code></p>";
    }
    if ($smtp) {
        echo "<p>SMTP Server: <code>" . htmlspecialchars($smtp) . "</code></p>";
    }
} else {
    echo "<p style='color: orange;'><strong>⚠ Mail Function:</strong> NOT AVAILABLE</p>";
    echo "<p>Confirmation emails won't be sent. Contact your hosting provider.</p>";
    $results['errors'][] = 'Mail function not available';
}

// Test 5: Check PHP version
echo "<h2>5. Checking PHP Version...</h2>";
$php_version = phpversion();
echo "<p>PHP Version: <strong>" . htmlspecialchars($php_version) . "</strong></p>";
if (version_compare($php_version, '7.0.0') >= 0) {
    echo "<p style='color: green;'><strong>✓</strong> PHP version is compatible</p>";
} else {
    echo "<p style='color: red;'><strong>✗</strong> PHP version is too old (requires 7.0 or higher)</p>";
    $results['errors'][] = 'PHP version too old';
}

// Test 6: Test form submission
echo "<h2>6. Form Submission Test</h2>";
if ($results['database_connection'] && $results['contacts_table']) {
    echo "<p style='color: blue;'>You can test the form by submitting at: <a href='contactus.html' target='_blank'>contactus.html</a></p>";
    
    // Check if we can insert test data
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_form'])) {
        echo "<h3>Running Test Insertion...</h3>";
        
        $test_data = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '1234567890',
            'subject' => 'Test Message',
            'service' => 'Web Development',
            'message' => 'This is a test message from the verification script.',
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'new'
        ];
        
        $stmt = $conn->prepare("INSERT INTO contacts (name, email, phone, subject, service, message, ip_address, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param('sssssssss', $test_data['name'], $test_data['email'], $test_data['phone'], $test_data['subject'], $test_data['service'], $test_data['message'], $test_data['ip_address'], $test_data['created_at'], $test_data['status']);
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'><strong>✓ Test insertion successful!</strong></p>";
                echo "<p>Test message ID: " . $stmt->insert_id . "</p>";
                echo "<p><a href='admin-messages-view.php' target='_blank'>View in Admin Panel</a></p>";
            } else {
                echo "<p style='color: red;'><strong>✗ Test insertion failed:</strong> " . $stmt->error . "</p>";
                $results['errors'][] = 'Test insertion failed: ' . $stmt->error;
            }
            
            $stmt->close();
        } else {
            echo "<p style='color: red;'><strong>✗ Database error:</strong> " . $conn->error . "</p>";
            $results['errors'][] = 'Database prepare error: ' . $conn->error;
        }
    }
} else {
    echo "<p style='color: orange;'><strong>⚠</strong> Database not connected. Fix database connection first.</p>";
}

// Summary
echo "<h2 style='border-top: 2px solid #ccc; padding-top: 20px;'>Summary</h2>";
echo "<table style='border: 1px solid #ccc; border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #f0f0f0;'><th style='padding: 10px; text-align: left;'>Check</th><th style='padding: 10px; text-align: left;'>Status</th></tr>";
echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ccc;'>Database Connection</td><td style='padding: 10px; border-bottom: 1px solid #ccc;'><strong style='color: " . ($results['database_connection'] ? 'green' : 'red') . ";'>" . ($results['database_connection'] ? '✓ PASS' : '✗ FAIL') . "</strong></td></tr>";
echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ccc;'>Contacts Table</td><td style='padding: 10px; border-bottom: 1px solid #ccc;'><strong style='color: " . ($results['contacts_table'] ? 'green' : 'red') . ";'>" . ($results['contacts_table'] ? '✓ PASS' : '✗ FAIL') . "</strong></td></tr>";
echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ccc;'>All Required Files</td><td style='padding: 10px; border-bottom: 1px solid #ccc;'><strong style='color: " . (!in_array(false, $results['form_files']) ? 'green' : 'red') . ";'>" . (!in_array(false, $results['form_files']) ? '✓ PASS' : '✗ FAIL') . "</strong></td></tr>";
echo "</table>";

if (count($results['errors']) === 0) {
    echo "<h3 style='color: green;'>✓ All checks passed! System is ready to use.</h3>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li>Visit <a href='contactus.html' target='_blank'>Contact Page</a> to test the form</li>";
    echo "<li>Submit a test message</li>";
    echo "<li>Check <a href='admin-messages-view.php' target='_blank'>Admin Panel</a> to verify message storage</li>";
    echo "</ul>";
} else {
    echo "<h3 style='color: red;'>✗ Found " . count($results['errors']) . " issue(s):</h3>";
    echo "<ul>";
    foreach ($results['errors'] as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul>";
}

// Allow test submission
if ($results['database_connection'] && $results['contacts_table']) {
    echo "<h2 style='border-top: 2px solid #ccc; padding-top: 20px;'>Test Data Insertion</h2>";
    echo "<form method='POST'>";
    echo "<p>Click the button below to insert a test message into the database:</p>";
    echo "<input type='hidden' name='test_form' value='1'>";
    echo "<button type='submit' style='padding: 10px 20px; background: #0052a3; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;'>Insert Test Message</button>";
    echo "</form>";
}

// Close database connection
if ($conn) {
    $conn->close();
}

// Add styling
echo "<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        background-color: #f5f5f5;
        line-height: 1.6;
    }
    h2 {
        color: #0052a3;
        margin-top: 30px;
    }
    h3 {
        color: #333;
        margin-top: 20px;
    }
    p {
        margin: 10px 0;
    }
    a {
        color: #0052a3;
        text-decoration: none;
    }
    a:hover {
        text-decoration: underline;
    }
    code {
        background: #f0f0f0;
        padding: 5px;
        border-radius: 3px;
        font-family: monospace;
    }
</style>";
?>
