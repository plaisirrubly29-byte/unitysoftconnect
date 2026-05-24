<?php
// Emergency Fix - Direct Database Connection Test
echo "<h2>🔧 Réparation d'Urgence - Test de Connexion Directe</h2>";

// Hard-coded database credentials (based on your previous information)
$host = '127.0.0.1';
$dbname = 'u169849183_transinter';
$username = 'u169849183_u169849183_roo';
$password = 'Rupla@2001';

echo "<h3>Test de connexion directe avec identifiants corrigés :</h3>";
echo "<ul>";
echo "<li><strong>Hôte:</strong> {$host}</li>";
echo "<li><strong>Base:</strong> {$dbname}</li>";
echo "<li><strong>Utilisateur:</strong> {$username}</li>";
echo "<li><strong>Mot de passe:</strong> ***</li>";
echo "</ul>";

try {
    // Direct PDO connection without config files
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #155724;'>🎉 CONNEXION RÉUSSIE !</h3>";
    echo "<p style='font-size: 1.1em; color: #155724;'><strong>La base de données fonctionne correctement !</strong></p>";
    echo "</div>";
    
    // Test basic queries
    echo "<h3>Tests de fonctionnalité :</h3>";
    
    // Test companies table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM compagnie");
        $count = $stmt->fetch()['count'];
        echo "<p style='color: green;'>✓ Table 'compagnie' : {$count} enregistrements</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠ Table 'compagnie' : " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    // Test users table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM utilisateur");
        $count = $stmt->fetch()['count'];
        echo "<p style='color: green;'>✓ Table 'utilisateur' : {$count} enregistrements</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠ Table 'utilisateur' : " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    // Create a working config file
    echo "<h3>🔧 Création d'un fichier de configuration de secours :</h3>";
    
    $backupConfig = "<?php
// Configuration de secours - Générée automatiquement
define('DB_HOST', '{$host}');
define('DB_NAME', '{$dbname}');
define('DB_USER', '{$username}');
define('DB_PASS', '{$password}');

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
";

    $configPath = __DIR__ . '/app/config/config_backup.php';
    if (file_put_contents($configPath, $backupConfig)) {
        echo "<p style='color: green;'>✓ Fichier de configuration de secours créé</p>";
        echo "<p>Chemin : " . htmlspecialchars($configPath) . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Impossible de créer le fichier de configuration</p>";
    }
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3 style='color: #0c5460;'>✅ SOLUTION TROUVÉE !</h3>";
    echo "<p><strong>La connexion base de données fonctionne avec ces identifiants.</strong></p>";
    echo "<p>Remplacez le contenu de <code>app/config/config.php</code> par celui du fichier de secours généré.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ ÉCHEC DE CONNEXION</h3>";
    echo "<p><strong>Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    
    // Specific error handling
    if (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<p><strong>Problème:</strong> Identifiants incorrects</p>";
        echo "<p><strong>Solution:</strong> Vérifiez le mot de passe dans Hostinger</p>";
    } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<p><strong>Problème:</strong> Base de données introuvable</p>";
        echo "<p><strong>Solution:</strong> Créez la base de données dans Hostinger</p>";
    } elseif (strpos($e->getMessage(), 'Host') !== false) {
        echo "<p><strong>Problème:</strong> Serveur de base de données injoignable</p>";
        echo "<p><strong>Solution:</strong> Vérifiez le statut du service MySQL dans Hostinger</p>";
    }
}

echo "<h3>Actions immédiates à entreprendre :</h3>";
echo "<ol>";
echo "<li><strong>Copiez le contenu du fichier config_backup.php</strong></li>";
echo "<li><strong>Remplacez le contenu de app/config/config.php</strong></li>";
echo "<li><strong>Testez l'application</strong></li>";
echo "<li><strong>Si toujours KO, contactez le support Hostinger</strong></li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/standalone_error.php?code=500'>Page d'erreur de secours</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/'>Accueil</a></p>";
?>