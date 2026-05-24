<?php
require_once 'includes/db.php';

// Informations de l'administrateur
$email = 'adminunitysc@unitysoftconnect.com';
$password = 'Nerds@291201';
$firstName = 'Admin';
$lastName = 'UnitySC';

try {
    // Vérifier si l'utilisateur existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        echo "L'administrateur existe déjà avec cet email.\n";
    } else {
        // Hacher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer l'administrateur
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, is_admin, created_at) VALUES (?, ?, ?, ?, 1, datetime('now'))");
        $stmt->execute([$firstName, $lastName, $email, $hashedPassword]);
        
        $userId = $pdo->lastInsertId();
        echo "Administrateur créé avec succès !\n";
        echo "ID: " . $userId . "\n";
        echo "Email: " . $email . "\n";
        echo "Mot de passe: " . $password . "\n";
        echo "Statut: Administrateur\n";
    }
} catch (Exception $e) {
    echo "Erreur lors de la création de l'administrateur: " . $e->getMessage() . "\n";
}
?>