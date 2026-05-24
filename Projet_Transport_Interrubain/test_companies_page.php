<?php
// Test script to verify companies page functionality
session_start();

echo "<h2>Test de la page des compagnies</h2>";

// Simulate admin session
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['user_nom'] = 'Test Admin';

echo "<h3>1. Test des dépendances :</h3>";

// Test required files
$requiredFiles = [
    __DIR__ . '/app/config/session_config.php',
    __DIR__ . '/app/config/config.php',
    __DIR__ . '/app/config/Database.php',
    __DIR__ . '/app/core/ActivityLogger.php',
    __DIR__ . '/app/core/ErrorLogger.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ " . basename($file) . " trouvé</p>";
    } else {
        echo "<p style='color: red;'>✗ " . basename($file) . " manquant</p>";
    }
}

echo "<h3>2. Test de la connexion à la base de données :</h3>";

try {
    require_once __DIR__ . '/app/config/Database.php';
    $conn = getPDO();
    echo "<p style='color: green;'>✓ Connexion à la base de données réussie</p>";
    
    // Test companies table
    $stmt = $conn->query("SHOW TABLES LIKE 'compagnie'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'compagnie' existe</p>";
        
        // Count companies
        $stmt = $conn->query("SELECT COUNT(*) as count FROM compagnie");
        $count = $stmt->fetch()['count'];
        echo "<p>Nombre de compagnies : <strong>{$count}</strong></p>";
        
        // Show sample data
        if ($count > 0) {
            $stmt = $conn->query("SELECT id_compagnie, nom, matricule, statut FROM compagnie ORDER BY nom LIMIT 3");
            $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Échantillon de compagnies :</h4>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Nom</th><th>Matricule</th><th>Statut</th></tr>";
            foreach ($companies as $company) {
                $status = $company['statut'] ? 'Actif' : 'Inactif';
                echo "<tr>";
                echo "<td>" . htmlspecialchars($company['id_compagnie']) . "</td>";
                echo "<td>" . htmlspecialchars($company['nom']) . "</td>";
                echo "<td>" . htmlspecialchars($company['matricule']) . "</td>";
                echo "<td>" . $status . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<p style='color: red;'>✗ Table 'compagnie' introuvable</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur de connexion : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>3. Test des classes de logging :</h3>";

try {
    require_once __DIR__ . '/app/core/ActivityLogger.php';
    require_once __DIR__ . '/app/core/ErrorLogger.php';
    
    // Test ActivityLogger
    ActivityLogger::logActivity('test_activity', 'Test de l\'activité logger', 1, 'Test Admin');
    echo "<p style='color: green;'>✓ ActivityLogger fonctionnel</p>";
    
    // Test ErrorLogger
    ErrorLogger::log('Test error message', 'TEST', 'test_companies_page.php');
    echo "<p style='color: green;'>✓ ErrorLogger fonctionnel</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur avec les loggers : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>4. Recommandations :</h3>";
echo "<ol>";
echo "<li>Si la page affiche toujours une erreur 500, vérifiez les logs d'erreur du serveur</li>";
echo "<li>Vérifiez les permissions des fichiers et dossiers</li>";
echo "<li>Assurez-vous que PHP a accès en écriture au dossier app/logs/</li>";
echo "<li>Consultez les logs dans /admin/view_errors.php</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/admin/companies.php'>Accéder à la page des compagnies</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/view_errors.php'>Voir les logs d'erreurs</a></p>";
?>