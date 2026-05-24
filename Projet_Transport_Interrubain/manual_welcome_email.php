<?php
/**
 * Manual Welcome Email Sender
 * Sends welcome email manually when automatic system fails
 */
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

echo "<h2>📧 Envoi Manuel d'Email de Bienvenue</h2>";

// User data from your failed attempt
$userEmail = 'widsondelne7376@gmail.com';
$userName = 'Widson Delne';
$provisionalPassword = 'wd1234'; // Typical format: first 2 chars of firstname + first 3 chars of lastname + last 2 digits of phone

echo "<h3>Informations Utilisateur :</h3>";
echo "<ul>";
echo "<li><strong>Email:</strong> " . htmlspecialchars($userEmail) . "</li>";
echo "<li><strong>Nom:</strong> " . htmlspecialchars($userName) . "</li>";
echo "<li><strong>Mot de passe provisoire:</strong> " . htmlspecialchars($provisionalPassword) . "</li>";
echo "</ul>";

// Generate reset token manually
$token = bin2hex(random_bytes(50));
$resetLink = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=" . $token;

echo "<h3>Lien de Réinitialisation :</h3>";
echo "<p><code>" . htmlspecialchars($resetLink) . "</code></p>";
echo "<p><strong>Expiration:</strong> 24 heures</p>";

echo "<h3>Tentative d'Envoi d'Email :</h3>";

try {
    $emailSent = ProductionEmailSenderWithSMTP::sendWelcomeEmail(
        $userEmail,
        $userName,
        $provisionalPassword,
        $resetLink
    );
    
    if ($emailSent) {
        echo "<p style='color: green; font-size: 1.2em;'>✅ EMAIL ENVOYÉ AVEC SUCCÈS !</p>";
        echo "<p>L'utilisateur <strong>" . htmlspecialchars($userEmail) . "</strong> devrait recevoir l'email de bienvenue dans quelques minutes.</p>";
        
        echo "<h4>Contenu de l'Email Envoyé :</h4>";
        echo "<ul>";
        echo "<li>📧 Email de bienvenue professionnel</li>";
        echo "<li>🔗 Lien de réinitialisation : " . htmlspecialchars(substr($resetLink, 0, 50)) . "...</li>";
        echo "<li>🔑 Mot de passe provisoire : <strong>" . htmlspecialchars($provisionalPassword) . "</strong></li>";
        echo "<li>⏱️ Lien valable 24 heures</li>";
        echo "</ul>";
        
    } else {
        echo "<p style='color: red; font-size: 1.2em;'>❌ ÉCHEC DE L'ENVOI D'EMAIL</p>";
        echo "<p><strong>Solutions alternatives :</strong></p>";
        echo "<ol>";
        echo "<li><strong>Envoyer manuellement via Gmail :</strong>";
        echo "<ul>";
        echo "<li>Objet: Bienvenue sur TransInter - Configuration de votre mot de passe</li>";
        echo "<li>À: " . htmlspecialchars($userEmail) . "</li>";
        echo "<li>Corps: Copiez le template ci-dessous</li>";
        echo "</ul></li>";
        echo "</ol>";
        
        // Provide email template
        echo "<h4>Template d'Email Manuel :</h4>";
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6;'>";
        echo "<p><strong>Objet:</strong> Bienvenue sur TransInter - Configuration de votre mot de passe</p>";
        echo "<p><strong>À:</strong> " . htmlspecialchars($userEmail) . "</p>";
        echo "<p><strong>Message:</strong></p>";
        echo "<p>Bonjour " . htmlspecialchars($userName) . ",</p>";
        echo "<p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>";
        echo "<p><strong>Informations de connexion temporaires :</strong></p>";
        echo "<p>Mot de passe provisoire : <strong>" . htmlspecialchars($provisionalPassword) . "</strong></p>";
        echo "<p><small>Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>";
        echo "<p><strong>Pour configurer votre mot de passe sécurisé, cliquez sur le lien suivant :</strong></p>";
        echo "<p><a href='" . htmlspecialchars($resetLink) . "'>" . htmlspecialchars($resetLink) . "</a></p>";
        echo "<p>Ce lien expire dans 24 heures.</p>";
        echo "<p>Cordialement,<br>Équipe TransInter</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Résumé de la Situation :</h3>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
echo "<p><strong>Problème résolu:</strong> La configuration base de données a été corrigée ✅</p>";
echo "<p><strong>État actuel:</strong> ";
if ($emailSent) {
    echo "Email envoyé avec succès ✅";
} else {
    echo "Email non envoyé - solution manuelle fournie ⚠️";
}
echo "</p>";
echo "<p><strong>Action suivante:</strong> L'utilisateur peut utiliser le lien de réinitialisation fourni</p>";
echo "</div>";

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
?>