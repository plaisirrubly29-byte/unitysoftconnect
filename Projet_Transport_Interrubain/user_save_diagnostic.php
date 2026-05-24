<?php
// User Save Error Diagnostic Tool
session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Diagnostic: Erreur lors de l'enregistrement de l'utilisateur</h2>";

// Test database connection first
echo "<h3>1. Test de connexion à la base de données:</h3>";
try {
    $conn = getPDO();
    echo "<p style='color: green;'>✓ Connexion à la base de données réussie</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Échec de connexion: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// Test user table structure
echo "<h3>2. Vérification de la structure de la table utilisateur:</h3>";
try {
    $stmt = $conn->query("DESCRIBE utilisateur");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Colonnes trouvées:</p><ul>";
    $requiredColumns = ['id_utilisateur', 'nom', 'prenom', 'email', 'mot_de_passe', 'rôle', 'statut'];
    $missingColumns = [];
    
    foreach ($columns as $column) {
        $columnName = $column['Field'];
        echo "<li>" . htmlspecialchars($columnName) . " (" . htmlspecialchars($column['Type']) . ")</li>";
        
        if (in_array($columnName, $requiredColumns)) {
            $requiredColumns = array_diff($requiredColumns, [$columnName]);
        }
    }
    echo "</ul>";
    
    if (empty($requiredColumns)) {
        echo "<p style='color: green;'>✓ Toutes les colonnes requises sont présentes</p>";
    } else {
        echo "<p style='color: red;'>✗ Colonnes manquantes: " . implode(', ', $requiredColumns) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur lors de la vérification de la structure: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test sample user creation
echo "<h3>3. Test de création d'utilisateur:</h3>";
try {
    // Generate test data
    $testNom = 'TestDiagnostic';
    $testPrenom = 'User';
    $testEmail = 'test_' . time() . '@example.com';
    $testUsername = 'testuser_' . time();
    $testPassword = password_hash('test123', PASSWORD_DEFAULT);
    $testRole = 'agent';
    $testStatus = 1;
    
    echo "<p>Données de test:</p>";
    echo "<ul>";
    echo "<li>Nom: $testNom</li>";
    echo "<li>Prénom: $testPrenom</li>";
    echo "<li>Email: $testEmail</li>";
    echo "<li>Nom utilisateur: $testUsername</li>";
    echo "<li>Rôle: $testRole</li>";
    echo "</ul>";
    
    // Try the INSERT query that's used in admin/users.php
    $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, rôle, statut, nom_utilisateur, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$testNom, $testPrenom, $testEmail, $testPassword, $testRole, $testStatus, $testUsername, false]);
    
    if ($result) {
        $userId = $conn->lastInsertId();
        echo "<p style='color: green;'>✓ Création d'utilisateur réussie (ID: $userId)</p>";
        
        // Clean up test user
        $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$userId]);
        echo "<p style='color: green;'>✓ Utilisateur de test supprimé</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Échec de création d'utilisateur:</p>";
    echo "<p><strong>Message d'erreur:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Code d'erreur:</strong> " . $e->getCode() . "</p>";
    
    // Provide specific solutions based on error type
    $errorMessage = $e->getMessage();
    
    if (strpos($errorMessage, 'Unknown column') !== false) {
        echo "<p><strong>Solution:</strong> La structure de la table utilisateur ne correspond pas au formulaire. Exécutez le script de mise à jour de la base de données.</p>";
        echo "<p><a href='/Projet_Transport_Interrubain/database/update_user_table.sql'>Script de mise à jour</a></p>";
    } elseif (strpos($errorMessage, 'Duplicate entry') !== false) {
        echo "<p><strong>Solution:</strong> L'email ou le nom d'utilisateur existe déjà. Essayez avec des valeurs différentes.</p>";
    } elseif (strpos($errorMessage, 'doesn\'t have a default value') !== false) {
        echo "<p><strong>Solution:</strong> Certaines colonnes obligatoires ne reçoivent pas de valeur. Vérifiez le formulaire.</p>";
    } else {
        echo "<p><strong>Solution générale:</strong> Vérifiez les logs d'erreur et assurez-vous que toutes les colonnes requises sont remplies dans le formulaire.</p>";
    }
}

// Check for common issues
echo "<h3>4. Vérification des problèmes courants:</h3>";

// Check if companies exist (needed for agents)
try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM compagnie");
    $companyCount = $stmt->fetch()['count'];
    
    if ($companyCount > 0) {
        echo "<p style='color: green;'>✓ $companyCount compagnie(s) trouvée(s) dans la base</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Aucune compagnie trouvée - cela pourrait causer des problèmes pour les agents</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Impossible de vérifier les compagnies: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>5. Recommandations:</h3>";
echo "<ol>";
echo "<li>Vérifiez que tous les champs obligatoires sont remplis dans le formulaire</li>";
echo "<li>Assurez-vous que l'email n'existe pas déjà</li>";
echo "<li>Pour les agents, sélectionnez une compagnie valide</li>";
echo "<li>Pour les administrateurs, sélectionnez au moins une permission</li>";
echo "<li>Vérifiez les logs d'erreur dans /app/logs/ pour plus de détails</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
?>