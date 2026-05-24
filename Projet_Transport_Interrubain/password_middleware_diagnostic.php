<?php
// Password Change Middleware Fix
echo "<h2>Réparation du Middleware de Vérification de Mot de Passe</h2>";

try {
    require_once __DIR__ . '/app/config/Database.php';
    $conn = getPDO();
    
    echo "<h3>1. Vérification de la connexion :</h3>";
    echo "<p style='color: green;'>✓ Connexion base de données établie</p>";
    
    echo "<h3>2. Test de la requête problématique :</h3>";
    
    // Test the exact query that's failing
    $testUserId = 1; // Test with a known user ID
    
    try {
        $stmt = $conn->prepare("SELECT first_login_required FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$testUserId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✓ Requête SELECT first_login_required fonctionnelle</p>";
            echo "<p>Valeur trouvée: " . var_export($result['first_login_required'], true) . "</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Aucun utilisateur trouvé avec ID {$testUserId}</p>";
            
            // Try with different user IDs
            $stmt = $conn->query("SELECT id_utilisateur, first_login_required FROM utilisateur LIMIT 3");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($users) {
                echo "<p>Utilisateurs trouvés :</p>";
                echo "<ul>";
                foreach ($users as $user) {
                    echo "<li>ID: {$user['id_utilisateur']} - first_login_required: " . var_export($user['first_login_required'], true) . "</li>";
                }
                echo "</ul>";
                
                // Test with first user
                $firstUserId = $users[0]['id_utilisateur'];
                $stmt = $conn->prepare("SELECT first_login_required FROM utilisateur WHERE id_utilisateur = ?");
                $stmt->execute([$firstUserId]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                echo "<p style='color: green;'>✓ Test avec utilisateur ID {$firstUserId}: " . var_export($result['first_login_required'], true) . "</p>";
            } else {
                echo "<p style='color: red;'>✗ Aucun utilisateur dans la base de données</p>";
            }
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur de requête: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        // Check if column really exists
        echo "<h3>3. Vérification de la structure :</h3>";
        $stmt = $conn->query("SHOW COLUMNS FROM utilisateur LIKE 'first_login_required'");
        $column = $stmt->fetch();
        
        if ($column) {
            echo "<p style='color: green;'>✓ Colonne 'first_login_required' existe</p>";
            echo "<p>Type: " . htmlspecialchars($column['Type']) . "</p>";
            echo "<p>Null: " . htmlspecialchars($column['Null']) . "</p>";
            echo "<p>Default: " . htmlspecialchars($column['Default'] ?? 'NULL') . "</p>";
        } else {
            echo "<p style='color: red;'>✗ Colonne 'first_login_required' introuvable</p>";
            
            // Offer to add it
            echo "<h4>Solution :</h4>";
            echo "<p>Exécutez cette commande SQL :</p>";
            echo "<pre>ALTER TABLE utilisateur ADD COLUMN first_login_required TINYINT(1) DEFAULT 1;</pre>";
        }
    }
    
    echo "<h3>4. Solutions possibles :</h3>";
    echo "<ol>";
    echo "<li><strong>Cache PHP :</strong> Redémarrez le service PHP dans votre panel Hostinger</li>";
    echo "<li><strong>Connexion différente :</strong> Vérifiez que tous les scripts utilisent la même configuration</li>";
    echo "<li><strong>Permissions :</strong> Assurez-vous que l'utilisateur MySQL a accès à cette colonne</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur de connexion: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>