<?php
// Script pour exécuter la migration de la structure hospitalière avec une configuration locale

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

    echo "Connexion à la base de données locale réussie.\n";
    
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
    echo "Assurez-vous que MySQL est en cours d'exécution et que les identifiants sont corrects.\n";
}