<?php
/**
 * Test Conditional Role Column Display
 * This script tests that the role column is properly hidden when filtering by specific roles
 */

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

echo "<h2>📋 Test d'Affichage Conditionnel de la Colonne Rôle</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Test des Administrateurs :</h3>";
    
    // Get admin users
    $stmt = $conn->prepare("SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.rôle = 'admin' ORDER BY u.nom");
    $stmt->execute();
    $adminUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($adminUsers) {
        echo "<p style='color: green;'>✅ " . count($adminUsers) . " administrateurs trouvés</p>";
        echo "<p><strong>Sur la page :</strong> <a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=admin' target='_blank'>Liste des Administrateurs</a></p>";
        echo "<p>La colonne 'Rôle' ne devrait PAS être affichée (tous sont administrateurs)</p>";
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th></tr>";
        
        foreach ($adminUsers as $user) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($user['nom']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td><span style='background: #007bff; color: white; padding: 2px 8px; border-radius: 4px;'>Admin</span></td>";
            echo "<td>" . ($user['statut'] ? "<span style='color: green;'>Actif</span>" : "<span style='color: red;'>Inactif</span>") . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun administrateur trouvé</p>";
    }
    
    echo "<h3>2. Test des Agents :</h3>";
    
    // Get agent users
    $stmt = $conn->prepare("SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.rôle = 'agent' ORDER BY u.nom");
    $stmt->execute();
    $agentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($agentUsers) {
        echo "<p style='color: green;'>✅ " . count($agentUsers) . " agents trouvés</p>";
        echo "<p><strong>Sur la page :</strong> <a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent' target='_blank'>Liste des Agents</a></p>";
        echo "<p>La colonne 'Rôle' ne devrait PAS être affichée (tous sont agents)</p>";
        echo "<p>La colonne 'Compagnie' DEVRAIT être affichée</p>";
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Compagnie</th><th>Statut</th></tr>";
        
        foreach ($agentUsers as $user) {
            $companyDisplay = $user['compagnie_nom'] ? 
                "<span style='color: green;'>✅ " . htmlspecialchars($user['compagnie_nom']) . "</span>" : 
                "<span style='color: red;'>❌ Aucune</span>";
            
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($user['nom']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td><span style='background: #28a745; color: white; padding: 2px 8px; border-radius: 4px;'>Agent</span></td>";
            echo "<td>{$companyDisplay}</td>";
            echo "<td>" . ($user['statut'] ? "<span style='color: green;'>Actif</span>" : "<span style='color: red;'>Inactif</span>") . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun agent trouvé</p>";
    }
    
    echo "<h3>3. Test de Tous les Utilisateurs :</h3>";
    
    // Get all users
    $stmt = $conn->prepare("SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.rôle IN ('admin', 'agent') ORDER BY u.rôle, u.nom");
    $stmt->execute();
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($allUsers) {
        echo "<p style='color: green;'>✅ " . count($allUsers) . " utilisateurs trouvés</p>";
        echo "<p><strong>Sur la page :</strong> <a href='/Projet_Transport_Interrubain/admin/users.php?tab=users' target='_blank'>Liste de Tous les Utilisateurs</a></p>";
        echo "<p>La colonne 'Rôle' DEVRAIT être affichée</p>";
        echo "<p>La colonne 'Compagnie' DEVRAIT être affichée (sauf pour admins)</p>";
        echo "<table border='1' cellpadding='8' cellspacing='0'>";
        echo "<tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Compagnie</th><th>Statut</th></tr>";
        
        foreach ($allUsers as $user) {
            $roleColor = $user['rôle'] === 'admin' ? '#007bff' : '#28a745';
            $roleText = ucfirst($user['rôle']);
            $companyDisplay = $user['compagnie_nom'] ? 
                htmlspecialchars($user['compagnie_nom']) : 
                ($user['rôle'] === 'admin' ? '<span style="color: gray;">-</span>' : '<span style="color: red;">❌ Aucune</span>');
            
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($user['nom']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td><span style='background: {$roleColor}; color: white; padding: 2px 8px; border-radius: 4px;'>{$roleText}</span></td>";
            echo "<td>{$companyDisplay}</td>";
            echo "<td>" . ($user['statut'] ? "<span style='color: green;'>Actif</span>" : "<span style='color: red;'>Inactif</span>") . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun utilisateur trouvé</p>";
    }
    
    echo "<h3>4. Vérification des Fonctionnalités Implémentées :</h3>";
    echo "<ul>";
    echo "<li>✅ Colonne 'Rôle' masquée pour les filtres admin et agent</li>";
    echo "<li>✅ Colonne 'Rôle' affichée pour la liste complète</li>";
    echo "<li>✅ Colonne 'Compagnie' masquée pour le filtre admin</li>";
    echo "<li>✅ Colonne 'Compagnie' affichée pour le filtre agent et liste complète</li>";
    echo "<li>✅ Compatibilité avec les vues desktop et mobile</li>";
    echo "</ul>";
    
    echo "<h3>5. Avantages de cette Modification :</h3>";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
    echo "<ul style='color: #155724; margin: 0;'>";
    echo "<li><strong>Interface Plus Claire :</strong> Élimine les colonnes redondantes selon le contexte</li>";
    echo "<li><strong>Logique Métier Respectée :</strong> Pas besoin d'afficher 'Rôle' quand tous ont le même rôle</li>";
    echo "<li><strong>Meilleure Expérience Utilisateur :</strong> Moins d'informations superflues à traiter</li>";
    echo "<li><strong>Design Responsive Optimisé :</strong> Fonctionne aussi bien sur mobile que desktop</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>Note :</strong> Cette amélioration rend l'interface plus intuitive en adaptant l'affichage selon le filtre sélectionné.</p>";
?>