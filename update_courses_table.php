<?php
require_once 'includes/db.php';

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    
    if ($driver === 'mysql') {
        // Ajouter les colonnes pour MySQL si elles n'existent pas
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN instructor VARCHAR(100) NOT NULL DEFAULT "Instructeur"');
            echo "Colonne 'instructor' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'instructor' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN duration VARCHAR(50) NOT NULL DEFAULT "N/A"');
            echo "Colonne 'duration' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'duration' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN language VARCHAR(50) NOT NULL DEFAULT "Français"');
            echo "Colonne 'language' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'language' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN certificate TINYINT(1) DEFAULT 0');
            echo "Colonne 'certificate' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'certificate' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN curriculum TEXT');
            echo "Colonne 'curriculum' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'curriculum' existe déjà\n";
        }
    } else {
        // Ajouter les colonnes pour SQLite si elles n'existent pas
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN instructor TEXT NOT NULL DEFAULT "Instructeur"');
            echo "Colonne 'instructor' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'instructor' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN duration TEXT NOT NULL DEFAULT "N/A"');
            echo "Colonne 'duration' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'duration' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN language TEXT NOT NULL DEFAULT "Français"');
            echo "Colonne 'language' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'language' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN certificate INTEGER DEFAULT 0');
            echo "Colonne 'certificate' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'certificate' existe déjà\n";
        }
        
        try {
            $pdo->exec('ALTER TABLE courses ADD COLUMN curriculum TEXT');
            echo "Colonne 'curriculum' ajoutée\n";
        } catch (Exception $e) {
            echo "Colonne 'curriculum' existe déjà\n";
        }
    }
    
    echo "Mise à jour de la table terminée\n";
} catch (Exception $e) {
    echo "Erreur lors de la mise à jour de la table : " . $e->getMessage() . "\n";
}
?>