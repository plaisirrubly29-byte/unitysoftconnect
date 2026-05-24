<?php
/**
 * Email Delivery Diagnostic Tool
 * Tests email functionality and identifies delivery issues
 */

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

echo "<h2>📧 Diagnostic de Livraison des Emails</h2>";

// Test email configuration
echo "<h3>1. Configuration du Serveur :</h3>";

// Check if mail function exists
$mailFunctionExists = function_exists('mail');
echo "<p>✅ Fonction mail() disponible : " . ($mailFunctionExists ? '<span style="color: green;">OUI</span>' : '<span style="color: red;">NON</span>') . "</p>";

// Check PHP version
echo "<p>✅ Version PHP : " . PHP_VERSION . "</p>";

// Check sendmail path (if available)
if (function_exists('ini_get')) {
    $sendmailPath = ini_get('sendmail_path');
    echo "<p>📧 Chemin sendmail : " . ($sendmailPath ? htmlspecialchars($sendmailPath) : '<span style="color: orange;">Non configuré</span>') . "</p>";
}

echo "<h3>2. Test d'Envoi d'Email :</h3>";

// Test sending a simple email
$testEmail = "test@" . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$testSubject = "Test Email - " . date('Y-m-d H:i:s');
$testBody = "
<html>
<body>
<h2>Test de Configuration Email</h2>
<p>Ceci est un email de test envoyé depuis le système TransInter.</p>
<p>Date: " . date('Y-m-d H:i:s') . "</p>
<p>Serveur: " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "</p>
</body>
</html>
";

$headers = [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=UTF-8',
    'From: noreply@transinter.ht',
    'Reply-To: info@transinter.ht',
    'X-Mailer: PHP/' . phpversion()
];

$headerString = implode("\r\n", $headers);

echo "<p>Tentative d'envoi à : <strong>{$testEmail}</strong></p>";

// Try to send test email
$mailSent = @mail($testEmail, $testSubject, $testBody, $headerString);

if ($mailSent) {
    echo "<p style='color: green;'>✅ Email envoyé avec succès (selon la fonction mail())</p>";
    echo "<p style='color: orange;'>⚠️ Note : Cela signifie que le serveur a accepté l'email, mais cela ne garantit pas qu'il atteindra la boîte de réception</p>";
} else {
    echo "<p style='color: red;'>❌ Échec de l'envoi de l'email</p>";
    echo "<p>Possible causes :</p>";
    echo "<ul>";
    echo "<li>Configuration serveur email incorrecte</li>";
    echo "<li>Fonction mail() désactivée</li>";
    echo "<li>Problèmes de DNS/spam</li>";
    echo "<li>Restrictions du fournisseur d'hébergement</li>";
    echo "</ul>";
}

echo "<h3>3. Analyse des Utilisateurs Récents :</h3>";

try {
    $conn = getPDO();
    
    // Get recently created users (last 24 hours)
    $stmt = $conn->prepare("
        SELECT u.*, DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i:%s') as created_date
        FROM utilisateur u 
        WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        ORDER BY u.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($recentUsers) {
        echo "<p>Utilisateurs créés récemment (24h) :</p>";
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>Nom</th><th>Email</th><th>Date Création</th><th>Rôle</th><th>Statut</th></tr>";
        
        foreach ($recentUsers as $user) {
            $statusColor = $user['statut'] ? 'green' : 'red';
            $statusText = $user['statut'] ? 'Actif' : 'Inactif';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['nom']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['created_date'] ?? 'N/A') . "</td>";
            echo "<td>" . ucfirst(htmlspecialchars($user['rôle'])) . "</td>";
            echo "<td style='color: {$statusColor};'>{$statusText}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7; margin-top: 15px;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>ℹ️ Vérification Manuelle Nécessaire :</h4>";
        echo "<p style='color: #856404; margin: 0;'>Contactez les utilisateurs ci-dessus pour vérifier s'ils ont reçu leur email de bienvenue.</p>";
        echo "</div>";
        
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun utilisateur créé dans les dernières 24 heures</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur lors de la récupération des utilisateurs : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>4. Solutions Recommandées :</h3>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
echo "<ul style='color: #155724; margin: 0;'>";
echo "<li><strong>Configuration SMTP :</strong> Configurer un service SMTP professionnel (Gmail, SendGrid, Mailgun)</li>";
echo "<li><strong>Vérification DNS :</strong> S'assurer que les enregistrements SPF/DKIM sont corrects</li>";
echo "<li><strong>Whitelisting :</strong> Ajouter le domaine aux contacts fiables des utilisateurs</li>";
echo "<li><strong>Alternative :</strong> Utiliser une méthode de notification alternative (SMS, dashboard)</li>";
echo "</ul>";
echo "</div>";

echo "<h3>5. Journal des Emails :</h3>";
$logFile = __DIR__ . '/../app/core/logs/email_attempts.log';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $logLines = explode("\n", $logContent);
    $recentLogs = array_slice($logLines, -20); // Last 20 lines
    
    echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; max-height: 300px; overflow-y: scroll; font-size: 12px;'>";
    echo htmlspecialchars(implode("\n", $recentLogs));
    echo "</pre>";
} else {
    echo "<p style='color: orange;'>⚠️ Aucun journal d'email trouvé</p>";
}

echo "<hr>";
echo "<p><strong>Note :</strong> Ce diagnostic identifie les problèmes potentiels de livraison d'email. La solution dépend souvent de la configuration du serveur d'hébergement.</p>";
?>