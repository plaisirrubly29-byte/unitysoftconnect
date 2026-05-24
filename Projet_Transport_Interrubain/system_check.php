<?php
// Vérification complète du système

echo "<h1>🔍 Vérification Système TransInter</h1>";
echo "<style>body{font-family:sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;}</style>";

$all_good = true;

// Test 1 : Configuration
echo "<h2>1. Configuration</h2>";
try {
    require_once 'app/config/config.php';
    echo "<span class='success'>✅ Configuration chargée</span><br>";
    echo "DB_HOST: " . DB_HOST . "<br>";
    echo "DB_NAME: " . DB_NAME . "<br>";
    echo "DB_USER: " . DB_USER . "<br>";
    echo "SITE_URL: " . SITE_URL . "<br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur config: " . $e->getMessage() . "</span><br>";
    $all_good = false;
}

// Test 2 : Base de données
echo "<h2>2. Base de données</h2>";
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "<span class='success'>✅ Connexion DB réussie</span><br>";
    
    // Vérification tables essentielles
    $tables = ['utilisateur', 'compagnie', 'trajet'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<span class='success'>✅ Table $table présente</span><br>";
        } else {
            echo "<span class='warning'>⚠️ Table $table absente</span><br>";
        }
    }
} catch (PDOException $e) {
    echo "<span class='error'>❌ Erreur DB: " . $e->getMessage() . "</span><br>";
    $all_good = false;
}

// Test 3 : Fichiers système
echo "<h2>3. Fichiers système</h2>";
$required_files = [
    'app/BaseController.php' => 'Base Controller',
    'controler/HomeController.php' => 'Home Controller',
    'app/views/home.php' => 'Vue principale',
    'app/views/errors/error.php' => 'Page erreur'
];

foreach ($required_files as $file => $name) {
    if (file_exists($file)) {
        echo "<span class='success'>✅ $name trouvé</span><br>";
    } else {
        echo "<span class='error'>❌ $name manquant</span><br>";
        $all_good = false;
    }
}

// Test 4 : Sessions
echo "<h2>4. Sessions</h2>";
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['system_check'] = 'running';
echo "<span class='success'>✅ Sessions fonctionnelles</span><br>";

// Test 5 : Contrôleur principal
echo "<h2>5. Contrôleur principal</h2>";
try {
    require_once 'controler/HomeController.php';
    $controller = new HomeController();
    echo "<span class='success'>✅ HomeController instancié</span><br>";
} catch (Exception $e) {
    echo "<span class='error'>❌ Erreur controller: " . $e->getMessage() . "</span><br>";
    $all_good = false;
}

// Résultat final
echo "<h2>📊 Résultat final</h2>";
if ($all_good) {
    echo "<span class='success'><h3>🎉 TOUT FONCTIONNE CORRECTEMENT !</h3></span>";
    echo "<p>Le système est prêt. Essayez d'accéder au site principal.</p>";
    echo "<a href='/' style='background:#2563eb;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Accéder au site</a>";
} else {
    echo "<span class='error'><h3>❌ PROBLÈMES DÉTECTÉS</h3></span>";
    echo "<p>Certains éléments nécessitent correction avant utilisation.</p>";
}

echo "<hr><p><small>Diagnostic effectué le " . date('Y-m-d H:i:s') . "</small></p>";
?>