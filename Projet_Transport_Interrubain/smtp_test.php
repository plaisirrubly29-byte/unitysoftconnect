<?php
echo "SMTP Configuration:\n";
echo "SMTP: " . ini_get('SMTP') . "\n";
echo "smtp_port: " . ini_get('smtp_port') . "\n";
echo "sendmail_from: " . ini_get('sendmail_from') . "\n";
echo "sendmail_path: " . ini_get('sendmail_path') . "\n";

// Test if we can configure SMTP
echo "\n--- Testing SMTP Configuration ---\n";

// Try to set SMTP settings programmatically
ini_set('SMTP', 'smtp.gmail.com');
ini_set('smtp_port', '587');

echo "After setting SMTP to smtp.gmail.com:587\n";
echo "SMTP: " . ini_get('SMTP') . "\n";
echo "smtp_port: " . ini_get('smtp_port') . "\n";

// Try sending with new settings
$email = 'widsondelne7376@gmail.com';
$subject = 'Test with Gmail SMTP - ' . date('Y-m-d H:i:s');
$message = "Test using Gmail SMTP settings.\nHeure: " . date('Y-m-d H:i:s');

$headers = "From: noreply@transinter.ht\r\n";
$headers .= "Reply-To: info@transinter.ht\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

$result = mail($email, $subject, $message, $headers);

if ($result) {
    echo "✅ Email sent with Gmail SMTP settings!\n";
} else {
    echo "❌ Still failed with Gmail SMTP settings\n";
    
    // Try with authentication headers
    echo "\n--- Trying with authentication headers ---\n";
    $auth_headers = "From: noreply@transinter.ht\r\n";
    $auth_headers .= "Reply-To: info@transinter.ht\r\n";
    $auth_headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $auth_headers .= "MIME-Version: 1.0\r\n";
    $auth_headers .= "Content-type: text/plain; charset=UTF-8\r\n";
    
    $auth_result = mail($email, $subject, $message, $auth_headers);
    
    if ($auth_result) {
        echo "✅ Email sent with authentication headers!\n";
    } else {
        echo "❌ All methods failed\n";
        echo "You need to configure a proper SMTP server or use a third-party service\n";
    }
}
?>