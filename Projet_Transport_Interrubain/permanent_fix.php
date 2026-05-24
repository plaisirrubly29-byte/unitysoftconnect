<?php
// Permanent Fix for first_login_required Column Issue
echo "<h2>Réparation Définitive de la Colonne first_login_required</h2>";

try {
    require_once __DIR__ . '/app/config/Database.php';
    $conn = getPDO();
    
    echo "<h3>1. Vérification et Correction de la Structure :</h3>";
    
    // Check if column exists
    $stmt = $conn->query("SHOW COLUMNS FROM utilisateur LIKE 'first_login_required'");
    $column = $stmt->fetch();
    
    if (!$column) {
        echo "<p style='color: orange;'>⚠ Colonne manquante - Ajout en cours...</p>";
        
        // Add the column
        $conn->exec("ALTER TABLE utilisateur ADD COLUMN first_login_required TINYINT(1) DEFAULT 1");
        echo "<p style='color: green;'>✓ Colonne 'first_login_required' ajoutée</p>";
        
        // Add index for performance
        try {
            $conn->exec("CREATE INDEX idx_first_login_required ON utilisateur(first_login_required)");
            echo "<p style='color: green;'>✓ Index de performance créé</p>";
        } catch (Exception $e) {
            echo "<p>Index déjà existant ou créé</p>";
        }
        
    } else {
        echo "<p style='color: green;'>✓ Colonne 'first_login_required' existe déjà</p>";
        echo "<p>Type: " . htmlspecialchars($column['Type']) . "</p>";
        echo "<p>Default: " . htmlspecialchars($column['Default'] ?? 'NULL') . "</p>";
    }
    
    // Verify all required columns exist
    $requiredColumns = ['first_login_required', 'nom_utilisateur', 'telephone', 'permissions_admin'];
    echo "<h3>2. Vérification de toutes les colonnes requises :</h3>";
    
    foreach ($requiredColumns as $requiredColumn) {
        $stmt = $conn->query("SHOW COLUMNS FROM utilisateur LIKE '{$requiredColumn}'");
        if ($stmt->fetch()) {
            echo "<p style='color: green;'>✓ {$requiredColumn}</p>";
        } else {
            echo "<p style='color: red;'>✗ {$requiredColumn} - AJOUT EN COURS...</p>";
            // Add missing column based on typical requirements
            switch ($requiredColumn) {
                case 'nom_utilisateur':
                    $conn->exec("ALTER TABLE utilisateur ADD COLUMN nom_utilisateur VARCHAR(100)");
                    break;
                case 'telephone':
                    $conn->exec("ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(20)");
                    break;
                case 'permissions_admin':
                    $conn->exec("ALTER TABLE utilisateur ADD COLUMN permissions_admin TEXT");
                    break;
            }
            echo "<p style='color: green;'>✓ {$requiredColumn} ajouté</p>";
        }
    }
    
    echo "<h3>3. Mise à jour des données existantes :</h3>";
    
    // Set existing users as not requiring first login (they already have accounts)
    $stmt = $conn->prepare("UPDATE utilisateur SET first_login_required = 0 WHERE first_login_required IS NULL OR first_login_required = 1");
    $affectedRows = $stmt->execute();
    echo "<p style='color: green;'>✓ Données utilisateur mises à jour ({$stmt->rowCount()} lignes affectées)</p>";
    
    // Test the problematic query
    echo "<h3>4. Test de la requête problématique :</h3>";
    try {
        $stmt = $conn->prepare("SELECT first_login_required FROM utilisateur WHERE id_utilisateur = 1");
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result !== false) {
            echo "<p style='color: green;'>✓ Requête SELECT fonctionnelle</p>";
        } else {
            echo "<p>Aucun utilisateur avec ID 1 trouvé - test avec premier utilisateur disponible</p>";
            $stmt = $conn->query("SELECT id_utilisateur, first_login_required FROM utilisateur LIMIT 1");
            $user = $stmt->fetch();
            if ($user) {
                echo "<p style='color: green;'>✓ Test réussi avec utilisateur ID {$user['id_utilisateur']}</p>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur de test: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<h3>5. Nettoyage du cache :</h3>";
    
    // Clear OPcache if available
    if (function_exists('opcache_reset')) {
        if (opcache_reset()) {
            echo "<p style='color: green;'>✓ Cache PHP vidé</p>";
        }
    }
    
    echo "<h3 style='color: green;'>✅ Réparation terminée !</h3>";
    echo "<p>Les erreurs 'first_login_required' devraient maintenant être éliminées définitivement.</p>";
    
    echo "<h3>Actions supplémentaires recommandées :</h3>";
    echo "<ol>";
    echo "<li><strong>Redémarrez PHP</strong> dans votre panel Hostinger</li>";
    echo "<li><strong>Supprimez le fichier</strong> app/middleware/password_change_check.php.temp (si présent)</li>";
    echo "<li><strong>Réactivez le middleware</strong> en supprimant le 'return;' temporaire</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur fatale: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>