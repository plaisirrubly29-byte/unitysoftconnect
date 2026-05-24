<?php
/**
 * Test Password Reset Token and Login Functionality
 */
require_once 'app/config/config.php';
require_once 'app/config/Database.php';

echo "<h2>🔍 Test du Jeton de Réinitialisation et Connexion</h2>";

$testToken = '0387c32463bd0d1ef9e313bd30ebc41388b342252224a0dfab47a09e3e8a4288b9f968a331e17f9954767339415ca779a12e';

try {
    $conn = getPDO();
    
    echo "<h3>1. Vérification du Jeton :</h3>";
    
    // Check if token exists and is not expired
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$testToken]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reset) {
        echo "<p style='color: green;'>✅ Jeton valide trouvé</p>";
        echo "<p><strong>Email:</strong> " . htmlspecialchars($reset['email']) . "</p>";
        echo "<p><strong>Expiration:</strong> " . htmlspecialchars($reset['expires_at']) . "</p>";
        
        // Get user info
        $stmt = $conn->prepare("SELECT id_utilisateur, nom, email, first_login_required FROM utilisateur WHERE email = ?");
        $stmt->execute([$reset['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<p style='color: green;'>✅ Utilisateur trouvé</p>";
            echo "<p><strong>Nom:</strong> " . htmlspecialchars($user['nom']) . "</p>";
            echo "<p><strong>First Login Required:</strong> " . ($user['first_login_required'] ? '<span style="color: orange;">OUI</span>' : '<span style="color: green;">NON</span>') . "</p>";
            
            echo "<h3>2. Test de Réinitialisation avec Mot de Passe de Test :</h3>";
            
            $testPassword = "TestPassword123!";
            $hashedPassword = password_hash($testPassword, PASSWORD_DEFAULT);
            
            // Simulate password reset
            $stmt = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ?, first_login_required = 0 WHERE email = ?");
            $updateResult = $stmt->execute([$hashedPassword, $reset['email']]);
            
            if ($updateResult) {
                echo "<p style='color: green;'>✅ Mot de passe mis à jour avec succès</p>";
                echo "<p><strong>Mot de passe test:</strong> " . htmlspecialchars($testPassword) . "</p>";
                
                // Verify password works
                $stmt = $conn->prepare("SELECT mot_de_passe, first_login_required FROM utilisateur WHERE email = ?");
                $stmt->execute([$reset['email']]);
                $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($updatedUser) {
                    $passwordVerified = password_verify($testPassword, $updatedUser['mot_de_passe']);
                    $firstLoginFixed = $updatedUser['first_login_required'] == 0;
                    
                    if ($passwordVerified) {
                        echo "<p style='color: green;'>✅ Mot de passe vérifié avec succès</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Échec de vérification du mot de passe</p>";
                    }
                    
                    if ($firstLoginFixed) {
                        echo "<p style='color: green;'>✅ first_login_required = 0 (pas de redirection forcée)</p>";
                    } else {
                        echo "<p style='color: orange;'>⚠ first_login_required = {$updatedUser['first_login_required']}</p>";
                    }
                    
                    echo "<h3>3. Test de Connexion :</h3>";
                    
                    // Test login simulation
                    $stmt = $conn->prepare("SELECT id_utilisateur, mot_de_passe, first_login_required FROM utilisateur WHERE email = ?");
                    $stmt->execute([$reset['email']]);
                    $loginUser = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($loginUser) {
                        $canLogin = password_verify($testPassword, $loginUser['mot_de_passe']) && $loginUser['first_login_required'] == 0;
                        
                        if ($canLogin) {
                            echo "<p style='color: green; font-size: 1.2em;'>✅ CONNEXION POSSIBLE !</p>";
                            echo "<p>L'utilisateur peut se connecter avec ce mot de passe.</p>";
                        } else {
                            echo "<p style='color: red;'>❌ Connexion impossible</p>";
                            if (!$password_verify($testPassword, $loginUser['mot_de_passe'])) {
                                echo "<p>- Mot de passe incorrect</p>";
                            }
                            if ($loginUser['first_login_required'] != 0) {
                                echo "<p>- Redirection first_login_required nécessaire</p>";
                            }
                        }
                    }
                }
            } else {
                echo "<p style='color: red;'>❌ Échec de mise à jour du mot de passe</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Utilisateur non trouvé</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Jeton invalide ou expiré</p>";
        echo "<p>Le jeton peut avoir expiré ou déjà été utilisé.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>📋 Instructions :</h3>";
echo "<ol>";
echo "<li>Visitez le lien de réinitialisation avec le jeton</li>";
echo "<li>Entrez le mot de passe: <strong>TestPassword123!</strong></li>";
echo "<li>Cliquez sur 'Réinitialiser le mot de passe'</li>";
echo "<li>Vous devriez voir un message de succès</li>";
echo "<li>Allez à la page de connexion et testez avec cet email et le nouveau mot de passe</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>