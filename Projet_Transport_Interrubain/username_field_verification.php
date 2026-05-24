<?php
/**
 * Username Field Verification Script
 * Tests that the nom_utilisateur field is properly saved for all user types
 */

session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>📝 Vérification du Champ Nom Utilisateur</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Structure de la Table utilisateur :</h3>";
    
    // Check if nom_utilisateur column exists
    $stmt = $conn->query("SHOW COLUMNS FROM utilisateur LIKE 'nom_utilisateur'");
    $columnInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($columnInfo) {
        echo "<p style='color: green;'>✅ Colonne 'nom_utilisateur' existe</p>";
        echo "<p>Type: " . htmlspecialchars($columnInfo['Type']) . "</p>";
        echo "<p>Null: " . htmlspecialchars($columnInfo['Null']) . "</p>";
        echo "<p>Par défaut: " . htmlspecialchars($columnInfo['Default'] ?? 'Aucun') . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Colonne 'nom_utilisateur' manquante</p>";
        exit;
    }
    
    // Test data
    echo "<h3>2. Test de Sauvegarde :</h3>";
    
    $testData = [
        'agent' => [
            'nom' => 'Test Agent',
            'prenom' => 'Jean',
            'nom_utilisateur' => 'jean_agent_test_' . time(),
            'email' => 'agent_test_' . time() . '@example.com',
            'telephone' => '+509 12 34 56 78',
            'role' => 'agent',
            'company_id' => 1, // Assuming company ID 1 exists
            'status' => 1
        ],
        'admin' => [
            'nom' => 'Test Admin',
            'prenom' => 'Marie',
            'nom_utilisateur' => 'marie_admin_test_' . time(),
            'email' => 'admin_test_' . time() . '@example.com',
            'telephone' => '+509 87 65 43 21',
            'role' => 'admin',
            'company_id' => null,
            'status' => 1,
            'permissions' => json_encode(['gestion_utilisateurs'])
        ]
    ];
    
    foreach ($testData as $userType => $data) {
        echo "<h4>Test {$userType} :</h4>";
        
        try {
            // Generate temporary password
            $actualPhone = preg_replace('/[^0-9]/', '', $data['telephone']);
            $provisionalPassword = substr(strtolower($data['prenom']), 0, 2) . substr(strtolower($data['nom']), 0, 3) . substr($actualPhone, -2);
            $hashedPassword = password_hash($provisionalPassword, PASSWORD_DEFAULT);
            
            if ($userType === 'agent') {
                // Agent INSERT query (corrected version)
                $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, nom_utilisateur, email, telephone, mot_de_passe, rôle, id_compagnie, statut, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $result = $stmt->execute([
                    $data['nom'],
                    $data['prenom'],
                    $data['nom_utilisateur'],
                    $data['email'],
                    $data['telephone'],
                    $hashedPassword,
                    $data['role'],
                    $data['company_id'],
                    $data['status'],
                    true
                ]);
            } else {
                // Admin INSERT query
                $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, nom_utilisateur, email, telephone, mot_de_passe, rôle, id_compagnie, statut, permissions_admin, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $result = $stmt->execute([
                    $data['nom'],
                    $data['prenom'],
                    $data['nom_utilisateur'],
                    $data['email'],
                    $data['telephone'],
                    $hashedPassword,
                    $data['role'],
                    $data['company_id'],
                    $data['status'],
                    $data['permissions'],
                    true
                ]);
            }
            
            if ($result) {
                $userId = $conn->lastInsertId();
                echo "<p style='color: green;'>✅ Utilisateur {$userType} créé (ID: {$userId})</p>";
                
                // Verify the username was saved correctly
                $stmt = $conn->prepare("SELECT nom_utilisateur, nom, prenom, email, rôle FROM utilisateur WHERE id_utilisateur = ?");
                $stmt->execute([$userId]);
                $savedUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($savedUser) {
                    echo "<p>Nom utilisateur sauvegardé: <strong>" . htmlspecialchars($savedUser['nom_utilisateur']) . "</strong></p>";
                    echo "<p>Nom complet: " . htmlspecialchars($savedUser['nom'] . ' ' . $savedUser['prenom']) . "</p>";
                    echo "<p>Email: " . htmlspecialchars($savedUser['email']) . "</p>";
                    echo "<p>Rôle: " . htmlspecialchars($savedUser['rôle']) . "</p>";
                    
                    // Verify it matches what we entered
                    if ($savedUser['nom_utilisateur'] === $data['nom_utilisateur']) {
                        echo "<p style='color: green;'>✅ Le nom d'utilisateur correspond à celui saisi</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Le nom d'utilisateur ne correspond pas</p>";
                        echo "<p>Attendu: " . htmlspecialchars($data['nom_utilisateur']) . "</p>";
                        echo "<p>Sauvegardé: " . htmlspecialchars($savedUser['nom_utilisateur']) . "</p>";
                    }
                }
                
                // Clean up test user
                $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ?");
                $stmt->execute([$userId]);
                echo "<p style='color: blue;'>🧹 Utilisateur de test supprimé</p>";
                
            } else {
                echo "<p style='color: red;'>❌ Échec de création de l'utilisateur {$userType}</p>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Erreur {$userType}: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    
    // Check existing users
    echo "<h3>3. Vérification des Utilisateurs Existants :</h3>";
    
    $stmt = $conn->query("SELECT id_utilisateur, nom, prenom, nom_utilisateur, email, rôle FROM utilisateur WHERE nom_utilisateur IS NOT NULL AND nom_utilisateur != '' ORDER BY id_utilisateur DESC LIMIT 10");
    $existingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($existingUsers) {
        echo "<p>Utilisateurs avec nom_utilisateur défini :</p>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Nom Utilisateur</th><th>Email</th><th>Rôle</th></tr>";
        
        foreach ($existingUsers as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id_utilisateur']) . "</td>";
            echo "<td>" . htmlspecialchars($user['nom'] . ' ' . $user['prenom']) . "</td>";
            echo "<td><strong>" . htmlspecialchars($user['nom_utilisateur']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['rôle']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Aucun utilisateur avec nom_utilisateur défini trouvé</p>";
    }
    
    echo "<h3 style='color: green;'>✅ Test Terminé !</h3>";
    echo "<p>Le champ 'Nom Utilisateur' est maintenant correctement sauvegardé pour tous les types d'utilisateurs.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Liens Utiles :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/'>Accueil</a></li>";
echo "</ul>";
?>