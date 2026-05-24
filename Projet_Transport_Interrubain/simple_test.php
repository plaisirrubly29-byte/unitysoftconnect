<?php
// Simple test to bypass all controllers and test basic functionality

require_once 'app/config/config.php';

echo "<h1>Simple Direct Test</h1>";

// Test database connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "<p>✅ Database connected successfully</p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM compagnie WHERE statut = '1'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Active companies: " . $result['count'] . "</p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
    exit;
}

// Test session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

echo "<p>✅ Session working</p>";

// Test SITE_URL constant
echo "<p>Site URL: " . SITE_URL . "</p>";

echo "<h2>All basic components working!</h2>";
echo "<p>The issue is likely in the controller or view rendering.</p>";

// Simple HTML output
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Page</title>
</head>
<body>
    <h1>Welcome to TransInter</h1>
    <p>This is a simple test page to confirm the basic setup works.</p>
    <a href="/">Go to main site</a>
</body>
</html>