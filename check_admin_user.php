<?php
require_once 'includes/db.php';

try {
    // Vérifier l'administrateur
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, is_admin FROM users WHERE email = ?");
    $stmt->execute(['adminunitysc@unitysoftconnect.com']);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "Utilisateur trouvé :\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Nom: " . $user['first_name'] . " " . $user['last_name'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Est administrateur: " . ($user['is_admin'] == 1 ? 'Oui' : 'Non') . "\n";
    } else {
        echo "Aucun utilisateur trouvé avec cet email.\n";
    }
} catch (Exception $e) {
    echo "Erreur lors de la vérification de l'administrateur: " . $e->getMessage() . "\n";
}
?>