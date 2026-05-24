<?php
// Script pour exécuter la migration de la structure hospitalière avec la configuration du site

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getPDO();

    echo "Connexion à la base de données réussie.\n";
    
    // Lire le fichier de migration
    $migration_sql = file_get_contents(__DIR__ . '/004_add_hospital_structure_tables.sql');
    
    if ($migration_sql === false) {
        throw new Exception("Impossible de lire le fichier de migration");
    }
    
    // Exécuter les requêtes SQL
    $statements = explode(';', $migration_sql);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
            echo "Requête exécutée: " . substr($statement, 0, 50) . "...\n";
        }
    }
    
    echo "Migration de la structure hospitalière exécutée avec succès.\n";
    
} catch (Exception $e) {
    echo "Erreur lors de l'exécution de la migration: " . $e->getMessage() . "\n";
}