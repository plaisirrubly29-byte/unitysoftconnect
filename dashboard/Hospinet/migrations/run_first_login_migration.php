<?php
/**
 * Migration 006 - Ajouter le champ premier_connexion
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=hospinet', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Exécution de la migration 006...\n";
    
    $sql = file_get_contents(__DIR__ . '/006_add_first_login_field.sql');
    $pdo->exec($sql);
    
    echo "✓ Migration 006 exécutée avec succès!\n";
    echo "✓ Champ 'premier_connexion' ajouté à la table Login\n";
    
} catch (PDOException $e) {
    echo "✗ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
