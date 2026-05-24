<?php
session_start();

echo "<h2>Configuration Debug</h2>";

// Check current constants
echo "<h3>Defined Constants:</h3>";
echo "<ul>";
echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "</li>";
echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "</li>";
echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : 'NOT DEFINED') . "</li>";
echo "<li>DB_PASS: " . (defined('DB_PASS') ? (DB_PASS === '' ? '[EMPTY STRING]' : '[SET]') : 'NOT DEFINED') . "</li>";
echo "</ul>";

// Check environment variables
echo "<h3>Environment Variables:</h3>";
echo "<ul>";
echo "<li>DB_HOST: " . (getenv('DB_HOST') ?: 'NOT SET') . "</li>";
echo "<li>DB_NAME: " . (getenv('DB_NAME') ?: 'NOT SET') . "</li>";
echo "<li>DB_USER: " . (getenv('DB_USER') ?: 'NOT SET') . "</li>";
echo "<li>DB_PASS: " . (getenv('DB_PASS') ?: 'NOT SET') . "</li>";
echo "</ul>";

// Check _ENV superglobal
echo "<h3>\$_ENV Array:</h3>";
echo "<ul>";
echo "<li>DB_HOST: " . (isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'NOT SET') . "</li>";
echo "<li>DB_NAME: " . (isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'NOT SET') . "</li>";
echo "<li>DB_USER: " . (isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'NOT SET') . "</li>";
echo "<li>DB_PASS: " . (isset($_ENV['DB_PASS']) ? $_ENV['DB_PASS'] : 'NOT SET') . "</li>";
echo "</ul>";

// Test the actual getPDO function logic
echo "<h3>getPDO Logic Simulation:</h3>";
require_once __DIR__ . '/../app/config/config.php';

$host = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1'));
$name = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'u169849183_transinter'));
$user = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'u169849183_root'));
$pass = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? 'Rupla@2001'));

echo "<ul>";
echo "<li>Final HOST: " . $host . "</li>";
echo "<li>Final NAME: " . $name . "</li>";
echo "<li>Final USER: " . $user . "</li>";
echo "<li>Final PASS: " . ($pass === '' ? '[EMPTY]' : '[SET]') . "</li>";
echo "</ul>";

// Try actual connection
echo "<h3>Actual Connection Test:</h3>";
require_once __DIR__ . '/../app/config/Database.php';

try {
    $pdo = getPDO();
    echo "<p style='color: green;'>✅ Connection successful!</p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "<p>Query result: " . $result['test'] . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
```

```
<?php
// Debug configuration file
require_once '../app/config/config.php';

echo "<h1>Debug Configuration</h1>";

// Test database connection
try {
    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $name = defined('DB_NAME') ? DB_NAME : 'transinter_db';
    $user = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'u169849183_u169849183_roo'));  // CORRIGÉ
    $pass = defined('DB_PASS') ? DB_PASS : '';
    
    echo "<p>Host: $host</p>";
    echo "<p>Database: $name</p>";
    echo "<p>User: $user</p>";
    
    $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<p style='color:green;'>✅ Database connection successful</p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
}
?>