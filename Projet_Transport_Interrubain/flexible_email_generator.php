<?php
/**
 * Flexible Manual Email Generator
 * Works with any user in the database
 */

// Include required files
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📧 Flexible Manual Email Generator</h2>\n";

try {
    $conn = getPDO();
    
    // Get all users who need welcome emails (agents and admins)
    $stmt = $conn->prepare("
        SELECT u.*, c.nom as compagnie_nom 
        FROM utilisateur u 
        LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
        WHERE u.rôle IN ('agent', 'admin') 
        ORDER BY u.nom, u.prenom
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<p style='color: orange;'>⚠️ No users found in the database</p>\n";
        exit;
    }
    
    echo "<h3>Available Users:</h3>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<thead>\n";
    echo "<tr>\n";
    echo "<th>ID</th>\n";
    echo "<th>Name</th>\n";
    echo "<th>Email</th>\n";
    echo "<th>Role</th>\n";
    echo "<th>Company</th>\n";
    echo "<th>Action</th>\n";
    echo "</tr>\n";
    echo "</thead>\n";
    echo "<tbody>\n";
    
    foreach ($users as $user) {
        $fullName = $user['prenom'] . ' ' . $user['nom'];
        $companyName = $user['compagnie_nom'] ?? 'N/A';
        
        echo "<tr>\n";
        echo "<td>{$user['id_utilisateur']}</td>\n";
        echo "<td>" . htmlspecialchars($fullName) . "</td>\n";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>\n";
        echo "<td>" . htmlspecialchars($user['rôle']) . "</td>\n";
        echo "<td>" . htmlspecialchars($companyName) . "</td>\n";
        echo "<td><a href='?user_id={$user['id_utilisateur']}'>Generate Email</a></td>\n";
        echo "</tr>\n";
    }
    
    echo "</tbody>\n";
    echo "</table>\n";
    
    // If a user is selected, generate email for them
    if (isset($_GET['user_id'])) {
        $userId = (int)$_GET['user_id'];
        
        // Find the specific user
        $stmt = $conn->prepare("
            SELECT u.*, c.nom as compagnie_nom 
            FROM utilisateur u 
            LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
            WHERE u.id_utilisateur = ?
        ");
        $stmt->execute([$userId]);
        $selectedUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($selectedUser) {
            // Generate reset token for this user
            $token = bin2hex(random_bytes(50));
            $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Insert or update password reset token
            $stmt = $conn->prepare("
                INSERT INTO password_resets (user_id, email, token, expires_at, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                token = VALUES(token), 
                expires_at = VALUES(expires_at), 
                created_at = NOW()
            ");
            $stmt->execute([$selectedUser['id_utilisateur'], $selectedUser['email'], $token, $expires]);
            
            $resetLink = "https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token={$token}";
            $userName = $selectedUser['prenom'] . ' ' . $selectedUser['nom'];
            $userEmail = $selectedUser['email'];
            $companyName = $selectedUser['compagnie_nom'] ?? 'TransInter';
            
            // Generate provisional password
            $actualTelephone = !empty($selectedUser['telephone']) ? preg_replace('/[^0-9]/', '', $selectedUser['telephone']) : '00000000';
            $provisionalPassword = substr(strtolower($selectedUser['prenom']), 0, 2) . substr(strtolower($selectedUser['nom']), 0, 3) . substr($actualTelephone, -2);
            
            echo "<h3>📧 Email for {$userName}</h3>\n";
            echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin: 15px 0;'>\n";
            
            echo "<h4>📋 Ready-to-Send Email Content:</h4>\n";
            
            echo "<p><strong>To:</strong> {$userEmail}</p>\n";
            echo "<p><strong>Subject:</strong> Bienvenue sur TransInter - Configuration de votre compte</p>\n";
            
            echo "<p><strong>Plain Text Version:</strong></p>\n";
            echo "<textarea style='width: 100%; height: 250px; font-family: monospace; padding: 10px;' readonly>";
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
Plateforme de Transport Interurbain - {$companyName}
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
        
        <div style=\"margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb; text-align: center;\">
            <p style=\"color: #6b7280; font-size: 14px;\">
                Plateforme gérée par {$companyName}<br>
                Port-au-Prince, Haïti
            </p>
        </div>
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
            echo "<p style='color: red;'>❌ User not found</p>\n";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

echo "<hr>\n";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent'>Return to User Management</a></p>\n";
echo "<p><a href='/Projet_Transport_Interrubain/manual_email_generator.php'>Refresh User List</a></p>\n";
?>