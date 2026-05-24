<?php
/**
 * Welcome Email Diagnostic and Fix
 * Specifically addresses welcome email sending issues
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Welcome Email Diagnostic</h2>\n";

// Test 1: Check email configuration and sending capability
echo "<h3>1. Email System Capability Test:</h3>\n";

$email = 'widsondelne7376@gmail.com';
$name = 'Widson Delne';
$password = 'wd1234';
$token = bin2hex(random_bytes(50));
$link = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$token}";

echo "<p><strong>Test recipient:</strong> {$email}</p>\n";
echo "<p><strong>Test link:</strong> <a href='{$link}' target='_blank'>{$link}</a></p>\n";

// Test each email sending method individually
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

echo "<h4>Testing Individual Email Methods:</h4>\n";

// Test using the public sendEmailWithSMTP method
echo "<p><strong>Email Sending Test:</strong> ";
try {
    $emailResult = ProductionEmailSenderWithSMTP::sendEmailWithSMTP($email, 'Test Subject', '<p>Test content</p>');
    echo $emailResult ? "<span style='color: green;'>✅ SUCCESS</span>" : "<span style='color: red;'>❌ FAILED</span>";
    echo "</p>\n";
} catch (Exception $e) {
    echo "<span style='color: red;'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span></p>\n";
}

// Test 2: Complete welcome email flow
echo "<h3>2. Complete Welcome Email Flow Test:</h3>\n";

try {
    echo "<p><strong>Sending complete welcome email...</strong></p>\n";
    
    $welcomeResult = ProductionEmailSenderWithSMTP::sendWelcomeEmail($email, $name, $password, $link);
    
    if ($welcomeResult) {
        echo "<p style='color: green; font-size: 1.2em;'>✅ WELCOME EMAIL SENT SUCCESSFULLY!</p>\n";
        echo "<p>The user should receive the email shortly.</p>\n";
    } else {
        echo "<p style='color: red; font-size: 1.2em;'>❌ WELCOME EMAIL FAILED TO SEND</p>\n";
        
        // Provide manual fallback solution
        echo "<h4>📋 Manual Email Solution:</h4>\n";
        echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin: 15px 0;'>\n";
        echo "<h5>Send this email manually:</h5>\n";
        echo "<p><strong>To:</strong> {$email}</p>\n";
        echo "<p><strong>Subject:</strong> Bienvenue sur TransInter - Configuration de votre compte</p>\n";
        echo "<p><strong>Body:</strong></p>\n";
        echo "<textarea style='width: 100%; height: 300px; font-family: monospace; padding: 10px;' readonly>";
        echo "Bonjour {$name},

Votre compte a été créé avec succès sur la plateforme TransInter.

Informations de connexion temporaires :
Mot de passe provisoire : {$password}

Ce mot de passe est temporaire et doit être changé dès votre première connexion.

Pour configurer votre mot de passe sécurisé, veuillez cliquer sur le lien suivant :
{$link}

Ce lien expire dans 24 heures.

Cordialement,
Équipe TransInter
Plateforme de Transport Interurbain
Port-au-Prince, Haïti";
        echo "</textarea>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

// Test 3: Database integration test
echo "<h3>3. Database Integration Test:</h3>\n";

try {
    $conn = getPDO();
    
    // Test creating a user and sending welcome email
    echo "<p>Testing complete user creation flow...</p>\n";
    
    // Create test user
    $testEmail = 'test-welcome-' . time() . '@example.com';
    $testName = 'Welcome Test';
    $testPasswordRaw = 'wt1234';
    $hashedPassword = password_hash($testPasswordRaw, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, rôle, statut, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['Test', 'Welcome', $testEmail, $hashedPassword, 'agent', 1, true]);
    
    $newUserId = $conn->lastInsertId();
    echo "<p>✅ Test user created with ID: {$newUserId}</p>\n";
    
    // Test welcome email notification
    require_once __DIR__ . '/app/core/UserRegistrationNotifier.php';
    
    $notificationResult = UserRegistrationNotifier::handleUserCreationNotification($newUserId, $testEmail, $testName, $testPasswordRaw);
    
    if ($notificationResult) {
        echo "<p style='color: green;'>✅ User registration notification sent successfully</p>\n";
    } else {
        echo "<p style='color: red;'>❌ User registration notification failed</p>\n";
    }
    
    // Clean up test user
    $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$newUserId]);
    echo "<p>✅ Test cleanup completed</p>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database test error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

// Test 4: Configuration analysis
echo "<h3>4. Email Configuration Analysis:</h3>\n";

$configIssues = [];

// Check if PHPMailer is available
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    $configIssues[] = "PHPMailer library not available - install via Composer";
}

// Check Hostinger SMTP credentials
$hostingerConfigFile = __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
if (file_exists($hostingerConfigFile)) {
    $configContent = file_get_contents($hostingerConfigFile);
    if (strpos($configContent, 'YOUR_SMTP_PASSWORD') !== false) {
        $configIssues[] = "Hostinger SMTP password not configured";
    }
}

// Check server mail function
if (!function_exists('mail')) {
    $configIssues[] = "PHP mail() function not available";
}

if (empty($configIssues)) {
    echo "<p style='color: green;'>✅ All email configurations appear correct</p>\n";
} else {
    echo "<p style='color: orange;'>⚠️ Configuration issues found:</p>\n";
    echo "<ul>\n";
    foreach ($configIssues as $issue) {
        echo "<li>{$issue}</li>\n";
    }
    echo "</ul>\n";
}

echo "<hr>\n";
echo "<h3>📋 Recommended Actions:</h3>\n";
echo "<ol>\n";
echo "<li>If automated emails fail, use the manual email template above</li>\n";
echo "<li>Consider configuring proper SMTP credentials for reliable email delivery</li>\n";
echo "<li>Test with different email providers (Gmail, Outlook, etc.)</li>\n";
echo "<li>Check server email restrictions or firewall settings</li>\n";
echo "</ol>\n";

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent'>Return to User Management</a></p>\n";
?>