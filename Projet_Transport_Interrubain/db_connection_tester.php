<?php
// Database Connection Tester for Hostinger
echo "<h2>Test de Connexion Base de Données Hostinger</h2>";

// Test different common configurations
$configurations = [
    [
        'name' => 'Configuration CORRECTE - Utilisée',
        'host' => '127.0.0.1',
        'db' => 'u169849183_transinter',
        'user' => 'u169849183_u169849183_roo',  // CORRIGÉ
        'pass' => 'Rupla@2001'
    ],
    [
        'name' => 'Configuration Actuelle (Ancienne)',
        'host' => '127.0.0.1',
        'db' => 'u169849183_transinter',
        'user' => 'u169849183_root',
        'pass' => 'Rupla@2001'
    ],
    [
        'name' => 'Alternative sans _root',
        'host' => '127.0.0.1',
        'db' => 'u169849183_transinter',
        'user' => 'u169849183',
        'pass' => 'Rupla@2001'
    ],
    [
        'name' => 'Localhost instead of IP',
        'host' => 'localhost',
        'db' => 'u169849183_transinter',
        'user' => 'u169849183_root',
        'pass' => 'Rupla@2001'
    ]
];

echo "<h3>Test des différentes configurations :</h3>";

foreach ($configurations as $config) {
    echo "<h4>{$config['name']} :</h4>";
    echo "<ul>";
    echo "<li>Hôte: {$config['host']}</li>";
    echo "<li>Base: {$config['db']}</li>";
    echo "<li>Utilisateur: {$config['user']}</li>";
    echo "<li>Mot de passe: ***</li>";
    echo "</ul>";
    
    try {
        $dsn = "mysql:host={$config['host']};dbname={$config['db']};charset=utf8mb4";
        $pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        echo "<p style='color: green;'>✅ CONNEXION RÉUSSIE!</p>";
        
        // Test basic query
        $stmt = $pdo->query("SELECT VERSION() as version");
        $version = $stmt->fetch();
        echo "<p>Version MySQL: " . htmlspecialchars($version['version']) . "</p>";
        
        // Found working config - show what to update
        echo "<h4 style='color: green;'>Configuration correcte trouvée!</h4>";
        echo "<p>Mettez à jour app/config/config.php avec ces paramètres :</p>";
        echo "<pre>";
        echo "define('DB_HOST', '{$config['host']}');\n";
        echo "define('DB_NAME', '{$config['db']}');\n";
        echo "define('DB_USER', '{$config['user']}');\n";
        echo "define('DB_PASS', '{$config['pass']}');\n";
        echo "</pre>";
        
        break;
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ ÉCHEC: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        // Provide specific guidance
        if (strpos($e->getMessage(), 'Access denied') !== false) {
            echo "<p><strong>Problème:</strong> Identifiants incorrects</p>";
            echo "<p><strong>Solution:</strong> Vérifiez vos identifiants dans le panel Hostinger</p>";
        } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
            echo "<p><strong>Problème:</strong> Base de données introuvable</p>";
            echo "<p><strong>Solution:</strong> Créez la base de données dans Hostinger</p>";
        }
    }
    
    echo "<hr>";
}

echo "<h3>Actions à entreprendre :</h3>";
echo "<ol>";
echo "<li>Connectez-vous à votre panel Hostinger</li>";
echo "<li>Vérifiez les identifiants exacts de votre base de données MySQL</li>";
echo "<li>La première configuration (CORRECTE) utilise le bon nom d'utilisateur</li>";
echo "<li>Mettez à jour app/config/config.php avec les bons identifiants</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>