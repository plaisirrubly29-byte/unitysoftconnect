<?php
// Database Structure Diagnostic for User Management Error
session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Diagnostic de la Structure de Base de Données</h2>";
echo "<p>Analyse de l'erreur : 'Problème de structure de base de données'</p>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Vérification de la table 'utilisateur' :</h3>";
    
    // Check if utilisateur table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'utilisateur'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>✗ Table 'utilisateur' introuvable</p>";
        exit;
    }
    echo "<p style='color: green;'>✓ Table 'utilisateur' existe</p>";
    
    // Get table structure
    $stmt = $conn->query("DESCRIBE utilisateur");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Structure actuelle :</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Nom</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $columnNames = [];
    foreach ($columns as $col) {
        $columnNames[] = $col['Field'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>2. Vérification des colonnes requises :</h3>";
    
    $requiredColumns = [
        'id_utilisateur' => 'int(11)',
        'nom' => 'varchar(100)',
        'prenom' => 'varchar(100)',
        'email' => 'varchar(100)',
        'mot_de_passe' => 'varchar(255)',
        'rôle' => 'enum or varchar',
        'statut' => 'enum or varchar',
        'first_login_required' => 'tinyint(1)',
        'nom_utilisateur' => 'varchar(100)',
        'telephone' => 'varchar(20)'
    ];
    
    foreach ($requiredColumns as $columnName => $expectedType) {
        if (in_array($columnName, $columnNames)) {
            echo "<p style='color: green;'>✓ {$columnName}</p>";
        } else {
            echo "<p style='color: red;'>✗ {$columnName} - COLONNE MANQUANTE</p>";
            
            // Suggest fix
            $sqlType = '';
            switch ($columnName) {
                case 'first_login_required':
                    $sqlType = 'TINYINT(1) DEFAULT 1';
                    break;
                case 'nom_utilisateur':
                    $sqlType = 'VARCHAR(100)';
                    break;
                case 'telephone':
                    $sqlType = 'VARCHAR(20)';
                    break;
            }
            
            if ($sqlType) {
                echo "<p style='margin-left: 20px;'><strong>Commande SQL pour corriger :</strong></p>";
                echo "<pre style='margin-left: 20px; background: #f4f4f4; padding: 5px;'>ALTER TABLE utilisateur ADD COLUMN {$columnName} {$sqlType};</pre>";
            }
        }
    }
    
    echo "<h3>3. Test de requêtes spécifiques :</h3>";
    
    // Test the specific query that might be failing
    echo "<p>Test de requêtes utilisées dans la gestion des utilisateurs :</p>";
    
    $testQueries = [
        "SELECT * FROM utilisateur WHERE rôle IN ('agent', 'admin') LIMIT 1",
        "SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie LIMIT 1",
        "SELECT first_login_required FROM utilisateur WHERE id_utilisateur = 1"
    ];
    
    foreach ($testQueries as $index => $query) {
        try {
            $stmt = $conn->query($query);
            echo "<p style='color: green;'>✓ Requête " . ($index + 1) . " : Succès</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Requête " . ($index + 1) . " : " . htmlspecialchars($e->getMessage()) . "</p>";
            
            // Analyze the error
            $errorMsg = $e->getMessage();
            if (strpos($errorMsg, 'Unknown column') !== false) {
                echo "<p style='margin-left: 20px; color: orange;'>→ Colonne manquante dans la requête</p>";
            } elseif (strpos($errorMsg, 'Table') !== false) {
                echo "<p style='margin-left: 20px; color: orange;'>→ Problème de table</p>";
            }
        }
    }
    
    echo "<h3>4. Solutions recommandées :</h3>";
    echo "<ol>";
    echo "<li><strong>Exécutez les commandes ALTER TABLE</strong> pour les colonnes manquantes</li>";
    echo "<li><strong>Redémarrez le service PHP</strong> dans votre panel Hostinger</li>";
    echo "<li><strong>Vérifiez les permissions</strong> de l'utilisateur MySQL</li>";
    echo "<li><strong>Effacez les caches</strong> OPcache et fichier</li>";
    echo "</ol>";
    
    echo "<h3 style='color: green;'>✅ Diagnostic terminé</h3>";
    echo "<p>Utilisez les commandes SQL suggérées pour corriger les colonnes manquantes.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur de connexion base de données: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retenter la gestion des utilisateurs</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>