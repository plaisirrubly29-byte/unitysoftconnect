<?php
/**
 * Company User Display Diagnostic
 * Investigates why users aren't showing for specific companies
 */

session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔍 Diagnostic Utilisateurs par Compagnie</h2>";

try {
    $conn = getPDO();
    
    // Check the specific company mentioned in the issue
    echo "<h3>1. Recherche de la compagnie 'Flybus' :</h3>";
    
    $stmt = $conn->prepare("SELECT id_compagnie, nom, statut FROM compagnie WHERE nom LIKE ? OR nom LIKE ?");
    $stmt->execute(['%Flybus%', '%FlyBus%']);
    $flybusCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($flybusCompanies) {
        foreach ($flybusCompanies as $company) {
            echo "<p><strong>Compagnie trouvée :</strong> " . htmlspecialchars($company['nom']) . " (ID: {$company['id_compagnie']})</p>";
            echo "<p><strong>Statut :</strong> " . htmlspecialchars($company['statut']) . "</p>";
            
            // Check users for this company
            echo "<h4>Utilisateurs de cette compagnie :</h4>";
            
            $stmt = $conn->prepare("SELECT id_utilisateur, nom, prenom, email, rôle, statut, nom_utilisateur FROM utilisateur WHERE id_compagnie = ? ORDER BY nom");
            $stmt->execute([$company['id_compagnie']]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($users) {
                echo "<p style='color: green;'>✅ " . count($users) . " utilisateur(s) trouvé(s)</p>";
                echo "<table border='1' cellpadding='5' cellspacing='0'>";
                echo "<tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Nom Utilisateur</th></tr>";
                
                foreach ($users as $user) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($user['id_utilisateur']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['nom']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['prenom']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['rôle']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['statut']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['nom_utilisateur'] ?? 'Non défini') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<p style='color: red;'>❌ Aucun utilisateur trouvé pour cette compagnie</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Aucune compagnie 'Flybus' trouvée. Recherche plus large...</p>";
        
        // Search for similar company names
        $stmt = $conn->prepare("SELECT id_compagnie, nom, statut FROM compagnie WHERE nom LIKE '%Fly%' ORDER BY nom");
        $stmt->execute();
        $similarCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($similarCompanies) {
            echo "<p>Compagnies similaires trouvées :</p>";
            foreach ($similarCompanies as $company) {
                echo "<p>- " . htmlspecialchars($company['nom']) . " (ID: {$company['id_compagnie']})</p>";
            }
        }
    }
    
    echo "<h3>2. Test de la logique de recherche :</h3>";
    
    // Simulate the search query used in the users.php file
    $searchTerm = '%Flybus%';
    echo "<p>Terme de recherche utilisé : <strong>{$searchTerm}</strong></p>";
    
    // Test the company search query
    $stmt = $conn->prepare("
        SELECT DISTINCT c.id_compagnie, c.nom, 
               (SELECT COUNT(*) FROM utilisateur u WHERE u.id_compagnie = c.id_compagnie) as user_count
        FROM compagnie c 
        LEFT JOIN utilisateur u ON c.id_compagnie = u.id_compagnie
        WHERE c.nom LIKE ? OR u.nom LIKE ?
        ORDER BY c.nom
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Résultats de la recherche :</p>";
    if ($searchResults) {
        foreach ($searchResults as $result) {
            echo "<p>- " . htmlspecialchars($result['nom']) . " : {$result['user_count']} utilisateur(s)</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Aucun résultat trouvé</p>";
    }
    
    echo "<h3>3. Vérification des rôles utilisateurs :</h3>";
    
    // Check what roles exist in the database
    $stmt = $conn->query("SELECT DISTINCT rôle FROM utilisateur ORDER BY rôle");
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>Rôles trouvés : " . implode(', ', array_map('htmlspecialchars', $roles)) . "</p>";
    
    echo "<h3>4. Test de la requête utilisateur par compagnie :</h3>";
    
    if (!empty($flybusCompanies)) {
        $companyId = $flybusCompanies[0]['id_compagnie'];
        echo "<p>Test pour compagnie ID : <strong>{$companyId}</strong></p>";
        
        // Test the user query used in the display logic
        $stmt = $conn->prepare("SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_compagnie = ? ORDER BY u.nom");
        $stmt->execute([$companyId]);
        $testUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>Utilisateurs trouvés par requête directe : <strong>" . count($testUsers) . "</strong></p>";
        
        if ($testUsers) {
            foreach ($testUsers as $user) {
                echo "<p>- " . htmlspecialchars($user['nom'] . ' ' . ($user['prenom'] ?? '')) . " (" . htmlspecialchars($user['rôle']) . ") - Statut: " . htmlspecialchars($user['statut']) . "</p>";
            }
        }
    }
    
    echo "<h3 style='color: green;'>✅ Diagnostic terminé</h3>";
    echo "<p>Si vous voyez des utilisateurs dans la base de données mais pas dans l'interface, le problème est probablement dans la logique d'affichage PHP.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Liens utiles :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php?tab=by_company&search=Flybus'>Page concernée</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "</ul>";
?>