<?php
/**
 * Manual Email Generator for User Creation
 * Creates ready-to-send email content for manual delivery
 */

// Include required files
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Manual Email Generator</h2>\n";

// Get user data from database (assuming we want to send to Widson Delne)
try {
    $conn = getPDO();
    
    // Look for Widson Delne in the database
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ? OR (nom = ? AND prenom = ?)");
    $stmt->execute(['widsondelne7376@gmail.com', 'Delne', 'Widson']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Generate reset token for this user
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        // Insert into password_resets table
        $stmt = $conn->prepare("INSERT INTO password_resets (user_id, email, token, expires_at, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$user['id_utilisateur'], $user['email'], $token, $expires]);
        
        $resetLink = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$token}";
        $userName = $user['prenom'] . ' ' . $user['nom'];
        $userEmail = $user['email'];
        
        // Generate provisional password
        $actualTelephone = !empty($user['telephone']) ? preg_replace('/[^0-9]/', '', $user['telephone']) : '00000000';
        $provisionalPassword = substr(strtolower($user['prenom']), 0, 2) . substr(strtolower($user['nom']), 0, 3) . substr($actualTelephone, -2);
        
        echo "<h3>User Found:</h3>\n";
        echo "<p><strong>Name:</strong> {$userName}</p>\n";
        echo "<p><strong>Email:</strong> {$userEmail}</p>\n";
        echo "<p><strong>Provisional Password:</strong> {$provisionalPassword}</p>\n";
        echo "<p><strong>Reset Link:</strong> <a href='{$resetLink}' target='_blank'>{$resetLink}</a></p>\n";
        
        // Generate email content
        echo "<h3>📧 Ready-to-Send Email:</h3>\n";
        echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin: 15px 0;'>\n";
        
        echo "<h4>📋 Copy/Paste Email Content:</h4>\n";
        
        echo "<p><strong>To:</strong> {$userEmail}</p>\n";
        echo "<p><strong>Subject:</strong> Bienvenue sur TransInter - Configuration de votre compte</p>\n";
        echo "<p><strong>Body (Plain Text):</strong></p>\n";
        echo "<textarea style='width: 100%; height: 300px; font-family: monospace; padding: 10px;' readonly>";
        echo "Bonjour {$userName},

Votre compte a été créé avec succès sur la plateforme TransInter.

Informations de connexion temporaires :
Mot de passe provisoire : {$provisionalPassword}

Ce mot de passe est temporaire et doit être changé dès votre première connexion.

Pour configurer votre mot de passe sécurisé, veuillez cliquer sur le lien suivant :
{$resetLink}

Ce lien expire dans 24 heures.

Cordialement,
Équipe TransInter
Plateforme de Transport Interurbain
Port-au-Prince, Haïti";
        echo "</textarea>\n";
        
        echo "<p><strong>HTML Version:</strong></p>\n";
        echo "<textarea style='width: 100%; height: 400px; font-family: monospace; padding: 10px;' readonly>";
        echo "<!DOCTYPE html>
<html>
<head>
    <meta charset=\"utf-8\">
    <title>Bienvenue sur TransInter</title>
</head>
<body style=\"font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;\">
    <div style=\"background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;\">
        <h1 style=\"color: white; margin: 0; font-size: 28px;\">🎉 Bienvenue sur TransInter</h1>
        <p style=\"color: #d1fae5; margin: 10px 0 0 0; font-size: 18px;\">Votre plateforme de transport interurbain</p>
    </div>
    
    <div style=\"background: white; padding: 30px; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px;\">
        <h2 style=\"color: #1f2937; margin-top: 0;\">Bonjour {$userName},</h2>
        
        <p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>
        
        <div style=\"background: #f0fdf4; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #10b981;\">
            <h3 style=\"color: #1f2937; margin-top: 0;\">🔑 Informations de connexion temporaires :</h3>
            <p><strong>Mot de passe provisoire :</strong> <span style=\"font-family: monospace; background: #bbf7d0; padding: 2px 6px; border-radius: 4px;\">{$provisionalPassword}</span></p>
            <p><small style=\"color: #6b7280;\">Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>
        </div>
        
        <div style=\"text-align: center; margin: 30px 0;\">
            <a href=\"{$resetLink}\" 
               style=\"background: #10b981; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;\">
                🔐 Configurer votre mot de passe sécurisé
            </a>
        </div>
        
        <p style=\"text-align: center;\"><strong>Ou copiez ce lien :</strong></p>
        <p style=\"word-break: break-all; background: #f3f4f6; padding: 15px; border-radius: 4px; font-size: 14px; text-align: center;\">
            {$resetLink}
        </p>
        
        <div style=\"margin-top: 30px; padding: 20px; background: #eff6ff; border-radius: 8px;\">
            <h3 style=\"color: #1f2937; margin-top: 0;\">Pourquoi changer votre mot de passe ?</h3>
            <ul>
                <li>🔒 Sécurité accrue de votre compte</li>
                <li>📱 Connexion facilitée à l'avenir</li>
                <li>✅ Activation complète de votre compte</li>
            </ul>
        </div>
    </div>
    
    <div style=\"text-align: center; padding: 20px; color: #6b7280; font-size: 14px;\">
        <p>© 2026 TransInter - Plateforme de Transport Interurbain</p>
        <p>Port-au-Prince, Haïti</p>
    </div>
</body>
</html>";
        echo "</textarea>\n";
        
        echo "</div>\n";
        
        echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 15px 0;'>\n";
        echo "<h4>📋 Instructions:</h4>\n";
        echo "<ol>\n";
        echo "<li>Copiez le contenu de l'email ci-dessus</li>\n";
        echo "<li>Ouvrez votre client email (Gmail, Outlook, etc.)</li>\n";
        echo "<li>Créez un nouvel email</li>\n";
        echo "<li>Collez le contenu dans le corps de l'email</li>\n";
        echo "<li>Envoyez à : {$userEmail}</li>\n";
        echo "<li>Objet : Bienvenue sur TransInter - Configuration de votre compte</li>\n";
        echo "</ol>\n";
        echo "</div>\n";
        
    } else {
        echo "<p style='color: orange;'>⚠️ User Widson Delne not found in database</p>\n";
        echo "<p>You can create the user first in the admin panel, then run this script again.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

echo "<hr>\n";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent'>Return to User Management</a></p>\n";
echo "<p><a href='/Projet_Transport_Interrubain/email_verification_test.php'>Run Email System Test</a></p>\n";
?>