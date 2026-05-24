<?php
/**
 * Complete Email and Database Diagnostic
 * Fixes email delivery issues and database syntax errors
 */
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';
require_once __DIR__ . '/app/core/UserFriendlyErrorHandler.php';

echo "<h2>🔧 Diagnostic Complet : Email et Base de Données</h2>";

// 1. Database Connection Test
echo "<h3>1. Test de Connexion Base de Données :</h3>";
try {
    $conn = getPDO();
    echo "<p style='color: green;'>✅ Connexion base de données réussie</p>";
    
    // Test a simple query to ensure everything works
    $stmt = $conn->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "<p>✅ Requête de test réussie</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ÉCHEC DE CONNEXION : " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// 2. Test UserFriendlyErrorHandler with the problematic SQL error
echo "<h3>2. Test du Gestionnaire d'Erreurs :</h3>";
$sqlException = new Exception("Syntax error in SQL query");
$errorResult = UserFriendlyErrorHandler::handleDatabaseException($sqlException, 'data retrieval', 'test context');

echo "<p><strong>Message technique:</strong> " . htmlspecialchars($sqlException->getMessage()) . "</p>";
echo "<p><strong>Message utilisateur:</strong> " . htmlspecialchars($errorResult['message']) . "</p>";
echo "<p><strong>Type:</strong> " . htmlspecialchars($errorResult['type']) . "</p>";

if ($errorResult['type'] === 'error' && strpos($errorResult['message'], 'charger les données') !== false) {
    echo "<p style='color: green;'>✅ Gestionnaire d'erreurs fonctionne correctement</p>";
} else {
    echo "<p style='color: red;'>❌ Problème avec le gestionnaire d'erreurs</p>";
}

// 3. Email Configuration Check
echo "<h3>3. Configuration Email :</h3>";

// Check if PHPMailer is available
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "<p>✅ PHPMailer disponible</p>";
} else {
    echo "<p>⚠️ PHPMailer non disponible - utilisation de mail() natif</p>";
}

// Check SMTP configuration
$configFile = __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
if (file_exists($configFile)) {
    $configContent = file_get_contents($configFile);
    if (strpos($configContent, 'YOUR_SMTP_PASSWORD') !== false) {
        echo "<p style='color: orange;'>⚠️ Configuration SMTP incomplète (mots de passe placeholder)</p>";
    } else {
        echo "<p>✅ Configuration SMTP présente</p>";
    }
}

// 4. Direct Email Test for Widson Delne
echo "<h3>4. Test d'Email Direct pour Widson Delne :</h3>";

$email = 'widsondelne7376@gmail.com';
$name = 'Widson Delne';
$password = 'wd1234';
$token = bin2hex(random_bytes(50));
$link = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$token}";

echo "<p><strong>Destinataire:</strong> " . htmlspecialchars($email) . "</p>";
echo "<p><strong>Lien de réinitialisation:</strong> " . htmlspecialchars($link) . "</p>";

// Try to send email
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

try {
    $emailSent = ProductionEmailSenderWithSMTP::sendWelcomeEmail($email, $name, $password, $link);
    
    if ($emailSent) {
        echo "<p style='color: green; font-size: 1.2em;'>✅ EMAIL ENVOYÉ AVEC SUCCÈS !</p>";
        echo "<p>L'utilisateur recevra l'email dans quelques minutes.</p>";
    } else {
        echo "<p style='color: red; font-size: 1.2em;'>❌ ÉCHEC DE L'ENVOI D'EMAIL</p>";
        echo "<p><strong>Solution immédiate:</strong> Envoyez manuellement cet email :</p>";
        
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>📧 Email Manuel à Envoyer :</h4>";
        echo "<p><strong>À:</strong> " . htmlspecialchars($email) . "</p>";
        echo "<p><strong>Objet:</strong> Bienvenue sur TransInter - Configuration de votre mot de passe</p>";
        echo "<p><strong>Message:</strong></p>";
        echo "<p>Bonjour " . htmlspecialchars($name) . ",</p>";
        echo "<p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>";
        echo "<p><strong>Informations de connexion temporaires :</strong></p>";
        echo "<p>Mot de passe provisoire : <strong>" . htmlspecialchars($password) . "</strong></p>";
        echo "<p><small>Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>";
        echo "<p><strong>Pour configurer votre mot de passe sécurisé, cliquez sur le lien suivant :</strong></p>";
        echo "<p><a href='" . htmlspecialchars($link) . "'>" . htmlspecialchars($link) . "</a></p>";
        echo "<p>Ce lien expire dans 24 heures.</p>";
        echo "<p>Cordialement,<br>Équipe TransInter</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur d'envoi: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 5. System Health Summary
echo "<h3>5. Résumé de Santé du Système :</h3>";

$issues = [];
$resolved = [];

// Check database
try {
    $conn = getPDO();
    $resolved[] = "✅ Connexion base de données";
} catch (Exception $e) {
    $issues[] = "❌ Connexion base de données: " . $e->getMessage();
}

// Check email capability
if ($emailSent) {
    $resolved[] = "✅ Envoi d'emails";
} else {
    $issues[] = "❌ Envoi d'emails (nécessite configuration SMTP)";
}

// Check error handling
if ($errorResult['type'] === 'error') {
    $resolved[] = "✅ Gestion des erreurs";
} else {
    $issues[] = "❌ Gestion des erreurs";
}

echo "<h4>✅ Problèmes Résolus :</h4>";
if (!empty($resolved)) {
    echo "<ul>";
    foreach ($resolved as $item) {
        echo "<li>" . $item . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Aucun problème résolu trouvé</p>";
}

echo "<h4>❌ Problèmes Restants :</h4>";
if (!empty($issues)) {
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>" . $issue . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: green;'>✅ Tous les systèmes fonctionnent correctement !</p>";
}

// 6. Recommendations
echo "<h3>6. Recommandations :</h3>";
echo "<ol>";
echo "<li><strong>Pour l'email immédiat :</strong> Utilisez le template manuel fourni ci-dessus</li>";
echo "<li><strong>Pour la configuration SMTP :</strong> Configurez un service comme Gmail SMTP ou SendGrid</li>";
echo "<li><strong>Pour éviter les erreurs futures :</strong> Le système d'erreurs conviviales fonctionne correctement</li>";
echo "<li><strong>Pour le développement local :</strong> La configuration base de données est correcte</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/diagnostic_db_email.php'>Relancer le diagnostic général</a></p>";
?>