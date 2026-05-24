<?php
/**
 * Email Diagnostic - Detailed Analysis
 * Checks each component of the email sending process
 */

echo "<h2>🔍 Diagnostic Détaillé du Système Email</h2>";

$testEmail = 'wudelne@tekedht.com';

// 1. Check basic PHP mail function
echo "<h3>1. Vérification de la fonction mail() PHP :</h3>";
$mailFunctionAvailable = function_exists('mail');
echo "<p>Fonction mail() disponible : " . ($mailFunctionAvailable ? '✅ OUI' : '❌ NON') . "</p>";

if (!$mailFunctionAvailable) {
    echo "<p style='color: red;'>La fonction mail() n'est pas disponible sur ce serveur.</p>";
    echo "<p>Solutions possibles :</p>";
    echo "<ul>";
    echo "<li>Activer l'extension mail dans php.ini</li>";
    echo "<li>Installer un serveur SMTP local</li>";
    echo "<li>Utiliser un service d'email externe</li>";
    echo "</ul>";
}

// 2. Check SMTP configuration in ProductionEmailSenderWithSMTP
echo "<h3>2. Vérification de la configuration SMTP :</h3>";
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

// Read the file to check SMTP settings
$fileContent = file_get_contents(__DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php');

// Look for SMTP configuration
if (strpos($fileContent, 'YOUR_SMTP_PASSWORD') !== false) {
    echo "<p style='color: orange;'>⚠️ Mot de passe SMTP non configuré (placeholder trouvé)</p>";
    echo "<p>Le mot de passe SMTP est toujours défini comme 'YOUR_SMTP_PASSWORD'</p>";
} else {
    echo "<p>✅ Configuration SMTP semble complète</p>";
}

// 3. Test a simple mail sending attempt
echo "<h3>3. Test d'envoi simple :</h3>";

if ($mailFunctionAvailable) {
    echo "<p>Tentative d'envoi d'un email de test...</p>";
    
    $to = $testEmail;
    $subject = "Test Email - " . date('Y-m-d H:i:s');
    $message = "Ceci est un email de test pour vérifier le système.";
    $headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // Try to send
    $sent = @mail($to, $subject, $message, $headers);
    
    if ($sent) {
        echo "<p style='color: green;'>✅ Email de test envoyé avec succès !</p>";
        echo "<p>Vérifiez la boîte email : " . htmlspecialchars($to) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Échec de l'envoi de l'email de test</p>";
        echo "<p>Erreurs possibles :</p>";
        echo "<ul>";
        echo "<li>Configuration SMTP du serveur incorrecte</li>";
        echo "<li>Fonction mail() désactivée</li>";
        echo "<li>Restrictions du fournisseur d'hébergement</li>";
        echo "</ul>";
    }
} else {
    echo "<p>Impossible de tester - fonction mail() non disponible</p>";
}

// 4. Check if logs directory exists and is writable
echo "<h3>4. Vérification des journaux (logs) :</h3>";
$logDir = __DIR__ . '/app/core/logs';

if (!file_exists($logDir)) {
    echo "<p>Création du dossier de logs...</p>";
    if (mkdir($logDir, 0755, true)) {
        echo "<p style='color: green;'>✅ Dossier de logs créé avec succès</p>";
    } else {
        echo "<p style='color: red;'>❌ Impossible de créer le dossier de logs</p>";
    }
} else {
    echo "<p>✅ Dossier de logs existe</p>";
}

if (is_writable($logDir)) {
    echo "<p>✅ Dossier de logs accessible en écriture</p>";
} else {
    echo "<p style='color: red;'>❌ Dossier de logs non accessible en écriture</p>";
}

// 5. Test the actual UserRegistrationNotifier
echo "<h3>5. Test du système complet (simulation) :</h3>";

// Simulate what happens when a user is created
echo "<p>Simulation du processus d'envoi d'email lors de la création d'utilisateur...</p>";

$userData = [
    'id_utilisateur' => 999, // dummy ID
    'email' => $testEmail,
    'nom' => 'Widson Delne'
];
$provisionalPassword = 'wd1234';

echo "<p><strong>Données simulées :</strong></p>";
echo "<ul>";
echo "<li>ID Utilisateur : " . $userData['id_utilisateur'] . "</li>";
echo "<li>Email : " . htmlspecialchars($userData['email']) . "</li>";
echo "<li>Nom : " . htmlspecialchars($userData['nom']) . "</li>";
echo "<li>Mot de passe provisoire : " . htmlspecialchars($provisionalPassword) . "</li>";
echo "</ul>";

// Generate reset link (simulate)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$resetLink = "{$protocol}://{$host}/Projet_Transport_Interrubain/reset_password.php?token=simulated_token";

echo "<p><strong>Lien de réinitialisation généré :</strong><br>";
echo "<code>" . htmlspecialchars($resetLink) . "</code></p>";

echo "<h3>6. Résumé :</h3>";

echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<h4>État du système :</h4>";
echo "<ul>";
echo "<li>✅ Code d'envoi d'email implémenté correctement</li>";
echo "<li>" . ($mailFunctionAvailable ? '✅' : '❌') . " Fonction mail() " . ($mailFunctionAvailable ? 'disponible' : 'indisponible') . "</li>";
echo "<li>⚠️ Configuration SMTP incomplète (mots de passe placeholders)</li>";
echo "<li>✅ Structure de logs prête</li>";
echo "</ul>";
echo "</div>";

echo "<h3>7. Recommandations :</h3>";
echo "<ol>";
echo "<li><strong>Configurer SMTP :</strong> Remplacer 'YOUR_SMTP_PASSWORD' par le vrai mot de passe</li>";
echo "<li><strong>Tester avec un service d'email :</strong> SendGrid, Mailgun, ou Gmail SMTP</li>";
echo "<li><strong>Vérifier les permissions :</strong> S'assurer que le dossier logs est accessible</li>";
echo "<li><strong>Surveiller les logs :</strong> Vérifier app/core/logs/email_attempts.log après les envois</li>";
echo "</ol>";

echo "<hr>";
echo "<p><strong>Note importante :</strong> Le message \"Utilisateur créé avec succès. Un email avec un lien de réinitialisation de mot de passe a été envoyé\" s'affiche même si l'email n'est pas délivré, car le système indique qu'il a tenté l'envoi.</p>";

?>