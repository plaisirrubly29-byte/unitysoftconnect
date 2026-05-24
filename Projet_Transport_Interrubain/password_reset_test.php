<?php
/**
 * Password Reset Issue Reproduction Test
 * Tests the exact scenario described by the user
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔍 Test de Reproduction du Problème de Réinitialisation</h2>";

try {
    $conn = getPDO();
    
    // Find a test user with first_login_required = TRUE
    $stmt = $conn->prepare("SELECT id_utilisateur, nom, email, rôle, first_login_required FROM utilisateur WHERE first_login_required = 1 LIMIT 1");
    $stmt->execute();
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$testUser) {
        echo "<p style='color: orange;'>⚠️ Aucun utilisateur avec first_login_required = 1 trouvé</p>";
        // Let's create a test user
        echo "<p>Création d'un utilisateur de test...</p>";
        
        $testEmail = "test_" . time() . "@example.com";
        $testName = "TestUser_" . time();
        $testPassword = password_hash("InitialPass123!", PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, first_login_required) VALUES (?, ?, ?, 'agent', 1)");
        $stmt->execute([$testName, $testEmail, $testPassword]);
        
        $userId = $conn->lastInsertId();
        
        $stmt = $conn->prepare("SELECT id_utilisateur, nom, email, rôle, first_login_required FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$userId]);
        $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    echo "<h3>Utilisateur de Test :</h3>";
    echo "<p><strong>Nom :</strong> " . htmlspecialchars($testUser['nom']) . "</p>";
    echo "<p><strong>Email :</strong> " . htmlspecialchars($testUser['email']) . "</p>";
    echo "<p><strong>Statut First Login :</strong> " . ($testUser['first_login_required'] ? '<span style="color: orange;">OUI (problème potentiel)</span>' : '<span style="color: green;">NON (OK)</span>') . "</p>";
    
    echo "<h3>Simulation de Réinitialisation :</h3>";
    
    // Step 1: Generate reset token (like admin would do)
    $token = bin2hex(random_bytes(50));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$testUser['email'], $token, $expires]);
    
    echo "<p>✅ Jeton de réinitialisation généré : <code>" . htmlspecialchars(substr($token, 0, 20)) . "...</code></p>";
    
    // Step 2: Simulate user clicking reset link and setting new password
    $newPassword = "NewPassword123!";
    $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    echo "<p>Nouveau mot de passe : <strong>" . htmlspecialchars($newPassword) . "</strong></p>";
    echo "<p>Mot de passe hashé : <code>" . htmlspecialchars($hashedNewPassword) . "</code></p>";
    
    // Step 3: Execute the exact same query as reset_password.php
    $stmt = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ?, first_login_required = FALSE WHERE email = ?");
    $result = $stmt->execute([$hashedNewPassword, $testUser['email']]);
    
    echo "<p>✅ Requête UPDATE exécutée : " . ($result ? '<span style="color: green;">SUCCÈS</span>' : '<span style="color: red;">ÉCHEC</span>') . "</p>";
    
    // Step 4: Verify the changes
    $stmt = $conn->prepare("SELECT mot_de_passe, first_login_required FROM utilisateur WHERE email = ?");
    $stmt->execute([$testUser['email']]);
    $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>Vérification Après Réinitialisation :</h3>";
    
    if ($updatedUser) {
        // Test password verification
        $passwordWorks = password_verify($newPassword, $updatedUser['mot_de_passe']);
        $firstLoginFixed = !$updatedUser['first_login_required'];
        
        echo "<p><strong>Mot de passe fonctionne :</strong> " . ($passwordWorks ? '<span style="color: green;">✅ OUI</span>' : '<span style="color: red;">❌ NON</span>') . "</p>";
        echo "<p><strong>First login required :</strong> " . ($firstLoginFixed ? '<span style="color: green;">✅ NON (corrigé)</span>' : '<span style="color: red;">❌ OUI (problème)</span>') . "</p>";
        
        if ($passwordWorks && $firstLoginFixed) {
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb; margin-top: 15px;'>";
            echo "<h4 style='margin-top: 0; color: #155724;'>✅ Réinitialisation réussie !</h4>";
            echo "<p>Le processus de réinitialisation fonctionne correctement.</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb; margin-top: 15px;'>";
            echo "<h4 style='margin-top: 0; color: #721c24;'>❌ Problème détecté !</h4>";
            echo "<p>Il y a un problème dans le processus de réinitialisation.</p>";
            echo "</div>";
        }
    } else {
        echo "<p style='color: red;'>❌ Impossible de récupérer l'utilisateur mis à jour</p>";
    }
    
    // Clean up test data
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$testUser['email']]);
    
    echo "<hr>";
    echo "<h3>Conclusion :</h3>";
    echo "<p>Si ce test montre que la réinitialisation fonctionne correctement, le problème pourrait être :</p>";
    echo "<ul>";
    echo "<li>L'utilisateur utilise un ancien lien de réinitialisation expiré</li>";
    echo "<li>Il y a plusieurs comptes avec le même email</li>";
    echo "<li>Le cache du navigateur empêche la connexion</li>";
    echo "<li>L'utilisateur tape incorrectement le nouveau mot de passe</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>