<?php
// Configuration locale par défaut pour MySQL local
$host = '127.0.0.1';
$port = '3306';
$dbname = 'HospiNet';
$username = 'root'; // Utilisateur par défaut pour MySQL local
$password = ''; // Mot de passe vide par défaut pour MySQL local
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    $result = $pdo->query('DESCRIBE Etablissement');
    $columns = $result->fetchAll();
    
    echo "Structure de la table Etablissement :\n";
    foreach ($columns as $column) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ") " . $column['Null'] . " " . $column['Key'] . " " . $column['Default'] . " " . $column['Extra'] . "\n";
    }
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}