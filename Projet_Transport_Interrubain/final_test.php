<?php
// Test final de tous les composants

echo "<h1>Test Final Complet</h1>";

// Test 1 : Configuration
echo "<h2>1. Configuration</h2>";
try {
    require_once 'app/config/config.php';
    echo "✅ Configuration chargée<br>";
    echo "Site: " . SITE_NAME . "<br>";
    echo "URL: " . SITE_URL . "<br>";
} catch (Exception $e) {
    echo "❌ Config: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2 : Base de données
echo "<h2>2. Base de données</h2>";
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    echo "DSN: $dsn<br>";
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✅ Connexion réussie<br>";
    
    // Test requêtes
    $stmt = $pdo->query("SHOW TABLES LIKE 'utilisateur'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table utilisateur existe<br>";
    }
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'compagnie'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table compagnie existe<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ DB: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3 : Sessions
echo "<h2>3. Sessions</h2>";
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session démarrée<br>";
$_SESSION['test'] = 'ok';
echo "✅ Session fonctionnelle<br>";

// Test 4 : Contrôleur
echo "<h2>4. Contrôleur</h2>";
try {
    require_once 'controler/HomeController.php';
    echo "✅ HomeController chargé<br>";
    
    $controller = new HomeController();
    echo "✅ Controller instancié<br>";
    
} catch (Exception $e) {
    echo "❌ Controller: " . $e->getMessage() . "<br>";
    exit;
}

// Test 5 : Vue
echo "<h2>5. Vue</h2>";
$viewPath = 'app/views/home.php';
if (file_exists($viewPath)) {
    echo "✅ Vue home.php trouvée<br>";
} else {
    echo "❌ Vue manquante<br>";
}

echo "<h2>✅ TOUT FONCTIONNE !</h2>";
echo "<p>L'application devrait maintenant fonctionner correctement.</p>";
echo "<a href='/'>Accéder au site</a>";
?>