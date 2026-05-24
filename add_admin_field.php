<?php
require_once 'includes/db.php';

try {
    $pdo->exec('ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0');
    echo "Champ is_admin ajouté avec succès\n";
} catch (Exception $e) {
    echo "Champ is_admin existe déjà ou erreur: " . $e->getMessage() . "\n";
}
?>