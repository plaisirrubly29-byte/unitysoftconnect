<?php
session_start();

echo "<h2>Database Connection Test</h2>";

// Check if we're on localhost or production
$httpHost = $_SERVER['HTTP_HOST'] ?? 'unknown';
$isLocalhost = (strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false);

echo "<p><strong>Server Detection:</strong></p>";
echo "<ul>";
echo "<li>HTTP_HOST: " . htmlspecialchars($httpHost) . "</li>";
echo "<li>Is Localhost: " . ($isLocalhost ? 'Yes' : 'No') . "</li>";
echo "</ul>";

// Check current database configuration
echo "<p><strong>Current Configuration Constants:</strong></p>";
echo "<ul>";
echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "</li>";
echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "</li>";
echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : 'NOT DEFINED') . "</li>";
echo "<li>DB_PASS: " . (defined('DB_PASS') ? (strlen(DB_PASS) > 0 ? '[SET]' : '[EMPTY]') : 'NOT DEFINED') . "</li>";
echo "</ul>";

// Try to connect to database
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

try {
    echo "<p><strong>Attempting Database Connection...</strong></p>";
    $conn = getPDO();
    echo "<p style='color: green;'><strong>✅ SUCCESS!</strong> Database connection established.</p>";
    
    // Test a simple query
    $stmt = $conn->query("SELECT VERSION() as version");
    $version = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>MySQL Version: " . htmlspecialchars($version['version']) . "</p>";
    
    // Check if required tables exist
    $tables = ['utilisateur', 'compagnie', 'vehicule', 'trajet'];
    echo "<p><strong>Checking required tables:</strong></p><ul>";
    foreach ($tables as $table) {
        try {
            $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<li>$table: ✅ Found (" . $result['count'] . " records)</li>";
        } catch (Exception $e) {
            echo "<li>$table: ❌ Error - " . $e->getMessage() . "</li>";
        }
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>❌ CONNECTION FAILED:</strong></p>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    
    // Show detailed connection info
    echo "<p><strong>Connection Details Attempted:</strong></p>";
    echo "<ul>";
    echo "<li>Host: " . (defined('DB_HOST') ? DB_HOST : 'undefined') . "</li>";
    echo "<li>Database: " . (defined('DB_NAME') ? DB_NAME : 'undefined') . "</li>";
    echo "<li>User: " . (defined('DB_USER') ? DB_USER : 'undefined') . "</li>";
    echo "</ul>";
}

// Check session info
echo "<p><strong>Session Info:</strong></p>";
echo "<ul>";
echo "<li>User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . "</li>";
echo "<li>User Role: " . (isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'Not set') . "</li>";
echo "<li>User Name: " . (isset($_SESSION['user_nom']) ? $_SESSION['user_nom'] : 'Not set') . "</li>";
echo "</ul>";

?>