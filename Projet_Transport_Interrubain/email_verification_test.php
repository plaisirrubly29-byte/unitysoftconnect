<?php
/**
 * Email System Verification Script
 * Tests the email sending functionality directly
 */

// Include required files
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Email System Verification</h2>\n";

// Test email configuration
$testEmail = 'widsondelne7376@gmail.com';
$testName = 'Widson Delne';
$testPassword = 'wd1234';
$testToken = bin2hex(random_bytes(50));
$testLink = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$testToken}";

echo "<h3>Test Data:</h3>\n";
echo "<p><strong>Email:</strong> {$testEmail}</p>\n";
echo "<p><strong>Name:</strong> {$testName}</p>\n";
echo "<p><strong>Password:</strong> {$testPassword}</p>\n";
echo "<p><strong>Reset Link:</strong> <a href='{$testLink}' target='_blank'>{$testLink}</a></p>\n";

echo "<h3>Testing Email Sending:</h3>\n";

// Test the email sending system
try {
    require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
    
    echo "<p>Attempting to send welcome email...</p>\n";
    
    $emailSent = ProductionEmailSenderWithSMTP::sendWelcomeEmail(
        $testEmail, 
        $testName, 
        $testPassword, 
        $testLink
    );
    
    if ($emailSent) {
        echo "<p style='color: green;'>✅ Email sent successfully!</p>\n";
        echo "<p>The user should receive the email shortly.</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Failed to send email</p>\n";
        echo "<p>This could be due to:</p>\n";
        echo "<ul>\n";
        echo "<li>SMTP configuration issues</li>\n";
        echo "<li>Server mail function restrictions</li>\n";
        echo "<li>Network connectivity problems</li>\n";
        echo "</ul>\n";
        
        // Provide manual email template
        echo "<h3>Manual Email Template:</h3>\n";
        echo "<div style='background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
        echo "<p><strong>To:</strong> {$testEmail}</p>\n";
        echo "<p><strong>Subject:</strong> Bienvenue sur TransInter - Configuration de votre compte</p>\n";
        echo "<p><strong>Body:</strong></p>\n";
        echo "<p>Bonjour {$testName},</p>\n";
        echo "<p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>\n";
        echo "<p><strong>Informations de connexion temporaires :</strong></p>\n";
        echo "<p>Mot de passe provisoire : <strong>{$testPassword}</strong></p>\n";
        echo "<p><small>Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>\n";
        echo "<p><strong>Pour configurer votre mot de passe sécurisé, veuillez cliquer sur le lien suivant :</strong></p>\n";
        echo "<p><a href='{$testLink}'>{$testLink}</a></p>\n";
        echo "<p>Ce lien expire dans 24 heures.</p>\n";
        echo "<p>Cordialement,<br>Équipe TransInter</p>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

// Check database connection
echo "<h3>Database Connection:</h3>\n";
try {
    $conn = getPDO();
    echo "<p style='color: green;'>✅ Database connection successful</p>\n";
    
    // Check if password_resets table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ password_resets table exists</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ password_resets table not found</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

// Check user creation flow
echo "<h3>User Creation Flow Test:</h3>\n";
try {
    // Simulate user creation notification
    require_once __DIR__ . '/app/core/UserRegistrationNotifier.php';
    
    echo "<p>Testing UserRegistrationNotifier...</p>\n";
    
    $testUserData = [
        'id_utilisateur' => 999, // Test ID
        'email' => $testEmail,
        'nom' => $testName
    ];
    
    $notificationSent = UserRegistrationNotifier::sendWelcomeAndResetEmail($testUserData, $testPassword);
    
    if ($notificationSent) {
        echo "<p style='color: green;'>✅ User registration notification sent</p>\n";
    } else {
        echo "<p style='color: red;'>❌ User registration notification failed</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ User registration test error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

echo "<hr>\n";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent'>Return to User Management</a></p>\n";
?>