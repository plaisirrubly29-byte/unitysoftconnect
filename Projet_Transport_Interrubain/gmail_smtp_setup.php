<?php
/**
 * Gmail SMTP Configuration Guide and Test Script
 * 
 * This script will help you configure Gmail SMTP for your TransInter system
 */

echo "<h1>📧 Gmail SMTP Configuration Guide</h1>";

// Check if PHPMailer is available
$phpmailerAvailable = class_exists('PHPMailer\PHPMailer\PHPMailer');
echo "<h2>1. System Check</h2>";
echo "<p>PHPMailer available: " . ($phpmailerAvailable ? "✅ Yes" : "❌ No") . "</p>";

if (!$phpmailerAvailable) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;'>";
    echo "<h3>📦 Installation Required</h3>";
    echo "<p>To use Gmail SMTP, you need to install PHPMailer via Composer:</p>";
    echo "<pre>composer require phpmailer/phpmailer</pre>";
    echo "<p>Or download it manually and place it in your vendor directory.</p>";
    echo "</div>";
}

echo "<h2>2. Gmail Account Setup</h2>";
echo "<ol>";
echo "<li><strong>Enable 2-Factor Authentication:</strong>";
echo "<ul>";
echo "<li>Go to <a href='https://myaccount.google.com/' target='_blank'>Google Account Settings</a></li>";
echo "<li>Navigate to Security → 2-Step Verification</li>";
echo "<li>Turn on 2-Step Verification</li>";
echo "</ul></li>";

echo "<li><strong>Generate App Password:</strong>";
echo "<ul>";
echo "<li>In Security settings, find 'App passwords'</li>";
echo "<li>Select 'Mail' as the app</li>";
echo "<li>Generate the password</li>";
echo "<li><strong>Save this 16-character password</strong> (no spaces)</li>";
echo "</ul></li>";
echo "</ol>";

echo "<h2>3. Configuration Steps</h2>";
echo "<p>Edit the file: <code>app/core/ProductionEmailSenderWithSMTP.php</code></p>";

echo "<h3>Replace these lines (around line 37-38):</h3>";
echo "<pre>";
echo "// Current placeholder configuration:
'username' => 'YOUR_GMAIL_ADDRESS@gmail.com',
'password' => 'YOUR_APP_PASSWORD',

// Replace with your actual credentials:
'username' => 'your.email@gmail.com',           // Your Gmail address
'password' => 'xxxx xxxx xxxx xxxx',            // Your 16-character app password
</pre>";

echo "<h2>4. Test Configuration</h2>";
echo "<form method='post'>";
echo "<input type='email' name='test_email' placeholder='Enter test email address' required style='padding: 10px; width: 300px; margin-right: 10px;'>";
echo "<button type='submit' name='test_gmail' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px;'>Test Gmail SMTP</button>";
echo "</form>";

// Handle test submission
if (isset($_POST['test_gmail']) && !empty($_POST['test_email'])) {
    $testEmail = trim($_POST['test_email']);
    
    echo "<h3>Testing Gmail SMTP...</h3>";
    
    // Check if configuration is still using placeholders
    $configFile = __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
    if (file_exists($configFile)) {
        $configContent = file_get_contents($configFile);
        
        if (strpos($configContent, 'YOUR_GMAIL_ADDRESS') !== false || 
            strpos($configContent, 'YOUR_APP_PASSWORD') !== false) {
            
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
            echo "<h4>❌ Configuration Incomplete</h4>";
            echo "<p>You still have placeholder values in the configuration file.</p>";
            echo "<p>Please update the Gmail username and password in <code>ProductionEmailSenderWithSMTP.php</code></p>";
            echo "</div>";
        } else {
            echo "<p>✅ Configuration appears to be set up correctly.</p>";
            echo "<p>Testing with email: <strong>$testEmail</strong></p>";
            
            // Try to send test email
            require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
            
            $testSubject = "Gmail SMTP Test - " . date('Y-m-d H:i:s');
            $testBody = "
            <html>
            <body>
                <h2>✅ Gmail SMTP Test Successful!</h2>
                <p>This email confirms that your Gmail SMTP configuration is working correctly.</p>
                <p><strong>Test Details:</strong></p>
                <ul>
                    <li>Date: " . date('Y-m-d H:i:s') . "</li>
                    <li>Server: " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "</li>
                    <li>Recipient: $testEmail</li>
                </ul>
                <hr>
                <p>Congratulations! Your email system is now properly configured.</p>
                <p>TransInter Team</p>
            </body>
            </html>";
            
            try {
                $result = ProductionEmailSenderWithSMTP::sendEmailWithSMTP($testEmail, $testSubject, $testBody);
                
                if ($result) {
                    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
                    echo "<h4>✅ Success!</h4>";
                    echo "<p>Email sent successfully to <strong>$testEmail</strong></p>";
                    echo "<p>Check your inbox (and spam folder) for the test message.</p>";
                    echo "</div>";
                } else {
                    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
                    echo "<h4>❌ Failed</h4>";
                    echo "<p>Could not send email. Possible issues:</p>";
                    echo "<ul>";
                    echo "<li>Incorrect Gmail credentials</li>";
                    echo "<li>App password not generated properly</li>";
                    echo "<li>Network connectivity issues</li>";
                    echo "<li>PHPMailer not installed</li>";
                    echo "</ul>";
                    echo "</div>";
                }
            } catch (Exception $e) {
                echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
                echo "<h4>❌ Error</h4>";
                echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
                echo "</div>";
            }
        }
    }
}

echo "<h2>5. Alternative: Quick Manual Test</h2>";
echo "<p>If you prefer to test without updating the code, you can use this simple test:</p>";

echo "<form method='post'>";
echo "<input type='email' name='quick_test_email' placeholder='Test email address' required style='padding: 10px; width: 300px; margin-right: 10px;'>";
echo "<button type='submit' name='quick_test' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px;'>Quick Test</button>";
echo "</form>";

if (isset($_POST['quick_test']) && !empty($_POST['quick_test_email'])) {
    $email = trim($_POST['quick_test_email']);
    $subject = "Quick SMTP Test - " . date('Y-m-d H:i:s');
    $message = "This is a quick test email from TransInter system.\n\nTimestamp: " . date('Y-m-d H:i:s');
    $headers = "From: noreply@transinter.ht\r\nReply-To: info@transinter.ht\r\n";
    
    echo "<h3>Quick Test Results:</h3>";
    
    $result = @mail($email, $subject, $message, $headers);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Basic mail() function works!</p>";
        echo "<p>However, this doesn't guarantee Gmail SMTP will work. You still need to configure the proper SMTP settings.</p>";
    } else {
        echo "<p style='color: red;'>❌ Basic mail() function failed</p>";
        echo "<p>This confirms you need proper SMTP configuration.</p>";
    }
}

echo "<h2>6. Troubleshooting</h2>";
echo "<ul>";
echo "<li><strong>If emails go to spam:</strong> Add your Gmail address to contacts</li>";
echo "<li><strong>If authentication fails:</strong> Double-check your app password</li>";
echo "<li><strong>If PHPMailer errors:</strong> Install via Composer: <code>composer require phpmailer/phpmailer</code></li>";
echo "<li><strong>If connection times out:</strong> Check server firewall settings</li>";
echo "</ul>";

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Return to User Management</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/welcome_email_diagnostic.php'>Run Full Email Diagnostic</a></p>";

?>