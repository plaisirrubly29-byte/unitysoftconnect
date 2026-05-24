<?php
// Database Migration Script - Add Missing Columns
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Migration de la Base de Données</h2>";
echo "<p>Ajout des colonnes manquantes à la table 'utilisateur'</p>";

try {
    $conn = getPDO();
    
    // Check current table structure
    echo "<h3>1. Structure actuelle de la table 'utilisateur' :</h3>";
    $stmt = $conn->query("DESCRIBE utilisateur");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $existingColumns = [];
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Nom</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        $existingColumns[] = $col['Field'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Define required columns and their definitions
    $requiredColumns = [
        'first_login_required' => "TINYINT(1) DEFAULT 1",
        'nom_utilisateur' => "VARCHAR(100)",
        'telephone' => "VARCHAR(20)",
        'permissions_admin' => "TEXT"
    ];
    
    echo "<h3>2. Ajout des colonnes manquantes :</h3>";
    
    foreach ($requiredColumns as $column => $definition) {
        if (!in_array($column, $existingColumns)) {
            echo "<p>Ajout de la colonne '<strong>{$column}</strong>'...</p>";
            
            try {
                $sql = "ALTER TABLE utilisateur ADD COLUMN {$column} {$definition}";
                $conn->exec($sql);
                echo "<p style='color: green;'>✓ Colonne '{$column}' ajoutée avec succès</p>";
            } catch (Exception $e) {
                echo "<p style='color: red;'>✗ Erreur lors de l'ajout de '{$column}': " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ Colonne '{$column}' existe déjà</p>";
        }
    }
    
    // Verify the changes
    echo "<h3>3. Vérification finale :</h3>";
    $stmt = $conn->query("DESCRIBE utilisateur");
    $newColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Nom</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($newColumns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3 style='color: green;'>✅ Migration terminée !</h3>";
    echo "<p>Les erreurs 'first_login_required' devraient maintenant être résolues.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur fatale: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Testez la gestion des utilisateurs</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>