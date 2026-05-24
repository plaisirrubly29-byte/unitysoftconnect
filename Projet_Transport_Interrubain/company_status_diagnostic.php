<?php
// Diagnostic script to check company status values
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Diagnostic des statuts des compagnies</h2>";

try {
    $conn = getPDO();
    
    // Get all companies with their status values
    $stmt = $conn->query("SELECT id_compagnie, nom, statut FROM compagnie ORDER BY nom");
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Status actuels dans la base de données :</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Statut (DB)</th><th>Type</th><th>Interprétation</th></tr>";
    
    foreach ($companies as $company) {
        $status = $company['statut'];
        $statusType = gettype($status);
        $interpretation = '';
        
        // Check how the system interprets this status
        if ($status == 1 || $status == 'actif') {
            $interpretation = 'ACTIVE';
        } else {
            $interpretation = 'BLOQUEE';
        }
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($company['id_compagnie']) . "</td>";
        echo "<td>" . htmlspecialchars($company['nom']) . "</td>";
        echo "<td><strong>" . htmlspecialchars(var_export($status, true)) . "</strong></td>";
        echo "<td>" . $statusType . "</td>";
        echo "<td style='background-color: " . ($interpretation === 'ACTIVE' ? '#90EE90' : '#FFB6C1') . "'>" . $interpretation . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Test des requêtes d'activation :</h3>";
    
    // Test the specific company 'Rotation' that's having issues
    $stmt = $conn->prepare("SELECT id_compagnie, nom, statut FROM compagnie WHERE nom = ?");
    $stmt->execute(['Rotation']);
    $rotation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($rotation) {
        echo "<p><strong>Compagnie 'Rotation' :</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $rotation['id_compagnie'] . "</li>";
        echo "<li>Nom: " . htmlspecialchars($rotation['nom']) . "</li>";
        echo "<li>Statut actuel: <strong>" . var_export($rotation['statut'], true) . "</strong></li>";
        echo "<li>Type: " . gettype($rotation['statut']) . "</li>";
        echo "</ul>";
        
        // Test what happens when we try to activate it
        echo "<h4>Test d'activation (simulation) :</h4>";
        
        // Current activation query from the code
        echo "<p>Query actuelle: UPDATE compagnie SET statut = 'actif' WHERE id_compagnie = ?</p>";
        
        // Test what the status would be after activation
        $simulatedStatus = 'actif';
        $wouldBeActive = ($simulatedStatus == 1 || $simulatedStatus == 'actif');
        echo "<p>Après activation, statut serait: '" . $simulatedStatus . "'</p>";
        echo "<p>Serait considéré comme actif: " . ($wouldBeActive ? '<span style="color: green;">OUI</span>' : '<span style="color: red;">NON</span>') . "</p>";
        
        // Test alternative approaches
        echo "<h4>Tests d'autres approches :</h4>";
        
        $testStatuses = [1, '1', 'actif', 'active', true];
        foreach ($testStatuses as $testStatus) {
            $isActive = ($testStatus == 1 || $testStatus == 'actif');
            echo "<p>Status '" . var_export($testStatus, true) . "' -> Actif: " . ($isActive ? '<span style="color: green;">OUI</span>' : '<span style="color: red;">NON</span>') . "</p>";
        }
        
    } else {
        echo "<p>Compagnie 'Rotation' non trouvée</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Recommandations :</h3>";
echo "<ol>";
echo "<li>Vérifier si le problème vient d'une incohérence dans les valeurs de statut</li>";
echo "<li>Considérer d'uniformiser les valeurs de statut (toujours utiliser 1/0 ou 'actif'/'inactif')</li>";
echo "<li>Vérifier si l'activation met à jour correctement la base de données</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/admin/companies.php'>Retour à la gestion des compagnies</a></p>";
?>