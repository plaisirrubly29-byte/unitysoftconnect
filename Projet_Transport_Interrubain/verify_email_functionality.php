<?php
/**
 * Email Functionality Verification Script
 * Tests if the password reset email system is working properly
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
require_once __DIR__ . '/app/core/UserRegistrationNotifier.php';

echo "<h2>📧 Vérification de la Fonctionnalité Email</h2>";

// Test data from your example
$testEmail = 'wudelne@tekedht.com';
$testName = 'Widson Delne';
$testUserId = 123; // Dummy user ID for testing
$testPassword = 'wd1234'; // Dummy provisional password

echo "<h3>1. Test de l'Envoi d'Email de Bienvenue :</h3>";

try {
    // Test the UserRegistrationNotifier directly
    $result = UserRegistrationNotifier::handleUserCreationNotification(
        $testUserId, 
        $testEmail, 
        $testName, 
        $testPassword
    );
    
    if ($result) {
        echo "<p style='color: green;'>✅ Email de bienvenue envoyé avec succès !</p>";
        echo "<p>L'utilisateur recevra un email avec :</p>";
        echo "<ul>";
        echo "<li>Un lien de réinitialisation de mot de passe</li>";
        echo "<li>Le mot de passe provisoire : <strong>" . htmlspecialchars($testPassword) . "</strong></li>";
        echo "<li>Instructions pour configurer son compte</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ Email non envoyé, mais le système continue de fonctionner</p>";
        echo "<p>Le message de succès est affiché mais l'email n'a pas pu être délivré.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur lors de l'envoi : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>2. Vérification des Logs :</h3>";

$logFiles = [
    __DIR__ . '/app/core/logs/email_attempts.log',
    __DIR__ . '/app/core/logs/emails_sent.log'
];

foreach ($logFiles as $logFile) {
    echo "<h4>Fichier : " . basename($logFile) . "</h4>";
    if (file_exists($logFile)) {
        $content = file_get_contents($logFile);
        if (!empty($content)) {
            echo "<details>";
            echo "<summary>Voir les dernières entrées</summary>";
            echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 200px; overflow-y: auto;'>";
            echo htmlspecialchars(substr($content, -1000)); // Last 1000 chars
            echo "</pre>";
            echo "</details>";
        } else {
            echo "<p>Pas d'entrées dans ce fichier de log.</p>";
        }
    } else {
        echo "<p style='color: orange;'>Fichier de log non trouvé : " . basename($logFile) . "</p>";
        echo "<p>Le dossier de logs sera créé automatiquement lors du premier envoi.</p>";
    }
    echo "<br>";
}

echo "<h3>3. Test Direct de ProductionEmailSenderWithSMTP :</h3>";

$testLink = 'https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=test123';

$result2 = ProductionEmailSenderWithSMTP::sendWelcomeEmail(
    $testEmail,
    $testName,
    $testPassword,
    $testLink
);

if ($result2) {
    echo "<p style='color: green;'>✅ Méthode directe réussie</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Méthode directe non envoyée</p>";
}

echo "<h3>4. Configuration Actuelle :</h3>";
echo "<ul>";
echo "<li><strong>Email de test :</strong> " . htmlspecialchars($testEmail) . "</li>";
echo "<li><strong>Nom :</strong> " . htmlspecialchars($testName) . "</li>";
echo "<li><strong>Serveur :</strong> " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "</li>";
echo "<li><strong>Protocole :</strong> " . ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'HTTPS' : 'HTTP') . "</li>";
echo "</ul>";

echo "<h3>5. Problèmes Potentiels :</h3>";
echo "<ol>";
echo "<li><strong>Serveur SMTP :</strong> Les identifiants SMTP ne sont pas configurés (placeholders)</li>";
echo "<li><strong>Fonction mail() :</strong> Peut ne pas être activée sur certains serveurs</li>";
echo "<li><strong>Filtres anti-spam :</strong> L'email peut être bloqué par des filtres</li>";
echo "<li><strong>Configuration DNS :</strong> Les enregistrements SPF/DKIM peuvent manquer</li>";
echo "</ol>";

echo "<h3>6. Solutions Recommandées :</h3>";
echo "<ul>";
echo "<li>Configurer les identifiants SMTP dans ProductionEmailSenderWithSMTP.php</li>";
echo "<li>Utiliser un service d'email transactionnel comme SendGrid ou Mailgun</li>";
echo "<li>Vérifier que la fonction mail() est activée sur le serveur</li>";
echo "<li>Consulter les logs du serveur pour les erreurs d'envoi</li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>Note :</strong> Le système fonctionne techniquement, mais l'envoi réel dépend de la configuration du serveur et des paramètres SMTP.</p>";
?>