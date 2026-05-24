<?php
/**
 * Comprehensive Email Delivery Diagnostic
 * Tests actual email sending vs logging behavior
 */

session_start();
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Diagnostic Complet de Livraison d'Emails</h2>";

// Test 1: Check if mail function actually works
echo "<h3>1. Test de la Fonction mail() en Direct :</h3>";

$testEmail = 'widsondelne7376@gmail.com';
$testSubject = 'Test Email TransInter - ' . date('Y-m-d H:i:s');
$testBody = "Ceci est un email de test pour vérifier la livraison.\n\nHeure d'envoi: " . date('Y-m-d H:i:s') . "\nServeur: " . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$headers = [
    'From: TransInter <noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
    'Reply-To: info@transinter.ht',
    'X-Mailer: PHP/' . phpversion(),
    'MIME-Version: 1.0',
    'Content-type: text/plain; charset=UTF-8'
];

$headerString = implode("\r\n", $headers);

echo "<p>Destinataire: <strong>{$testEmail}</strong></p>";
echo "<p>Sujet: <strong>{$testSubject}</strong></p>";
echo "<p>Contenu: <pre>" . htmlspecialchars($testBody) . "</pre></p>";

// Try to send the email
$mailSent = @mail($testEmail, $testSubject, $testBody, $headerString);

if ($mailSent) {
    echo "<p style='color: green;'>✅ Email envoyé avec succès via mail() !</p>";
    echo "<p>Vérifiez votre boîte de réception et vos spams.</p>";
} else {
    echo "<p style='color: orange;'>⚠️ La fonction mail() a retourné false</p>";
    
    // Check if we can create log file
    $logMessage = "=== EMAIL TEST FAILED ===\n";
    $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logMessage .= "To: " . $testEmail . "\n";
    $logMessage .= "Subject: " . $testSubject . "\n";
    $logMessage .= "Server: " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\n";
    $logMessage .= "Mail function returned: " . ($mailSent ? 'true' : 'false') . "\n";
    $logMessage .= "=========================\n\n";
    
    $logFile = __DIR__ . '/logs/email_delivery_test.log';
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    echo "<p>Log créé: {$logFile}</p>";
}

// Test 2: Check our ProductionEmailSender
echo "<h3>2. Test du Système d'Email de Production :</h3>";

require_once __DIR__ . '/app/core/ProductionEmailSender.php';

$result = ProductionEmailSender::sendEmail(
    $testEmail,
    'Test Production Email - ' . date('Y-m-d H:i:s'),
    '<html><body><h2>Test Email HTML</h2><p>Ceci est un test du système de production.</p><p>Date: ' . date('Y-m-d H:i:s') . '</p></body></html>'
);

if ($result) {
    echo "<p style='color: green;'>✅ ProductionEmailSender a signalé un succès</p>";
} else {
    echo "<p style='color: red;'>❌ ProductionEmailSender a échoué</p>";
}

// Test 3: Check database for recent password reset attempts
echo "<h3>3. Historique des Jetons de Réinitialisation :</h3>";

try {
    $conn = getPDO();
    
    $stmt = $conn->query("SELECT * FROM password_resets ORDER BY created_at DESC LIMIT 10");
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($tokens) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Email</th><th>Token</th><th>Créé</th><th>Expire</th><th>Utilisé</th></tr>";
        
        foreach ($tokens as $token) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($token['id']) . "</td>";
            echo "<td>" . htmlspecialchars($token['email']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($token['token'], 0, 20)) . "...</td>";
            echo "<td>" . htmlspecialchars($token['created_at']) . "</td>";
            echo "<td>" . htmlspecialchars($token['expires_at']) . "</td>";
            echo "<td>" . htmlspecialchars($token['used_at'] ?? 'Non utilisé') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Aucun jeton de réinitialisation trouvé</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur BDD: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 4: Check recent user creations
echo "<h3>4. Créations d'Utilisateurs Récents :</h3>";

try {
    $stmt = $conn->query("
        SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.date_inscription, 
               pr.token, pr.created_at as token_created
        FROM utilisateur u 
        LEFT JOIN password_resets pr ON u.email = pr.email
        ORDER BY u.date_inscription DESC 
        LIMIT 10
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($users) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Inscrit</th><th>Jeton Créé</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id_utilisateur']) . "</td>";
            echo "<td>" . htmlspecialchars($user['nom'] . ' ' . $user['prenom']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['date_inscription']) . "</td>";
            echo "<td>" . htmlspecialchars($user['token_created'] ?? 'Aucun') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 5: Check PHP mail configuration
echo "<h3>5. Configuration PHP Mail :</h3>";

$mailConfig = [
    'sendmail_from' => ini_get('sendmail_from'),
    'sendmail_path' => ini_get('sendmail_path'),
    'SMTP' => ini_get('SMTP'),
    'smtp_port' => ini_get('smtp_port'),
    'mail.force_extra_parameters' => ini_get('mail.force_extra_parameters')
];

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Paramètre</th><th>Valeur</th></tr>";

foreach ($mailConfig as $key => $value) {
    echo "<tr>";
    echo "<td>{$key}</td>";
    echo "<td>" . ($value ?: '<em>Vide/null</em>') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test 6: Server environment check
echo "<h3>6. Environnement Serveur :</h3>";
echo "<p><strong>Hôte:</strong> " . ($_SERVER['HTTP_HOST'] ?? 'Inconnu') . "</p>";
echo "<p><strong>Adresse IP:</strong> " . ($_SERVER['SERVER_ADDR'] ?? 'Inconnu') . "</p>";
echo "<p><strong>Logiciel:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu') . "</p>";
echo "<p><strong>OS:</strong> " . php_uname() . "</p>";

echo "<h3 style='color: blue;'>📋 Prochaines Étapes :</h3>";
echo "<ol>";
echo "<li>Vérifiez vos spams/junk mail</li>";
echo "<li>Attendez 5-10 minutes pour la livraison</li>";
echo "<li>Testez avec un autre fournisseur email (gmail, outlook, etc.)</li>";
echo "<li>Contactez votre hébergeur Hostinger pour configurer le SMTP</li>";
echo "<li>Considérez utiliser un service tiers comme SendGrid ou Mailgun</li>";
echo "</ol>";

echo "<h3>Liens Utiles :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/reset_password.php'>Page de Réinitialisation</a></li>";
echo "</ul>";

?>