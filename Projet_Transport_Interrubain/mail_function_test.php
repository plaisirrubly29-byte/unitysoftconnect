<?php
/**
 * Server Mail Function Test
 * Checks if PHP mail() function is available and working
 */

echo "<h2>🔧 Test de la Fonction Mail PHP</h2>";

// Check if mail function exists
echo "<h3>1. Disponibilité de la fonction mail() :</h3>";
if (function_exists('mail')) {
    echo "<p style='color: green;'>✅ La fonction mail() est disponible</p>";
} else {
    echo "<p style='color: red;'>❌ La fonction mail() n'est pas disponible</p>";
    echo "<p>Solution : Configurez un service SMTP ou contactez votre hébergeur</p>";
    exit;
}

// Check PHP configuration
echo "<h3>2. Configuration PHP :</h3>";
echo "<p><strong>Version PHP :</strong> " . phpversion() . "</p>";
echo "<p><strong>Serveur :</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu') . "</p>";

// Test email sending
echo "<h3>3. Test d'Envoi Email :</h3>";

$testEmail = 'widsondelne7376@gmail.com';
$testSubject = 'Test Email TransInter';
$testMessage = 'Ceci est un email de test depuis TransInter. Si vous recevez ce message, le système d\'email fonctionne correctement.';
$headers = [
    'From: TransInter <noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
    'Reply-To: info@transinter.ht',
    'X-Mailer: PHP/' . phpversion(),
    'MIME-Version: 1.0',
    'Content-type: text/plain; charset=UTF-8'
];

$headerString = implode("\r\n", $headers);

echo "<p>Tentative d'envoi à : <strong>{$testEmail}</strong></p>";

// Try to send test email
$mailSent = @mail($testEmail, $testSubject, $testMessage, $headerString);

if ($mailSent) {
    echo "<p style='color: green;'>✅ Email envoyé avec succès !</p>";
    echo "<p>Vérifiez votre boîte de réception et vos spams</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Email non envoyé mais pas d'erreur critique</p>";
    echo "<p>Le système utilisera les logs comme sauvegarde</p>";
}

// Show mail configuration
echo "<h3>4. Configuration Mail PHP :</h3>";
$mailSettings = [
    'sendmail_from',
    'sendmail_path', 
    'SMTP',
    'smtp_port',
    'mail.force_extra_parameters'
];

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Paramètre</th><th>Valeur</th></tr>";

foreach ($mailSettings as $setting) {
    $value = ini_get($setting);
    echo "<tr>";
    echo "<td>{$setting}</td>";
    echo "<td>" . ($value ?: '<em>Vide</em>') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>5. Solutions Alternatives :</h3>";
echo "<ul>";
echo "<li>Configurez PHPMailer avec SMTP (recommandé pour production)</li>";
echo "<li>Contactez votre hébergeur Hostinger pour configurer le mail sortant</li>";
echo "<li>Utilisez un service tiers comme SendGrid ou Mailgun</li>";
echo "<li>Les emails sont toujours enregistrés dans les logs comme sauvegarde</li>";
echo "</ul>";

echo "<h3>Liens Utiles :</h3>";
echo "<ul>";
echo "<li><a href='email_system_diagnostic.php'>Diagnostic Complet Email</a></li>";
echo "<li><a href='admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "</ul>";

?>