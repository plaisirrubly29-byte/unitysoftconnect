<?php
/**
 * Email Functionality Test Script
 * Tests if the email system is working properly
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

echo "<h2>🔧 Test de Fonctionnalité Email</h2>";

// Test email sending
$testEmail = 'test@transinter.ht'; // Use a test email
$testName = 'Test User';
$testPassword = 'temp123';
$testLink = 'https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=test123';

echo "<h3>1. Test d'envoi d'email :</h3>";

$result = ProductionEmailSenderWithSMTP::sendWelcomeEmail($testEmail, $testName, $testPassword, $testLink);

if ($result) {
    echo "<p style='color: green;'>✅ Email envoyé avec succès (ou au moins tenté)</p>";
} else {
    echo "<p style='color: orange;'>⚠ Email non envoyé, mais le système continue de fonctionner</p>";
}

echo "<h3>2. Vérification des logs :</h3>";

$logFiles = [
    __DIR__ . '/app/core/logs/email_attempts.log',
    __DIR__ . '/app/core/logs/emails_sent.log'
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "<p>Fichier de log trouvé : " . basename($logFile) . "</p>";
        $content = file_get_contents($logFile);
        if (!empty($content)) {
            echo "<pre>" . htmlspecialchars(substr($content, -500)) . "</pre>"; // Last 500 chars
        } else {
            echo "<p>Log vide</p>";
        }
    } else {
        echo "<p>Fichier de log manquant : " . basename($logFile) . "</p>";
    }
}

echo "<h3>3. Configuration recommandée :</h3>";
echo "<p>Pour un envoi d'email fiable, configurez :</p>";
echo "<ul>";
echo "<li>Un service SMTP comme Gmail, Outlook, ou SendGrid</li>";
echo "<li>Les paramètres dans ProductionEmailSenderWithSMTP.php</li>";
echo "<li>Les identifiants dans le fichier de configuration</li>";
echo "</ul>";

echo "<h3>4. Solution temporaire :</h3>";
echo "<p>En attendant la configuration SMTP :</p>";
echo "<ul>";
echo "<li>Les administrateurs peuvent communiquer manuellement les mots de passe provisoires</li>";
echo "<li>Les utilisateurs peuvent utiliser le mot de passe provisoire fourni lors de la création</li>";
echo "<li>Le système continuera de fonctionner même sans emails automatiques</li>";
echo "</ul>";
?>