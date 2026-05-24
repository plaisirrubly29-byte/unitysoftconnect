<?php
/**
 * Password Reset Flow Diagnostic
 * Tests the complete password reset process to identify login issues
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔐 Diagnostic du Flux de Réinitialisation de Mot de Passe</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Vérification de la Base de Données :</h3>";
    
    // Check if password_resets table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
    $tableExists = $stmt->rowCount() > 0;
    echo "<p>✅ Table password_resets : " . ($tableExists ? '<span style="color: green;">EXISTE</span>' : '<span style="color: red;">MANQUANTE</span>') . "</p>";
    
    // Check if first_login_required column exists
    $stmt = $conn->query("SHOW COLUMNS FROM `utilisateur` LIKE 'first_login_required'");
    $columnExists = $stmt->rowCount() > 0;
    echo "<p>✅ Colonne first_login_required : " . ($columnExists ? '<span style="color: green;">EXISTE</span>' : '<span style="color: red;">MANQUANTE</span>') . "</p>";
    
    echo "<h3>2. Test de Hachage de Mot de Passe :</h3>";
    
    // Test password hashing and verification
    $testPassword = "TestPassword123!";
    $hashedPassword = password_hash($testPassword, PASSWORD_DEFAULT);
    
    echo "<p>Mot de passe test : <strong>" . htmlspecialchars($testPassword) . "</strong></p>";
    echo "<p>Mot de passe hashé : <code>" . htmlspecialchars($hashedPassword) . "</code></p>";
    
    // Test verification
    $verificationResult = password_verify($testPassword, $hashedPassword);
    echo "<p>Vérification : " . ($verificationResult ? '<span style="color: green;">✅ SUCCÈS</span>' : '<span style="color: red;">❌ ÉCHEC</span>') . "</p>";
    
    // Test with wrong password
    $wrongVerification = password_verify("WrongPassword", $hashedPassword);
    echo "<p>Vérification mot de passe erroné : " . ($wrongVerification ? '<span style="color: red;">❌ SUCCÈS (problème!)</span>' : '<span style="color: green;">✅ ÉCHEC (correct)</span>') . "</p>";
    
    echo "<h3>3. Analyse des Utilisateurs Récents :</h3>";
    
    // Get recently created users who might have had password resets
    $stmt = $conn->prepare("SELECT u.id_utilisateur, u.nom, u.email, u.rôle, u.mot_de_passe, u.first_login_required FROM utilisateur u ORDER BY u.id_utilisateur DESC LIMIT 10");
    $stmt->execute();
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($recentUsers) {
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>First Login Required</th><th>Test Mot de Passe</th></tr>";
        
        foreach ($recentUsers as $user) {
            // Test if password hash looks valid
            $passwordLooksValid = strlen($user['mot_de_passe']) > 30 && substr($user['mot_de_passe'], 0, 4) === '$2y$';
            $firstLoginStatus = $user['first_login_required'] ? '<span style="color: orange;">OUI</span>' : '<span style="color: green;">NON</span>';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id_utilisateur']) . "</td>";
            echo "<td>" . htmlspecialchars($user['nom']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . ucfirst(htmlspecialchars($user['rôle'])) . "</td>";
            echo "<td>{$firstLoginStatus}</td>";
            echo "<td>" . ($passwordLooksValid ? '<span style="color: green;">Valide</span>' : '<span style="color: red;">Invalide</span>') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun utilisateur récent trouvé</p>";
    }
    
    echo "<h3>4. Vérification des Jetons de Réinitialisation Actifs :</h3>";
    
    if ($tableExists) {
        $stmt = $conn->prepare("
            SELECT pr.*, u.nom as user_name
            FROM password_resets pr
            LEFT JOIN utilisateur u ON pr.email = u.email
            WHERE pr.expires_at > NOW()
            ORDER BY pr.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $activeTokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($activeTokens) {
            echo "<p>Jeton(s) de réinitialisation actif(s) :</p>";
            echo "<table border='1' cellpadding='8' cellspacing='0'>";
            echo "<tr><th>Email</th><th>Nom Utilisateur</th><th>Expiration</th><th>Créé</th></tr>";
            
            foreach ($activeTokens as $token) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($token['email']) . "</td>";
                echo "<td>" . htmlspecialchars($token['user_name'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($token['expires_at']) . "</td>";
                echo "<td>" . htmlspecialchars($token['created_at']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ Aucun jeton de réinitialisation actif</p>";
        }
    }
    
    echo "<h3>5. Simulation de Réinitialisation de Mot de Passe :</h3>";
    
    // Simulate the password reset process
    if (!empty($recentUsers)) {
        $testUser = $recentUsers[0]; // Take the most recent user
        echo "<p>Simulation avec utilisateur : <strong>" . htmlspecialchars($testUser['nom']) . "</strong></p>";
        
        // Generate test token
        $testToken = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        echo "<p>Jeton test généré : <code>" . htmlspecialchars($testToken) . "</code></p>";
        echo "<p>Expiration : " . htmlspecialchars($expires) . "</p>";
        
        // Test the reset process
        $newPassword = "NewTestPass123!";
        $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        echo "<p>Nouveau mot de passe : <strong>" . htmlspecialchars($newPassword) . "</strong></p>";
        echo "<p>Nouveau mot de passe hashé : <code>" . htmlspecialchars($hashedNewPassword) . "</code></p>";
        
        // Test verification of new password
        $newPasswordWorks = password_verify($newPassword, $hashedNewPassword);
        echo "<p>Vérification nouveau mot de passe : " . ($newPasswordWorks ? '<span style="color: green;">✅ SUCCÈS</span>' : '<span style="color: red;">❌ ÉCHEC</span>') . "</p>";
        
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7; margin-top: 15px;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>ℹ️ Processus Typique de Réinitialisation :</h4>";
        echo "<ol style='color: #856404; margin: 0;'>";
        echo "<li>Admin clique 'Réinitialiser le mot de passe'</li>";
        echo "<li>Système génère un jeton et l'envoie par email</li>";
        echo "<li>Utilisateur clique sur le lien et définit un nouveau mot de passe</li>";
        echo "<li>Système met à jour le mot de passe et first_login_required = FALSE</li>";
        echo "<li>Utilisateur peut se connecter avec le nouveau mot de passe</li>";
        echo "</ol>";
        echo "</div>";
    }
    
    echo "<h3>6. Solutions Recommandées :</h3>";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
    echo "<ul style='color: #155724; margin: 0;'>";
    echo "<li><strong>Vérifier le jeton :</strong> S'assurer que le lien de réinitialisation est valide et non expiré</li>";
    echo "<li><strong>Confirmer le mot de passe :</strong> Demander à l'utilisateur de vérifier qu'il tape correctement le nouveau mot de passe</li>";
    echo "<li><strong>Tester la connexion :</strong> Essayer de se connecter immédiatement après la réinitialisation</li>";
    echo "<li><strong>Vérifier first_login_required :</strong> Doit être FALSE après réinitialisation réussie</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>Note :</strong> Ce diagnostic aide à identifier les problèmes potentiels dans le flux de réinitialisation de mot de passe.</p>";
?>