<?php
/**
 * Script d'exécution de la migration pour ajouter id_batiment à personnel
 * Date: 2026-01-15
 */

require_once __DIR__ . '/../config/database.php';

try {
    echo "=== Migration: Ajout de id_batiment à la table personnel ===\n\n";
    
    $pdo = getPDO();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier si la colonne existe déjà
    echo "Vérification de l'existence de la colonne id_batiment...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM personnel LIKE 'id_batiment'");
    $columnExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($columnExists) {
        echo "⚠️  La colonne 'id_batiment' existe déjà dans la table personnel.\n";
        echo "Migration ignorée.\n";
        exit(0);
    }
    
    // Charger et exécuter le fichier SQL
    $sqlFile = __DIR__ . '/008_add_id_batiment_to_personnel.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("Fichier de migration introuvable: $sqlFile");
    }
    
    echo "Lecture du fichier de migration...\n";
    $sql = file_get_contents($sqlFile);
    
    // Supprimer les commentaires et diviser en commandes
    $lines = explode("\n", $sql);
    $commands = [];
    $currentCommand = '';
    
    foreach ($lines as $line) {
        $line = trim($line);
        // Ignorer les lignes vides et les commentaires
        if (empty($line) || strpos($line, '--') === 0) {
            continue;
        }
        
        $currentCommand .= $line . ' ';
        
        // Si la ligne se termine par un point-virgule, c'est la fin d'une commande
        if (substr($line, -1) === ';') {
            $commands[] = trim($currentCommand);
            $currentCommand = '';
        }
    }
    
    echo "Exécution de la migration...\n";
    foreach ($commands as $i => $command) {
        if (!empty($command)) {
            echo "  Commande " . ($i + 1) . "...\n";
            $pdo->exec($command);
        }
    }
    
    echo "✅ Migration SQL exécutée avec succès !\n\n";
    
    // Vérifier que la colonne a bien été créée
    echo "Vérification de la création de la colonne...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM personnel LIKE 'id_batiment'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($column) {
        echo "✅ Colonne 'id_batiment' créée avec succès\n";
        echo "   Type: " . $column['Type'] . "\n";
        echo "   Null: " . $column['Null'] . "\n\n";
    } else {
        echo "❌ Erreur: La colonne n'a pas été créée correctement.\n";
        exit(1);
    }
    
    // Afficher la structure mise à jour
    echo "Structure mise à jour de la table personnel:\n";
    echo "---------------------------------------------\n";
    $stmt = $pdo->query("DESCRIBE personnel");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $col) {
        echo sprintf("  %-20s %-20s %s\n", 
            $col['Field'], 
            $col['Type'], 
            $col['Null'] === 'NO' ? 'NOT NULL' : 'NULL'
        );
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
