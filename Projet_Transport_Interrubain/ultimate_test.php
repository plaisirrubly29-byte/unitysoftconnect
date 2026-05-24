<?php
// Ultimate Simple Test - No Dependencies
echo "<h1>🎯 Test Ultime - Sans Dépendances</h1>";

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>État du système :</h2>";
echo "<ul>";
echo "<li>PHP Version: " . phpversion() . "</li>";
echo "<li>Working Directory: " . getcwd() . "</li>";
echo "<li>Script Location: " . __FILE__ . "</li>";
echo "</ul>";

echo "<h2>Tests de base :</h2>";

// Test 1: Basic PHP functionality
echo "<p>✅ PHP fonctionne</p>";

// Test 2: File system access
$testFile = __DIR__ . '/test_write.txt';
if (file_put_contents($testFile, 'test')) {
    echo "<p>✅ Accès écriture fichiers</p>";
    unlink($testFile);
} else {
    echo "<p>❌ Problème accès écriture</p>";
}

// Test 3: Session functionality
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['test'] = 'working';
if (isset($_SESSION['test'])) {
    echo "<p>✅ Sessions fonctionnelles</p>";
} else {
    echo "<p>❌ Problème sessions</p>";
}

// Test 4: Direct database connection with your credentials
echo "<h2>🔧 Test de Connexion Base de Données :</h2>";

$host = '127.0.0.1';
$dbname = 'u169849183_transinter';
$username = 'u169849183_u169849183_roo';
$password = 'Rupla@2001';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #155724;'>🎉 CONNEXION BASE DE DONNÉES RÉUSSIE !</h3>";
    echo "</div>";
    
    // If we get here, the database works
    echo "<h2>✅ SOLUTION IDENTIFIÉE</h2>";
    echo "<p><strong>Le problème est dans votre fichier de configuration.</strong></p>";
    
    // Generate working config content
    $workingConfig = "<?php
// Configuration corrigée - Générée automatiquement
define('DB_HOST', '$host');
define('DB_NAME', '$dbname');
define('DB_USER', '$username');
define('DB_PASS', '$password');

// Site configuration
\$protocol = (isset(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
\$host = \$_SERVER['HTTP_HOST'] ?? 'localhost';
define('SITE_URL', \$protocol . '://' . \$host . '/Projet_Transport_Interrubain');
define('SITE_NAME', 'TransInter');

// Error reporting
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', 0);

// Timezone
date_default_timezone_set('UTC');

// Security
define('PASSWORD_HASH_COST', 12);
?>";
    
    echo "<h3>📋 Contenu à copier dans app/config/config.php :</h3>";
    echo "<textarea style='width: 100%; height: 300px; font-family: monospace;'>" . htmlspecialchars($workingConfig) . "</textarea>";
    
    echo "<h3>🔧 Instructions de réparation :</h3>";
    echo "<ol>";
    echo "<li>Ouvrez votre fichier <code>app/config/config.php</code> via FTP ou votre panel Hostinger</li>";
    echo "<li>Remplacez TOUT le contenu par le code ci-dessus</li>";
    echo "<li>Enregistrez le fichier</li>";
    echo "<li>Testez votre application</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ ÉCHEC DE CONNEXION</h3>";
    echo "<p><strong>Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    
    echo "<h3>🛠️ Solutions alternatives :</h3>";
    echo "<ol>";
    echo "<li>Contactez le support Hostinger pour vérifier vos identifiants</li>";
    echo "<li>Vérifiez que la base de données <code>$dbname</code> existe</li>";
    echo "<li>Demandez à Hostinger de redémarrer le service MySQL</li>";
    echo "</ol>";
}

echo "<h2>Liens de test :</h2>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/'>Accueil</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/standalone_error.php'>Page d'erreur de secours</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><small>Ce test contourne complètement votre configuration pour identifier le problème racine.</small></p>";
?>