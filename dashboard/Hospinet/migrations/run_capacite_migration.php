<?php
/**
 * Script de migration : Ajouter la colonne capacite à la table batiments
 * Exécution : php migrations/run_capacite_migration.php
 */

require_once __DIR__ . '/../config/database.php';

try {
    echo "=== Migration: Ajout de la colonne capacite à la table batiments ===\n\n";
    
    $pdo = getPDO();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Lire le fichier SQL
    $sqlFile = __DIR__ . '/006_add_capacite_to_batiments.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("Fichier SQL introuvable : $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    echo "Exécution de la migration...\n";
    
    // Exécuter le script SQL
    $pdo->exec($sql);
    
    echo "✅ Migration réussie !\n\n";
    
    // Vérifier que la colonne a bien été ajoutée
    $checkQuery = "SHOW COLUMNS FROM batiments LIKE 'capacite'";
    $stmt = $pdo->query($checkQuery);
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($column) {
        echo "✅ Colonne 'capacite' ajoutée avec succès à la table 'batiments'\n";
        echo "   Type: " . $column['Type'] . "\n";
        echo "   NULL: " . $column['Null'] . "\n";
        echo "   Default: " . ($column['Default'] ?? 'NULL') . "\n";
    } else {
        echo "⚠️  La colonne 'capacite' existe déjà ou n'a pas pu être créée\n";
    }
    
    echo "\n=== Migration terminée avec succès ===\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur PDO : " . $e->getMessage() . "\n";
    echo "Trace : " . $e->getTraceAsString() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
