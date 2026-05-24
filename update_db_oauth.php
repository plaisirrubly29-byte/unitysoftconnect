<?php
require_once 'includes/db.php';

if (!isset($pdo)) {
    die("Erreur : Impossible de se connecter à la base de données. Vérifiez que MySQL est lancé et que les identifiants dans includes/db.php sont corrects.");
}

try {
    // Ajouter les colonnes pour OAuth si elles n'existent pas
    // Note: ALTER TABLE peut échouer si les colonnes existent déjà, donc on peut faire des vérifications ou ignorer les erreurs spécifiques
    
    // On tente d'abord de modifier les colonnes existantes pour éviter les erreurs bloquantes
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL");
        // Remplacer la colonne username par first_name et last_name
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN first_name VARCHAR(50) NOT NULL DEFAULT ''");
        } catch (Exception $e) {}
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN last_name VARCHAR(50) NOT NULL DEFAULT ''");
        } catch (Exception $e) {}
    } catch (Exception $e) {
        // Ignorer si déjà fait
    }

    // Ajout des colonnes une par une pour éviter de tout casser si une existe
    $columns = [
        "ADD COLUMN oauth_provider VARCHAR(20) DEFAULT NULL",
        "ADD COLUMN oauth_uid VARCHAR(255) DEFAULT NULL",
        "ADD COLUMN avatar VARCHAR(255) DEFAULT NULL"
    ];

    foreach ($columns as $col) {
        try {
            $pdo->exec("ALTER TABLE users $col");
        } catch (Exception $e) {
            // Probablement déjà existante
        }
    }

    echo "Mise à jour de la structure de la base de données terminée.";
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage();
}
?>