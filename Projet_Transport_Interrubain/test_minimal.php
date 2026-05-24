<?php
// Minimal test to isolate the 500 error

echo "<h1>Minimal Test</h1>";

// Test 1: Very basic PHP
echo "<h2>Test 1: Basic PHP</h2>";
echo "<p>PHP is working: " . phpversion() . "</p>";

// Test 2: Config file test
echo "<h2>Test 2: Config Loading</h2>";
try {
    require_once 'app/config/config.php';
    echo "<p>✅ Config loaded successfully</p>";
    echo "<p>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "</p>";
    echo "<p>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "</p>";
} catch (Exception $e) {
    echo "<p>❌ Config error: " . $e->getMessage() . "</p>";
    exit;
}

// Test 3: Database connection
echo "<h2>Test 3: Database Test</h2>";
if (defined('DB_HOST') && defined('DB_NAME')) {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        echo "<p>DSN: " . $dsn . "</p>";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo "<p>✅ Database connected successfully</p>";
    } catch (PDOException $e) {
        echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
        exit;
    }
} else {
    echo "<p>❌ Database constants not defined</p>";
    exit;
}

echo "<h2>All tests passed!</h2>";
echo "<p>Your basic setup is working. The 500 error is likely in the application routing or controllers.</p>";
?>