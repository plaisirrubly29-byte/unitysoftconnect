<?php
/**
 * Email System Diagnostic Tool
 * Tests the new production email sending system
 */

session_start();
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Diagnostic du Système d'Email</h2>";

// Test email configuration
echo "<h3>1. Configuration Serveur :</h3>";
echo "<p><strong>Serveur :</strong> " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "</p>";
echo "<p><strong>Protocole :</strong> " . ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'HTTPS' : 'HTTP') . "</p>";

// Test email sending function
echo "<h3>2. Test de la Fonction d'Envoi :</h3>";

require_once __DIR__ . '/app/core/ProductionEmailSender.php';

$testEmail = 'widsondelne7376@gmail.com'; // Using the email from your example
$testName = 'Widson Delne';
$testResetLink = 'http://localhost/Projet_Transport_Interrubain/reset_password.php?token=test123';

try {
    echo "<p>Test d'envoi d'email de réinitialisation de mot de passe...</p>";
    
    $result = ProductionEmailSender::sendPasswordResetEmail(
        $testEmail,
        $testName,
        $testResetLink
    );
    
    if ($result) {
        echo "<p style='color: green;'>✅ Email de réinitialisation envoyé avec succès !</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Email non envoyé mais enregistré dans les logs</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test welcome email
echo "<h3>3. Test Email de Bienvenue :</h3>";

try {
    echo "<p>Test d'envoi d'email de bienvenue...</p>";
    
    $welcomeResult = ProductionEmailSender::sendWelcomeEmail(
        $testEmail,
        $testName,
        'temp123',
        $testResetLink
    );
    
    if ($welcomeResult) {
        echo "<p style='color: green;'>✅ Email de bienvenue envoyé avec succès !</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Email de bienvenue non envoyé mais enregistré</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Check email logs
echo "<h3>4. Vérification des Logs :</h3>";

$logFiles = [
    __DIR__ . '/logs/emails_sent.log',
    __DIR__ . '/logs/password_reset_emails.log'
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "<p>Fichier de log : <strong>" . basename($logFile) . "</strong></p>";
        $content = file_get_contents($logFile);
        if ($content) {
            $lines = explode("\n", $content);
            $recentLines = array_slice($lines, -10); // Last 10 lines
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 4px; font-size: 12px;'>";
            echo htmlspecialchars(implode("\n", $recentLines));
            echo "</pre>";
        } else {
            echo "<p>Aucun contenu dans le fichier de log</p>";
        }
    } else {
        echo "<p>Fichier de log non trouvé : " . basename($logFile) . "</p>";
    }
}

// Test database connection for password_resets table
echo "<h3>5. Vérification Base de Données :</h3>";

try {
    $conn = getPDO();
    
    // Check if password_resets table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Table password_resets existe</p>";
        
        // Count existing reset tokens
        $stmt = $conn->query("SELECT COUNT(*) as count FROM password_resets");
        $count = $stmt->fetch()['count'];
        echo "<p>Nombre de jetons de réinitialisation : <strong>{$count}</strong></p>";
        
    } else {
        echo "<p style='color: red;'>❌ Table password_resets manquante</p>";
        echo "<p>Exécutez le script setup_password_reset_system.php</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur BDD : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3 style='color: blue;'>📋 Instructions :</h3>";
echo "<ol>";
echo "<li>Vérifiez vos spams si vous ne recevez pas les emails</li>";
echo "<li>Les emails peuvent prendre quelques minutes pour arriver</li>";
echo "<li>Le système enregistre tous les emails dans les logs comme sauvegarde</li>";
echo "<li>Pour tester : Créez un nouvel utilisateur ou utilisez le bouton 'Réinitialiser le mot de passe'</li>";
echo "</ol>";

echo "<h3>Liens de Test :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php?edit=37&tab=users'>Page de l'utilisateur concerné</a></li>";
echo "</ul>";

?>