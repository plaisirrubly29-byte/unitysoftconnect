<?php
/**
 * Simple Email Test for delnewuidsson@gmail.com
 * Uses basic PHP mail() function with improved configuration
 */

echo "=== SIMPLE EMAIL TEST FOR delnewuidsson@gmail.com ===\n\n";

// Test data
$to = 'delnewuidsson@gmail.com';
$subject = 'Test Email from TransInter - ' . date('Y-m-d H:i:s');
$message = "
<html>
<body>
    <h2>Welcome to TransInter!</h2>
    <p>Hello Delnewuidsson,</p>
    <p>This is a test email to verify that our email system is working properly.</p>
    <div style='background: #f0f8ff; padding: 15px; margin: 20px 0; border-radius: 5px;'>
        <h3>Account Information:</h3>
        <p><strong>Temporary Password:</strong> test123</p>
        <p><strong>Reset Link:</strong> https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=test123</p>
    </div>
    <p>Please change your password on first login for security.</p>
    <p>Best regards,<br>TransInter Team</p>
</body>
</html>
";

$headers = [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=UTF-8',
    'From: TransInter <noreply@transinter.ht>',
    'Reply-To: info@transinter.ht',
    'X-Mailer: PHP/' . phpversion(),
    'X-Priority: 3'
];

$headerString = implode("\r\n", $headers);

echo "Attempting to send email to: {$to}\n";
echo "Subject: {$subject}\n";
echo "Using basic mail() function...\n\n";

// Set timeout to prevent hanging
set_time_limit(10);

$start_time = microtime(true);
$result = @mail($to, $subject, $message, $headerString);
$end_time = microtime(true);

$duration = round(($end_time - $start_time) * 1000, 2);

echo "Execution time: {$duration} ms\n";
echo "Result: " . ($result ? "SUCCESS" : "FAILED") . "\n";

if ($result) {
    echo "\n✅ SUCCESS: Email sent to {$to}\n";
    echo "Check your Gmail inbox (and spam folder) for the message.\n";
    
    // Log success
    $logEntry = "=== EMAIL SENT SUCCESSFULLY ===\n";
    $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logEntry .= "To: {$to}\n";
    $logEntry .= "Subject: {$subject}\n";
    $logEntry .= "Method: Basic PHP mail()\n";
    $logEntry .= "Duration: {$duration} ms\n";
    $logEntry .= "=============================\n\n";
    
    $logDir = __DIR__ . '/app/core/logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logDir . '/email_success.log', $logEntry, FILE_APPEND | LOCK_EX);
    
} else {
    echo "\n❌ FAILED: Could not send email\n";
    echo "Troubleshooting steps:\n";
    echo "1. Check server mail configuration\n";
    echo "2. Verify network connectivity\n";
    echo "3. Check if email is blocked by spam filters\n";
    echo "4. Try alternative email providers\n";
    
    // Log failure
    $logEntry = "=== EMAIL FAILED ===\n";
    $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logEntry .= "To: {$to}\n";
    $logEntry .= "Subject: {$subject}\n";
    $logEntry .= "Error: mail() function failed\n";
    $logEntry .= "Duration: {$duration} ms\n";
    $logEntry .= "==================\n\n";
    
    $logDir = __DIR__ . '/app/core/logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logDir . '/email_errors.log', $logEntry, FILE_APPEND | LOCK_EX);
}

echo "\n=== NEXT STEPS ===\n";
if ($result) {
    echo "✅ Email delivered successfully!\n";
    echo "The user delnewuidsson@gmail.com should receive the welcome email.\n";
} else {
    echo "🔧 Configuration needed:\n";
    echo "- Set up proper SMTP credentials\n";
    echo "- Configure email service provider\n";
    echo "- Check server email restrictions\n";
}

?>