<?php
/**
 * Script de mise à jour de la structure de la table courses
 * Ajoute les colonnes manquantes si elles n'existent pas
 */

require_once 'includes/db.php';

echo "Mise à jour de la structure de la table courses...\n";

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    
    if ($driver === 'sqlite') {
        // Pour SQLite, on ne peut pas facilement ajouter des colonnes à une table existante
        // On va vérifier si les colonnes existent et les ajouter si nécessaire
        echo "Vérification des colonnes pour SQLite...\n";
        
        // Vérifier si la colonne instructor existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN instructor TEXT NOT NULL DEFAULT 'Instructeur'");
            echo "Colonne 'instructor' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne duration existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN duration TEXT NOT NULL DEFAULT 'N/A'");
            echo "Colonne 'duration' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne language existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN language TEXT NOT NULL DEFAULT 'Français'");
            echo "Colonne 'language' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne certificate existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN certificate INTEGER DEFAULT 0");
            echo "Colonne 'certificate' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne curriculum existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN curriculum TEXT");
            echo "Colonne 'curriculum' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
    } else {
        // Pour MySQL
        echo "Vérification des colonnes pour MySQL...\n";
        
        // Vérifier si la colonne instructor existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN instructor VARCHAR(100) NOT NULL DEFAULT 'Instructeur'");
            echo "Colonne 'instructor' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne duration existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN duration VARCHAR(50) NOT NULL DEFAULT 'N/A'");
            echo "Colonne 'duration' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne language existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN language VARCHAR(50) NOT NULL DEFAULT 'Français'");
            echo "Colonne 'language' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne certificate existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN certificate TINYINT(1) DEFAULT 0");
            echo "Colonne 'certificate' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
        
        // Vérifier si la colonne curriculum existe
        try {
            $pdo->exec("ALTER TABLE courses ADD COLUMN curriculum TEXT");
            echo "Colonne 'curriculum' ajoutée\n";
        } catch (Exception $e) {
            // La colonne existe déjà
        }
    }
    
    echo "Mise à jour de la structure terminée avec succès.\n";
    
} catch (Exception $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
}
?>