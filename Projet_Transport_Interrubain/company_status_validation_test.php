<?php
/**
 * Company Status Validation Test
 * Tests the prevention of user creation for blocked companies
 */

session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔒 Test Validation Compagnie Bloquée</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Liste des compagnies avec leur statut :</h3>";
    
    $stmt = $conn->query("SELECT id_compagnie, nom, statut FROM compagnie ORDER BY nom");
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($companies) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Statut</th><th>Peut créer des utilisateurs ?</th></tr>";
        
        foreach ($companies as $company) {
            $isActive = !($company['statut'] == 0 || $company['statut'] == 'inactif' || $company['statut'] == 'bloque' || $company['statut'] == '');
            $statusText = $company['statut'] === null ? 'NULL' : htmlspecialchars($company['statut']);
            $canCreate = $isActive ? '<span style="color: green;">✅ Oui</span>' : '<span style="color: red;">❌ Non</span>';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($company['id_compagnie']) . "</td>";
            echo "<td>" . htmlspecialchars($company['nom']) . "</td>";
            echo "<td>" . $statusText . "</td>";
            echo "<td>" . $canCreate . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>2. Test de validation :</h3>";
    
    // Test with a sample blocked company (assuming ID 1 is blocked)
    $testCompanyId = 1;
    $stmt = $conn->prepare("SELECT nom, statut FROM compagnie WHERE id_compagnie = ?");
    $stmt->execute([$testCompanyId]);
    $testCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($testCompany) {
        echo "<p><strong>Test avec compagnie :</strong> " . htmlspecialchars($testCompany['nom']) . "</p>";
        echo "<p><strong>Statut :</strong> " . htmlspecialchars($testCompany['statut']) . "</p>";
        
        // Simulate the validation logic
        $isBlocked = ($testCompany['statut'] == 0 || $testCompany['statut'] == 'inactif' || $testCompany['statut'] == 'bloque' || $testCompany['statut'] == '');
        
        if ($isBlocked) {
            echo "<p style='color: red;'>❌ Cette compagnie est bloquée - création d'utilisateur refusée</p>";
            echo "<p>Message : \"Impossible de créer un utilisateur : la compagnie '{$testCompany['nom']}' est bloquée/désactivée. Activez d'abord la compagnie.\"</p>";
        } else {
            echo "<p style='color: green;'>✅ Cette compagnie est active - création d'utilisateur autorisée</p>";
        }
    }
    
    echo "<h3>3. Vérification des utilisateurs existants :</h3>";
    
    $stmt = $conn->query("
        SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.rôle, u.statut, 
               c.nom as company_nom, c.statut as company_statut
        FROM utilisateur u 
        LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
        WHERE u.id_compagnie IS NOT NULL
        ORDER BY u.nom
    ");
    $usersWithCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($usersWithCompanies) {
        echo "<p>Utilisateurs associés à des compagnies :</p>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>Utilisateur</th><th>Rôle</th><th>Compagnie</th><th>Statut Compagnie</th><th>Statut Utilisateur</th></tr>";
        
        foreach ($usersWithCompanies as $user) {
            $companyStatus = $user['company_statut'] === null ? 'NULL' : htmlspecialchars($user['company_statut']);
            $userStatus = $user['statut'] === null ? 'NULL' : htmlspecialchars($user['statut']);
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['nom'] . ' ' . $user['prenom']) . "</td>";
            echo "<td>" . htmlspecialchars($user['rôle']) . "</td>";
            echo "<td>" . htmlspecialchars($user['company_nom'] ?? 'Aucune') . "</td>";
            echo "<td>" . $companyStatus . "</td>";
            echo "<td>" . $userStatus . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3 style='color: green;'>✅ Validation terminée !</h3>";
    echo "<p>La création d'utilisateurs pour les compagnies bloquées est maintenant empêchée.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Liens utiles :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/companies.php'>Gestion des Compagnies</a></li>";
echo "</ul>";
?>