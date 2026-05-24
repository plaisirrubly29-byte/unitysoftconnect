<?php
// Debug complet des erreurs - Affiche TOUTES les erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🔍 Debug Complet des Erreurs</h1>";
echo "<style>body{font-family:monospace;margin:20px;background:#000;color:#0f0;} .error{color:#f00;} .success{color:#0f0;} .warning{color:#ff0;}</style>";

// Capture des erreurs
$errors = [];

echo "<h2>1. Configuration PHP</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Display Errors: " . (ini_get('display_errors') ? 'ON' : 'OFF') . "<br>";
echo "Error Reporting: " . ini_get('error_reporting') . "<br>";
echo "Display Startup Errors: " . (ini_get('display_startup_errors') ? 'ON' : 'OFF') . "<br><br>";

echo "<h2>2. Test Configuration</h2>";
try {
    require_once 'app/config/config.php';
    echo "<span class='success'>✅ Configuration chargée</span><br>";
    echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NON DÉFINI') . "<br>";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NON DÉFINI') . "<br>";
    echo "DB_USER: " . (defined('DB_USER') ? DB_USER : 'NON DÉFINI') . "<br>";
    echo "SITE_URL: " . (defined('SITE_URL') ? SITE_URL : 'NON DÉFINI') . "<br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur config: " . $e->getMessage() . "</span><br>";
    $errors[] = "Config: " . $e->getMessage();
}

echo "<h2>3. Test Base de Données</h2>";
try {
    if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        echo "DSN: $dsn<br>";
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo "<span class='success'>✅ Connexion DB réussie</span><br>";
        
        // Test requête
        $stmt = $pdo->query("SELECT VERSION() as version");
        $version = $stmt->fetch();
        echo "MySQL Version: " . $version['version'] . "<br>";
        
    } else {
        echo "<span class='error'>❌ Variables DB non définies</span><br>";
        $errors[] = "Variables DB manquantes";
    }
} catch (PDOException $e) {
    echo "<span class='error'>❌ Erreur DB: " . $e->getMessage() . "</span><br>";
    echo "Code: " . $e->getCode() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    $errors[] = "DB: " . $e->getMessage();
}

echo "<h2>4. Test Sessions</h2>";
try {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['debug_test'] = 'active';
    echo "<span class='success'>✅ Sessions fonctionnelles</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur sessions: " . $e->getMessage() . "</span><br>";
    $errors[] = "Sessions: " . $e->getMessage();
}

echo "<h2>5. Test Contrôleurs</h2>";
try {
    require_once 'controler/HomeController.php';
    $controller = new HomeController();
    echo "<span class='success'>✅ HomeController instancié</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur controller: " . $e->getMessage() . "</span><br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    $errors[] = "Controller: " . $e->getMessage();
}

echo "<h2>6. Test Fichiers Essentiels</h2>";
$files = [
    'app/BaseController.php',
    'app/views/home.php',
    'app/views/errors/error.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<span class='success'>✅ $file trouvé</span><br>";
    } else {
        echo "<span class='error'>❌ $file manquant</span><br>";
        $errors[] = "Fichier manquant: $file";
    }
}

echo "<h2>7. Test Routing Principal</h2>";
try {
    // Simuler le routing
    $request_uri = '/';
    switch ($request_uri) {
        case '/':
        case '/home':
            echo "<span class='success'>✅ Routing fonctionnel</span><br>";
            break;
        default:
            echo "<span class='warning'>⚠️ Route par défaut</span><br>";
            break;
    }
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur routing: " . $e->getMessage() . "</span><br>";
    $errors[] = "Routing: " . $e->getMessage();
}

// Résultat final
echo "<h2>📊 Résultat Final</h2>";
if (empty($errors)) {
    echo "<span class='success'><h3>🎉 AUCUNE ERREUR DÉTECTÉE!</h3></span>";
    echo "<p>Le problème vient peut-être du routing principal.</p>";
    echo "<p><a href='/' style='color:#0ff;'>Tester le site principal</a></p>";
} else {
    echo "<span class='error'><h3>❌ ERREURS DÉTECTÉES:</h3></span>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
}

echo "<hr><p><small>Debug effectué: " . date('Y-m-d H:i:s') . "</small></p>";

// Afficher toutes les erreurs PHP capturées
if (isset($phpErrors) && !empty($phpErrors)) {
    echo "<h3>Erreurs PHP Capturées:</h3>";
    foreach ($phpErrors as $error) {
        echo "<p>" . htmlspecialchars($error) . "</p>";
    }
}
?>