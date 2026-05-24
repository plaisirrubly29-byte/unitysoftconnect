<?php
require_once 'config/database.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Structure de la table utilisateur :\n";
    $stmt = $pdo->query('DESCRIBE utilisateur');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo '- ' . $column['Field'] . ' (' . $column['Type'] . ")\n";
    }
    
    echo "\nStructure de la table patient :\n";
    $stmt = $pdo->query('DESCRIBE patient');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo '- ' . $column['Field'] . ' (' . $column['Type'] . ")\n";
    }
    
} catch (Exception $e) {
    echo 'Erreur : ' . $e->getMessage();
}
?>