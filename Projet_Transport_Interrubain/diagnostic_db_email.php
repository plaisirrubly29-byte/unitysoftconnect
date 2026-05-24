<?php
/**
 * Database Connection and Email Diagnostic
 * Checks database connectivity and email sending issues
 */
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔧 Diagnostic de Connexion Base de Données et Email</h2>";

echo "<h3>1. Configuration Actuelle :</h3>";
echo "<ul>";
echo "<li><strong>DB_HOST:</strong> " . DB_HOST . "</li>";
echo "<li><strong>DB_NAME:</strong> " . DB_NAME . "</li>";
echo "<li><strong>DB_USER:</strong> " . DB_USER . "</li>";
echo "<li><strong>DB_PASS:</strong> " . (defined('DB_PASS') ? '****' : 'NOT SET') . "</li>";
echo "</ul>";

echo "<h3>2. Test de Connexion Base de Données :</h3>";

try {
    $conn = getPDO();
    echo "<p style='color: green;'>✅ Connexion base de données réussie !</p>";
    
    // Test a simple query
    $stmt = $conn->query("SELECT VERSION() as version");
    $version = $stmt->fetch();
    echo "<p><strong>Version MySQL:</strong> " . htmlspecialchars($version['version']) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ÉCHEC DE CONNEXION BASE DE DONNÉES</p>";
    echo "<p><strong>Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    
    echo "<h4>Solutions possibles :</h4>";
    echo "<ol>";
    echo "<li><strong>Environnement local (XAMPP) :</strong>";
    echo "<ul>";
    echo "<li>Décommentez les lignes 13-16 dans config.php</li>";
    echo "<li>Commentez les lignes 6-9</li>";
    echo "<li>Assurez-vous que MySQL est démarré dans XAMPP</li>";
    echo "</ul></li>";
    echo "<li><strong>Environnement en ligne (Hostinger) :</strong>";
    echo "<ul>";
    echo "<li>Vérifiez les identifiants dans Hostinger</li>";
    echo "<li>Contactez le support technique</li>";
    echo "</ul></li>";
    echo "</ol>";
}

echo "<h3>3. Test d'Envoi d'Email :</h3>";

// Test email without database dependency
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

$testEmail = 'widsondelne7376@gmail.com';
$testName = 'Widson Delne';
$testPassword = 'wd123456';
$testLink = 'https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=test123';

try {
    $emailSent = ProductionEmailSenderWithSMTP::sendWelcomeEmail(
        $testEmail,
        $testName,
        $testPassword,
        $testLink
    );
    
    if ($emailSent) {
        echo "<p style='color: green;'>✅ Email envoyé avec succès !</p>";
        echo "<p>L'utilisateur <strong>" . htmlspecialchars($testEmail) . "</strong> devrait recevoir l'email de bienvenue.</p>";
    } else {
        echo "<p style='color: red;'>❌ ÉCHEC DE L'ENVOI D'EMAIL</p>";
        echo "<p>Possibles causes :</p>";
        echo "<ul>";
        echo "<li>❌ Configuration SMTP incorrecte</li>";
        echo "<li>❌ Problèmes de réseau</li>";
        echo "<li>❌ Restrictions du fournisseur d'hébergement</li>";
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur d'envoi: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>4. Problème Identifié :</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;'>";
echo "<p><strong>Symptôme:</strong> Message \"Utilisateur ajouté avec succès\" mais aucun email reçu</p>";
echo "<p><strong>Cause probable:</strong> Échec de connexion base de données lors de l'envoi d'email</p>";
echo "<p><strong>Solution:</strong> Corriger la configuration base de données</p>";
echo "</div>";

echo "<h3>5. Actions Immédiates Recommandées :</h3>";
echo "<ol>";
echo "<li>✅ Vérifier la configuration base de données dans <code>app/config/config.php</code></li>";
echo "<li>✅ Tester la connexion avec ce script</li>";
echo "<li>✅ Si local: utiliser configuration XAMPP (localhost, root, '')</li>";
echo "<li>✅ Si online: vérifier identifiants Hostinger</li>";
echo "<li>✅ Réessayer la création d'utilisateur après correction</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
?>