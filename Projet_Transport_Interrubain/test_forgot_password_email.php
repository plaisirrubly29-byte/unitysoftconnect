<?php
/**
 * Test Forgot Password Email Functionality
 * This script tests if the forgot password email system is working properly
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/Database.php';
require_once __DIR__ . '/app/core/EmailNotification.php';

echo "<h2>📧 Test du Système d'Email de Mot de Passe Oublié</h2>";

// Test with a sample email
$testEmail = 'widsondelne7376@gmail.com';
$testName = 'Widson Delne';
$testToken = bin2hex(random_bytes(50));

try {
    $conn = getPDO();
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ?");
    $stmt->execute([$testEmail]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<p style='color: green;'>✅ Utilisateur trouvé: {$user['nom']}</p>";
        
        // Insert test token
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $stmt = $conn->prepare("INSERT INTO password_resets (user_id, email, token, expires_at, created_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at), created_at = NOW()");
        $stmt->execute([$user['id_utilisateur'], $testEmail, $testToken, $expires]);
        
        echo "<p style='color: green;'>✅ Jeton de réinitialisation inséré</p>";
        
        // Create reset link
        $resetLink = SITE_URL . '/reset_password.php?token=' . $testToken;
        
        // Create email content
        $emailSubject = 'Test de Réinitialisation de Mot de Passe - ' . SITE_NAME;
        $emailBody = "
        <html>
        <head>
            <title>Test de Réinitialisation de Mot de Passe</title>
        </head>
        <body style='font-family: Arial, sans-serif;'>
            <div style='background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); padding: 30px; text-align: center;'>
                <h1 style='color: white; margin: 0;'>🔐 Réinitialisation de mot de passe</h1>
                <p style='color: #e0f2fe; margin: 10px 0 0 0;'>Test - " . SITE_NAME . "</p>
            </div>
            
            <div style='padding: 30px; background: white;'>
                <h2>Bonjour {$user['nom']},</h2>
                <p>Voici un test d'email de réinitialisation de mot de passe.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$resetLink}' 
                       style='background: #2563eb; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>
                        🔄 Réinitialiser mon mot de passe (TEST)
                    </a>
                </div>
                
                <p><strong>Ou copiez ce lien :</strong></p>
                <p style='word-break: break-all; background: #f3f4f6; padding: 15px; border-radius: 4px; font-size: 14px;'>
                    {$resetLink}
                </p>
                
                <div style='margin-top: 30px; padding: 20px; background: #fef3c7; border-radius: 8px;'>
                    <h3>⚠️ Ceci est un test :</h3>
                    <p>Cet email est envoyé pour tester le système d'envoi d'emails. Si vous recevez ceci, le système fonctionne correctement.</p>
                </div>
            </div>
        </body>
        </html>";
        
        echo "<p>Tentative d'envoi d'email à : <strong>{$testEmail}</strong></p>";
        echo "<p>Lien de réinitialisation : <a href='{$resetLink}' target='_blank'>{$resetLink}</a></p>";
        
        // Try to send the email
        $emailSent = EmailNotification::sendEmail($testEmail, $emailSubject, $emailBody);
        
        if ($emailSent) {
            echo "<p style='color: green;'>✅ Email envoyé avec succès !</p>";
            echo "<p>Vérifiez votre boîte de réception et vos spams</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Email non envoyé mais le système continue de fonctionner</p>";
            echo "<p>Le jeton de réinitialisation a été créé dans la base de données</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Utilisateur non trouvé avec l'email: {$testEmail}</p>";
        echo "<p>Créez d'abord un utilisateur avec cet email pour tester</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Vérification des logs :</h3>";

$logFiles = [
    __DIR__ . '/app/core/logs/email_attempts.log',
    __DIR__ . '/app/core/logs/failed_emails.log'
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "<p>Fichier de log trouvé : " . basename($logFile) . "</p>";
        $content = file_get_contents($logFile);
        if (!empty($content)) {
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto;'>" . htmlspecialchars(substr($content, -1000)) . "</pre>";
        } else {
            echo "<p>Log vide</p>";
        }
    } else {
        echo "<p>Fichier de log manquant : " . basename($logFile) . "</p>";
    }
}

echo "<h3>Instructions :</h3>";
echo "<ul>";
echo "<li>Si l'email est reçu, le système fonctionne correctement</li>";
echo "<li>Si l'email n'est pas reçu, vérifiez les spams et les logs</li>";
echo "<li>Le jeton de réinitialisation reste valide pendant 1 heure</li>";
echo "<li>Pour un test complet, essayez la fonctionnalité 'Mot de passe oublié' sur le site</li>";
echo "</ul>";
?>