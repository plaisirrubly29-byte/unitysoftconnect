<?php
// Root Cause Analysis for 500 Error
echo "<h2>Analyse de la Cause Racine de l'Erreur 500</h2>";

// Enable maximum error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h3>1. Test de base PHP :</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Extensions requises :</p>";
echo "<ul>";
echo "<li>PDO: " . (extension_loaded('pdo') ? '✓' : '✗') . "</li>";
echo "<li>PDO MySQL: " . (extension_loaded('pdo_mysql') ? '✓' : '✗') . "</li>";
echo "<li>Session: " . (extension_loaded('session') ? '✓' : '✗') . "</li>";
echo "</ul>";

echo "<h3>2. Test des chemins de fichiers :</h3>";

$pathsToTest = [
    'Config file' => __DIR__ . '/app/config/config.php',
    'Database file' => __DIR__ . '/app/config/Database.php',
    'Home view' => __DIR__ . '/app/views/home.php',
    'Error directory' => __DIR__ . '/app/views/errors/'
];

foreach ($pathsToTest as $name => $path) {
    $exists = file_exists($path) ? '✓' : '✗';
    $readable = is_readable($path) ? '✓' : '✗';
    echo "<p>{$name}: {$exists} Existe, {$readable} Lisible<br>";
    echo "Chemin: " . htmlspecialchars($path) . "</p>";
}

echo "<h3>3. Test de configuration :</h3>";

try {
    // Test config loading
    $configPath = __DIR__ . '/app/config/config.php';
    if (file_exists($configPath)) {
        require_once $configPath;
        echo "<p style='color: green;'>✓ Configuration chargée</p>";
        
        // Test database connection
        echo "<h4>Test de connexion base de données :</h4>";
        try {
            require_once __DIR__ . '/app/config/Database.php';
            $conn = getPDO();
            echo "<p style='color: green;'>✓ Connexion réussie</p>";
            
            // Test a simple query
            $stmt = $conn->query("SELECT 1 as test");
            if ($stmt->fetch()) {
                echo "<p style='color: green;'>✓ Requête test réussie</p>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Erreur base de données: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Fichier config introuvable</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur configuration: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>4. Test de session :</h3>";
try {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['diagnostic_test'] = 'working';
    echo "<p style='color: green;'>✓ Sessions fonctionnelles</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur session: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>5. Test d'inclusion de fichiers :</h3>";

$filesToInclude = [
    '/app/config/config.php',
    '/app/config/Database.php'
];

foreach ($filesToInclude as $file) {
    $fullPath = __DIR__ . $file;
    try {
        if (file_exists($fullPath)) {
            ob_start();
            require_once $fullPath;
            ob_end_clean();
            echo "<p style='color: green;'>✓ {$file} inclus avec succès</p>";
        } else {
            echo "<p style='color: red;'>✗ {$file} introuvable</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur inclusion {$file}: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<h3>Conclusions et Solutions :</h3>";
echo "<ol>";
echo "<li><strong>Utilisez la page d'erreur autonome</strong> : standalone_error.php</li>";
echo "<li><strong>Vérifiez les identifiants base de données</strong> dans app/config/config.php</li>";
echo "<li><strong>Assurez-vous que la base de données existe</strong> dans Hostinger</li>";
echo "<li><strong>Vérifiez les permissions fichiers</strong> (644 pour fichiers, 755 pour dossiers)</li>";
echo "<li><strong>Redémarrez le service PHP</strong> dans votre panel Hostinger</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/standalone_error.php?code=500'>Tester la page d'erreur autonome</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/simple_test.php'>Test PHP basique</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>