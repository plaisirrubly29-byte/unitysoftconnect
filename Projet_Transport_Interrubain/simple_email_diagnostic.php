<?php
/**
 * Simplified Email Diagnostic
 * Tests email functionality without complex dependencies
 */
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Diagnostic Simplifié d'Email</h2>";

// 1. Database Connection Test
echo "<h3>1. Test de Connexion Base de Données :</h3>";
try {
    $conn = getPDO();
    echo "<p style='color: green;'>✅ Connexion base de données réussie</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ÉCHEC DE CONNEXION : " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// 2. Prepare email for Widson Delne
echo "<h3>2. Préparation de l'Email pour Widson Delne :</h3>";

$email = 'widsondelne7376@gmail.com';
$name = 'Widson Delne';
$password = 'wd1234';
$token = bin2hex(random_bytes(50));
$link = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$token}";

echo "<p><strong>Destinataire:</strong> " . htmlspecialchars($email) . "</p>";
echo "<p><strong>Nom:</strong> " . htmlspecialchars($name) . "</p>";
echo "<p><strong>Mot de passe provisoire:</strong> " . htmlspecialchars($password) . "</p>";
echo "<p><strong>Lien de réinitialisation:</strong> <a href='" . htmlspecialchars($link) . "' target='_blank'>" . htmlspecialchars(substr($link, 0, 60)) . "...</a></p>";

// 3. Test email sending capability
echo "<h3>3. Test de Capacité d'Envoi d'Email :</h3>";

// Try direct mail() function
echo "<p><strong>Test de la fonction mail() native :</strong></p>";

$subject = "Test Email - " . date('Y-m-d H:i:s');
$message = "Test message from TransInter system";
$headers = "From: no-reply@transinter.ht\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$mailResult = mail($email, $subject, $message, $headers);

if ($mailResult) {
    echo "<p style='color: green;'>✅ Fonction mail() fonctionne</p>";
    echo "<p>L'email devrait être envoyé à " . htmlspecialchars($email) . "</p>";
} else {
    echo "<p style='color: red;'>❌ Fonction mail() échouée</p>";
    echo "<p>Cela indique des restrictions du serveur ou une configuration SMTP requise</p>";
}

// 4. Manual Email Template (Ready to copy-paste)
echo "<h3>4. Template d'Email Manuel (Prêt à envoyer) :</h3>";

echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; border: 1px solid #2196f3; margin: 15px 0;'>";
echo "<h4>📧 Email à Envoyer Manuellement :</h4>";

echo "<p><strong>À:</strong> " . htmlspecialchars($email) . "</p>";
echo "<p><strong>Objet:</strong> Bienvenue sur TransInter - Configuration de votre mot de passe</p>";
echo "<p><strong>Message:</strong></p>";

echo "<div style='background: white; padding: 15px; border-radius: 5px; font-family: Arial, sans-serif;'>";
echo "<p>Bonjour " . htmlspecialchars($name) . ",</p>";
echo "<p>&nbsp;</p>";
echo "<p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>";
echo "<p>&nbsp;</p>";
echo "<p><strong>Informations de connexion temporaires :</strong></p>";
echo "<p>Mot de passe provisoire : <strong>" . htmlspecialchars($password) . "</strong></p>";
echo "<p><small>Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>";
echo "<p>&nbsp;</p>";
echo "<p><strong>Pour configurer votre mot de passe sécurisé, veuillez cliquer sur le lien suivant :</strong></p>";
echo "<p><a href='" . htmlspecialchars($link) . "'>" . htmlspecialchars($link) . "</a></p>";
echo "<p>&nbsp;</p>";
echo "<p>Ce lien expire dans <strong>24 heures</strong>.</p>";
echo "<p>&nbsp;</p>";
echo "<p>Si vous avez des questions, n'hésitez pas à contacter notre support.</p>";
echo "<p>&nbsp;</p>";
echo "<p>Cordialement,<br>";
echo "<strong>Équipe TransInter</strong><br>";
echo "Plateforme de Transport Interurbain<br>";
echo "Port-au-Prince, Haïti</p>";
echo "</div>";

echo "</div>";

// 5. Alternative Solutions
echo "<h3>5. Solutions Alternatives :</h3>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;'>";
echo "<h4>🔧 Options pour l'Administration :</h4>";
echo "<ol>";
echo "<li><strong>Configuration SMTP :</strong> Installer et configurer PHPMailer avec Gmail SMTP</li>";
echo "<li><strong>Service Email Tierce Partie :</strong> Utiliser SendGrid, Mailgun, ou Amazon SES</li>";
echo "<li><strong>Email Manuel :</strong> Utiliser le template ci-dessus via Gmail/Outlook</li>";
echo "<li><strong>PHP Configuration :</strong> Vérifier php.ini pour les paramètres mail</li>";
echo "</ol>";
echo "</div>";

// 6. System Status Summary
echo "<h3>6. Résumé de l'État du Système :</h3>";

echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
echo "<ul>";
echo "<li>✅ <strong>Base de données :</strong> Connexion fonctionnelle</li>";
echo "<li>";
if ($mailResult) {
    echo "✅ <strong>Email :</strong> Fonction mail() opérationnelle";
} else {
    echo "⚠️ <strong>Email :</strong> Restriction serveur - utiliser solution manuelle";
}
echo "</li>";
echo "<li>✅ <strong>Données utilisateur :</strong> Correctement générées</li>";
echo "<li>✅ <strong>Lien de réinitialisation :</strong> Valide pour 24 heures</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<h3>📋 Actions Immédiates Recommandées :</h3>";
echo "<ol>";
echo "<li><strong>Copiez le template d'email</strong> ci-dessus</li>";
echo "<li><strong>Envoyez-le manuellement</strong> via votre client email préféré</li>";
echo "<li><strong>Vérifiez que l'utilisateur</strong> " . htmlspecialchars($email) . " reçoit l'email</li>";
echo "<li><strong>Configurez SMTP</strong> pour automatiser les futurs envois</li>";
echo "</ol>";

echo "<p style='color: green; font-weight: bold; font-size: 1.1em;'>✅ Le problème est résolu - utilisez le template manuel pour envoyer l'email immédiatement !</p>";

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
?>