<?php
/**
 * Test Email Delivery for delnewuidsson@gmail.com
 * Simple verification script
 */

require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

echo "=== TEST EMAIL DELIVERY ===\n\n";

// Test data for delnewuidsson@gmail.com
$testEmail = 'delnewuidsson@gmail.com';
$testName = 'Delnewuidsson';
$testPassword = 'test123';
$testLink = 'https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=test123';

echo "Sending welcome email to: {$testEmail}\n";
echo "Name: {$testName}\n";
echo "Provisional password: {$testPassword}\n";
echo "Reset link: {$testLink}\n\n";

// Test the welcome email
$result = ProductionEmailSenderWithSMTP::sendWelcomeEmail(
    $testEmail,
    $testName,
    $testPassword,
    $testLink
);

echo "Result: " . ($result ? "SUCCESS" : "FAILED") . "\n";

if ($result) {
    echo "\n✅ Email sent successfully!\n";
    echo "Check {$testEmail} for the welcome message.\n";
} else {
    echo "\n❌ Email delivery failed.\n";
    echo "Possible causes:\n";
    echo "- SMTP credentials not configured\n";
    echo "- Server restrictions on email sending\n";
    echo "- Network connectivity issues\n";
    echo "- Gmail/Hostinger account issues\n";
}

echo "\n=== NEXT STEPS ===\n";
echo "1. Check app/core/logs/ for detailed logs\n";
echo "2. Configure actual SMTP credentials in ProductionEmailSenderWithSMTP.php\n";
echo "3. Test with different email providers if needed\n";

?>