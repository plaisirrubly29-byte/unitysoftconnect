<?php
require_once 'includes/db.php';

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    
    if ($driver === 'mysql') {
        // Ajouter les colonnes pour MySQL
        $pdo->exec('ALTER TABLE courses ADD COLUMN instructor VARCHAR(100) NOT NULL DEFAULT "Instructeur"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN duration VARCHAR(50) NOT NULL DEFAULT "N/A"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN language VARCHAR(50) NOT NULL DEFAULT "Français"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN certificate TINYINT(1) DEFAULT 0');
        $pdo->exec('ALTER TABLE courses ADD COLUMN curriculum TEXT');
        echo "Colonnes ajoutées avec succès pour MySQL\n";
    } else {
        // Ajouter les colonnes pour SQLite
        $pdo->exec('ALTER TABLE courses ADD COLUMN instructor TEXT NOT NULL DEFAULT "Instructeur"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN duration TEXT NOT NULL DEFAULT "N/A"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN language TEXT NOT NULL DEFAULT "Français"');
        $pdo->exec('ALTER TABLE courses ADD COLUMN certificate INTEGER DEFAULT 0');
        $pdo->exec('ALTER TABLE courses ADD COLUMN curriculum TEXT');
        echo "Colonnes ajoutées avec succès pour SQLite\n";
    }
} catch (Exception $e) {
    echo "Erreur lors de l'ajout des colonnes : " . $e->getMessage() . "\n";
}
?>