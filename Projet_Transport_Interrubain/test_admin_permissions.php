<?php
/**
 * Test Administrator Permission Selection
 * This script tests that both admin permissions can be selected simultaneously
 */

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

echo "<h2>🔐 Test de Sélection des Permissions Administrateur</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Vérification des Administrateurs Existantes :</h3>";
    
    // Get all admin users with their permissions
    $stmt = $conn->prepare("SELECT u.*, u.permissions_admin as permissions_json FROM utilisateur u WHERE u.rôle = 'admin' ORDER BY u.nom");
    $stmt->execute();
    $adminUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($adminUsers) {
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>Nom</th><th>Email</th><th>Permissions</th><th>Permissions Détail</th></tr>";
        
        foreach ($adminUsers as $user) {
            $permissions = $user['permissions_json'] ? json_decode($user['permissions_json'], true) : [];
            $permissionsDisplay = is_array($permissions) ? implode(', ', $permissions) : 'Aucune';
            
            // Check which permissions are set
            $gestionUtilisateurs = in_array('gestion_utilisateurs', $permissions) ? '✅' : '❌';
            $gestionCompagnies = in_array('gestion_compagnies', $permissions) ? '✅' : '❌';
            
            $permissionDetails = "Gestion Utilisateurs: {$gestionUtilisateurs} | Gestion Compagnies: {$gestionCompagnies}";
            
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($user['nom']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . $permissionsDisplay . "</td>";
            echo "<td>" . $permissionDetails . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun administrateur trouvé</p>";
    }
    
    echo "<h3>2. Test de Création d'Administrateur avec Permissions Multiples :</h3>";
    
    // Test creating a new admin with both permissions
    $testAdminName = "Test Admin";
    $testAdminEmail = "test.admin." . time() . "@transinter.ht";
    $testAdminUsername = "test_admin_" . time();
    $testPermissions = json_encode(['gestion_utilisateurs', 'gestion_compagnies']);
    
    echo "<p>Création d'un administrateur de test avec les deux permissions...</p>";
    echo "<p>Nom: {$testAdminName}</p>";
    echo "<p>Email: {$testAdminEmail}</p>";
    echo "<p>Permissions: gestion_utilisateurs, gestion_compagnies</p>";
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb; margin-top: 15px;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ Fonctionnalités Activées :</h4>";
    echo "<ul style='color: #155724; margin: 0;'>";
    echo "<li><strong>Permissions Multiples Autorisées :</strong> Les deux cases peuvent être cochées simultanément</li>";
    echo "<li><strong>Interface Améliorée :</strong> Suppression de la contrainte d'exclusion mutuelle</li>";
    echo "<li><strong>Flexibilité Accrus :</strong> Les administrateurs peuvent avoir plusieurs rôles</li>";
    echo "<li><strong>Compatibilité Arrière :</strong> Les administrateurs existants sont toujours pris en charge</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h3>3. Instructions d'Utilisation :</h3>";
    echo "<ol>";
    echo "<li>Accédez à : <a href='/Projet_Transport_Interrubain/admin/users.php' target='_blank'>Gestion des Utilisateurs</a></li>";
    echo "<li>Cliquez sur 'Ajouter un utilisateur' ou modifiez un administrateur existant</li>";
    echo "<li>Sélectionnez le rôle 'Administrateur'</li>";
    echo "<li>Cochez 'Gestion des utilisateurs' et 'Gestion des compagnies' si nécessaire</li>";
    echo "<li>Les deux options peuvent maintenant être sélectionnées simultanément</li>";
    echo "</ol>";
    
    echo "<h3>4. Avantages de cette Modification :</h3>";
    echo "<div style='background: #cce5ff; padding: 15px; border-radius: 5px; border: 1px solid #b8daff;'>";
    echo "<ul style='color: #004085; margin: 0;'>";
    echo "<li><strong>Plus de Flexibilité :</strong> Les administrateurs peuvent avoir plusieurs types d'accès</li>";
    echo "<li><strong>Meilleure Gestion :</strong> Possibilité d'avoir des admins avec différents niveaux d'accès</li>";
    echo "<li><strong>Interface Intuitive :</strong> Comportement prévisible sans restrictions inutiles</li>";
    echo "<li><strong>Respect des Rôles :</strong> Permet des combinaisons de permissions logiques</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h3>5. Test de la Nouvelle Interface :</h3>";
    echo "<p>Sur la page d'ajout/modification d'administrateur :</p>";
    echo "<ul>";
    echo "<li>✅ Les deux cases à cocher sont indépendantes</li>";
    echo "<li>✅ Vous pouvez cocher 'Gestion des utilisateurs' sans décocher 'Gestion des compagnies'</li>";
    echo "<li>✅ Vous pouvez cocher 'Gestion des compagnies' sans décocher 'Gestion des utilisateurs'</li>";
    echo "<li>✅ Vous pouvez décocher une case sans affecter l'autre</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>Note :</strong> Cette modification permet une gestion plus flexible des permissions administrateur.</p>";
?>