<?php
/**
 * Script d'exécution de la migration pour créer la table batiments
 * Date: 2026-01-15
 */

require_once __DIR__ . '/../config/database.php';

try {
    echo "=== Migration: Création de la table batiments ===\n\n";
    
    $pdo = getPDO();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier si la table existe déjà
    echo "Vérification de l'existence de la table...\n";
    $checkQuery = "SHOW TABLES LIKE 'batiments'";
    $stmt = $pdo->query($checkQuery);
    $tableExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tableExists) {
        echo "⚠️  La table 'batiments' existe déjà.\n";
        echo "Voulez-vous la supprimer et la recréer ? (Cela supprimera toutes les données)\n";
        echo "Tapez 'OUI' pour continuer ou appuyez sur Entrée pour annuler: ";
        $handle = fopen("php://stdin", "r");
        $line = trim(fgets($handle));
        
        if (strtoupper($line) !== 'OUI') {
            echo "❌ Migration annulée.\n";
            exit(0);
        }
        fclose($handle);
    }
    
    // Charger et exécuter le fichier SQL
    $sqlFile = __DIR__ . '/007_create_batiments_table.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("Fichier de migration introuvable: $sqlFile");
    }
    
    echo "Lecture du fichier de migration...\n";
    $sql = file_get_contents($sqlFile);
    
    echo "Exécution de la migration...\n";
    $pdo->exec($sql);
    
    echo "✅ Migration SQL exécutée avec succès !\n\n";
    
    // Vérifier que la table a bien été créée
    echo "Vérification de la création de la table...\n";
    $checkQuery = "SHOW TABLES LIKE 'batiments'";
    $stmt = $pdo->query($checkQuery);
    $table = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($table) {
        echo "✅ Table 'batiments' créée avec succès\n\n";
        
        // Afficher la structure de la table
        echo "Structure de la table:\n";
        echo "---------------------\n";
        $descQuery = "DESCRIBE batiments";
        $stmt = $pdo->query($descQuery);
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $col) {
            echo sprintf("  %-20s %-20s %s\n", 
                $col['Field'], 
                $col['Type'], 
                $col['Null'] === 'NO' ? 'NOT NULL' : 'NULL'
            );
        }
        
        echo "\n✅ Table prête à l'utilisation !\n";
    } else {
        echo "❌ Erreur: La table n'a pas été créée correctement.\n";
        exit(1);
    }
    
    echo "\n=== Migration terminée avec succès ===\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur PDO: " . $e->getMessage() . "\n";
    echo "Code erreur: " . $e->getCode() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
