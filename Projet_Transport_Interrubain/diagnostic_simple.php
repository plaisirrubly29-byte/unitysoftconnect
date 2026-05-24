<?php
// Simple diagnostic to identify the 500 error cause

echo "<h1>Simple Diagnostic</h1>";

// Test 1: Basic PHP execution
echo "<h2>Test 1: PHP Execution</h2>";
echo "<p>✅ PHP is working</p>";

// Test 2: Check if config file exists and is readable
echo "<h2>Test 2: Config File Access</h2>";
$configPath = __DIR__ . '/app/config/config.php';
if (file_exists($configPath)) {
    echo "<p>✅ Config file exists</p>";
    if (is_readable($configPath)) {
        echo "<p>✅ Config file is readable</p>";
    } else {
        echo "<p>❌ Config file is not readable</p>";
    }
} else {
    echo "<p>❌ Config file not found</p>";
}

// Test 3: Try to include config file
echo "<h2>Test 3: Config File Inclusion</h2>";
try {
    require_once 'app/config/config.php';
    echo "<p>✅ Config file included successfully</p>";
    
    // Test if constants are defined
    if (defined('DB_HOST')) {
        echo "<p>✅ DB_HOST defined: " . DB_HOST . "</p>";
    }
    if (defined('DB_NAME')) {
        echo "<p>✅ DB_NAME defined: " . DB_NAME . "</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Error including config: " . $e->getMessage() . "</p>";
}

// Test 4: Database connection test
echo "<h2>Test 4: Database Connection</h2>";
try {
    if (defined('DB_HOST') && defined('DB_NAME')) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo "<p>✅ Database connection successful</p>";
    } else {
        echo "<p>❌ Database constants not properly defined</p>";
    }
} catch (PDOException $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
}

// Test 5: Check required directories
echo "<h2>Test 5: Directory Structure</h2>";
$requiredDirs = ['app', 'app/config', 'app/controllers', 'public'];
foreach ($requiredDirs as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "<p>✅ Directory exists: " . $dir . "</p>";
    } else {
        echo "<p>❌ Directory missing: " . $dir . "</p>";
    }
}

echo "<h2>Diagnostic Complete</h2>";
echo "<p>If you see errors above, that's likely the cause of your 500 error.</p>";
?>