<?php
require_once 'app/Core/autoloader.php';
require_once 'config/database.php';

try {
    $pdo = \App\Models\BaseModel::getConnection();
    
    echo "Ajout de la colonne categorie...\n";
    $pdo->exec("ALTER TABLE personnel ADD COLUMN categorie VARCHAR(100) AFTER fonction");
    echo "Colonne ajoutée avec succès.\n";
    
    echo "\nNouvelle structure de la table personnel :\n";
    $stmt = $pdo->query('DESCRIBE personnel');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo '- ' . $column['Field'] . ' (' . $column['Type'] . ")\n";
    }

    echo "\nListe des tables :\n";
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo '- ' . $table . "\n";
    }
    
    if (in_array('personnel_hospitalier', $tables) || in_array('Personnel_Hospitalier', $tables)) {
        $tableName = in_array('personnel_hospitalier', $tables) ? 'personnel_hospitalier' : 'Personnel_Hospitalier';
        echo "\nStructure de la table $tableName :\n";
        $stmt = $pdo->query("DESCRIBE $tableName");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $column) {
            echo '- ' . $column['Field'] . ' (' . $column['Type'] . ")\n";
        }
    }
    
} catch (Exception $e) {
    echo 'Erreur : ' . $e->getMessage();
}
?>
