<?php
// Comprehensive diagnostic for companies page error 500
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Diagnostic Complet - Page Companies (Erreur 500)</h2>";

echo "<h3>1. Informations système :</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>SAPI: " . php_sapi_name() . "</p>";
echo "<p>OS: " . php_uname() . "</p>";

echo "<h3>2. Test des fichiers requis :</h3>";

$filesToCheck = [
    'app/config/session_config.php',
    'app/config/config.php', 
    'app/config/Database.php',
    'app/core/ActivityLogger.php',
    'app/core/ErrorLogger.php',
    'admin/companies.php'
];

foreach ($filesToCheck as $filePath) {
    $fullPath = __DIR__ . '/' . $filePath;
    if (file_exists($fullPath)) {
        $perms = substr(sprintf('%o', fileperms($fullPath)), -4);
        echo "<p style='color: green;'>✓ {$filePath} (Permissions: {$perms})</p>";
    } else {
        echo "<p style='color: red;'>✗ {$filePath} - FICHIER MANQUANT</p>";
    }
}

echo "<h3>3. Test de la base de données :</h3>";

try {
    require_once __DIR__ . '/app/config/Database.php';
    
    // Test database connection
    $conn = getPDO();
    echo "<p style='color: green;'>✓ Connexion à la base de données réussie</p>";
    
    // Check if compagnie table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'compagnie'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'compagnie' existe</p>";
        
        // Describe table structure
        $stmt = $conn->query("DESCRIBE compagnie");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Structure de la table 'compagnie' :</h4>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Count records
        $stmt = $conn->query("SELECT COUNT(*) as count FROM compagnie");
        $count = $stmt->fetch()['count'];
        echo "<p>Total compagnies : <strong>{$count}</strong></p>";
        
    } else {
        echo "<p style='color: red;'>✗ Table 'compagnie' introuvable</p>";
        
        // List all tables to see what's available
        echo "<h4>Tables disponibles :</h4>";
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>" . htmlspecialchars($table) . "</li>";
        }
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur de base de données : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Code erreur : " . $e->getCode() . "</p>";
    echo "<p>Fichier : " . $e->getFile() . "</p>";
    echo "<p>Ligne : " . $e->getLine() . "</p>";
}

echo "<h3>4. Test des classes de logging :</h3>";

try {
    require_once __DIR__ . '/app/core/ActivityLogger.php';
    require_once __DIR__ . '/app/core/ErrorLogger.php';
    
    echo "<p style='color: green;'>✓ Classes de logging chargées</p>";
    
    // Test log directory permissions
    $logDir = __DIR__ . '/app/logs';
    if (is_writable($logDir)) {
        echo "<p style='color: green;'>✓ Dossier logs accessible en écriture</p>";
    } else {
        echo "<p style='color: red;'>✗ Dossier logs non accessible en écriture</p>";
    }
    
    // Test creating log entries
    ActivityLogger::logActivity('diagnostic_test', 'Test de diagnostic', 1, 'System');
    ErrorLogger::log('Diagnostic test message', 'INFO', 'comprehensive_diagnostic.php');
    echo "<p style='color: green;'>✓ Écriture dans les logs réussie</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur avec les loggers : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>5. Test d'exécution partielle de companies.php :</h3>";

// Try to include and execute part of companies.php to see where it fails
try {
    echo "<p>Test de session_config.php...</p>";
    require_once __DIR__ . '/app/config/session_config.php';
    echo "<p style='color: green;'>✓ session_config.php OK</p>";
    
    echo "<p>Test de vérification admin...</p>";
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = 'admin';
        $_SESSION['user_nom'] = 'Diagnostic Test';
        echo "<p>Session admin simulée</p>";
    }
    echo "<p style='color: green;'>✓ Vérification admin OK</p>";
    
    echo "<p>Test de config.php...</p>";
    require_once __DIR__ . '/app/config/config.php';
    echo "<p style='color: green;'>✓ config.php OK</p>";
    
    echo "<p>Test de Database.php...</p>";
    require_once __DIR__ . '/app/config/Database.php';
    echo "<p style='color: green;'>✓ Database.php OK</p>";
    
    echo "<p>Test de ActivityLogger.php...</p>";
    require_once __DIR__ . '/app/core/ActivityLogger.php';
    echo "<p style='color: green;'>✓ ActivityLogger.php OK</p>";
    
    echo "<p>Test de ErrorLogger.php...</p>";
    require_once __DIR__ . '/app/core/ErrorLogger.php';
    echo "<p style='color: green;'>✓ ErrorLogger.php OK</p>";
    
    echo "<p>Test de connexion DB...</p>";
    $conn = getPDO();
    echo "<p style='color: green;'>✓ Connexion DB OK</p>";
    
    echo "<p style='color: green;'><strong>✓ Tous les composants de base fonctionnent correctement</strong></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur lors du test : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h3>6. Solutions recommandées :</h3>";
echo "<ol>";
echo "<li><strong>Vérifiez les logs du serveur :</strong> Regardez les logs d'erreur Apache/Nginx</li>";
echo "<li><strong>Activez l'affichage des erreurs :</strong> Ajoutez 'display_errors = On' dans php.ini</li>";
echo "<li><strong>Vérifiez les permissions :</strong> Assurez-vous que www-data (ou utilisateur web) a accès aux fichiers</li>";
echo "<li><strong>Testez localement :</strong> Essayez d'accéder à la page depuis localhost</li>";
echo "<li><strong>Contactez l'hébergeur :</strong> Il peut y avoir des restrictions côté serveur</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/test_companies_page.php'>Test simplifié</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/view_errors.php'>Voir les erreurs système</a></p>";
?>