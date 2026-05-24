<?php
// Diagnostic simple pour trouver la cause de l'erreur 500

echo "<h1>Diagnostic System</h1>";

// Test 1 : Configuration
echo "<h2>Test 1 : Configuration</h2>";
try {
    require_once 'app/config/config.php';
    echo "✅ Config chargée<br>";
    echo "DB_HOST: " . DB_HOST . "<br>";
    echo "DB_NAME: " . DB_NAME . "<br>";
} catch (Exception $e) {
    echo "❌ Erreur config: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2 : Connexion base de données
echo "<h2>Test 2 : Base de données</h2>";
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✅ Connexion DB réussie<br>";
    
    // Test requête simple
    $stmt = $pdo->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "✅ Requête test réussie<br>";
    
} catch (PDOException $e) {
    echo "❌ Erreur DB: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3 : Fichiers requis
echo "<h2>Test 3 : Fichiers</h2>";
$files = [
    'app/BaseController.php',
    'controler/HomeController.php',
    'app/views/home.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ $file trouvé<br>";
    } else {
        echo "❌ $file manquant<br>";
    }
}

echo "<h2>Diagnostic terminé</h2>";
echo "<p>Si tout est ✅, le problème est probablement dans le contrôleur ou la vue.</p>";
?>