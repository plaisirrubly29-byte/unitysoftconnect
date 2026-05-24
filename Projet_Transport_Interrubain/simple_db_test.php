<?php
// Simple database connection test with new configuration
echo "<h2>Test de connexion avec nouvelle configuration</h2>";

// Force load the new configuration
require_once __DIR__ . '/app/config/config.php';

echo "<h3>Configuration actuelle :</h3>";
echo "<ul>";
echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "</li>";
echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "</li>";
echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : 'NOT DEFINED') . "</li>";
echo "<li>DB_PASS: " . (defined('DB_PASS') ? (DB_PASS === '' ? '(vide)' : '***') : 'NOT DEFINED') . "</li>";
echo "</ul>";

// Test direct connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<p style='color: green;'>✓ Connexion réussie!</p>";
    
    // Test if the utilisateur table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'utilisateur'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'utilisateur' existe</p>";
        
        // Test user creation
        $testEmail = 'test_' . time() . '@example.com';
        $stmt = $pdo->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, rôle, statut, nom_utilisateur, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute(['Test', 'User', $testEmail, password_hash('test123', PASSWORD_DEFAULT), 'agent', 1, 'testuser', false]);
        
        if ($result) {
            $userId = $pdo->lastInsertId();
            echo "<p style='color: green;'>✓ Insertion utilisateur réussie (ID: $userId)</p>";
            
            // Clean up
            $stmt = $pdo->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            echo "<p style='color: green;'>✓ Nettoyage réussi</p>";
            
            echo "<h3 style='color: green;'>✅ Tout fonctionne correctement!</h3>";
            echo "<p>Le problème d'enregistrement d'utilisateur devrait être résolu.</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Table 'utilisateur' introuvable</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Échec de connexion: " . htmlspecialchars($e->getMessage()) . "</p>";
    
    // Check if it's a database doesn't exist error
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<p><strong>Problème:</strong> La base de données '" . DB_NAME . "' n'existe pas.</p>";
        echo "<p><strong>Solution:</strong> Créez la base de données ou utilisez une base existante.</p>";
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<p><strong>Problème:</strong> Identifiants de connexion incorrects.</p>";
        echo "<p><strong>Solution:</strong> Vérifiez les paramètres dans app/config/config.php</p>";
    }
}

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
?>