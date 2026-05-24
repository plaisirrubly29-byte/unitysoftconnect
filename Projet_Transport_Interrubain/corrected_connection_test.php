<?php
// Final Connection Test - Using Corrected Credentials
echo "<h2>Test de Connexion Final avec Identifiants Corrigés</h2>";

// CORRECTED configuration based on user input
$host = '127.0.0.1';
$dbname = 'u169849183_transinter';
$username = 'u169849183_u169849183_roo';  // This is the CORRECT username you provided
$password = 'Rupla@2001';

echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<h3>✅ Configuration Utilisée :</h3>";
echo "<ul>";
echo "<li><strong>Hôte:</strong> {$host}</li>";
echo "<li><strong>Base de données:</strong> {$dbname}</li>";
echo "<li><strong>Utilisateur:</strong> {$username}</li>";
echo "<li><strong>Mot de passe:</strong> ***</li>";
echo "</ul>";
echo "</div>";

try {
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #155724;'>🎉 CONNEXION RÉUSSIE !</h3>";
    echo "<p style='font-size: 1.1em; color: #155724;'><strong>Tous les systèmes sont opérationnels !</strong></p>";
    echo "</div>";
    
    // Test database information
    $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as db");
    $info = $stmt->fetch();
    
    echo "<h3>Informations Techniques :</h3>";
    echo "<ul>";
    echo "<li><strong>Version MySQL:</strong> " . htmlspecialchars($info['version']) . "</li>";
    echo "<li><strong>Base active:</strong> " . htmlspecialchars($info['db']) . "</li>";
    echo "</ul>";
    
    // Test essential tables
    $essentialTables = ['compagnie', 'utilisateur'];
    echo "<h3>État des Tables Essentielles :</h3>";
    
    foreach ($essentialTables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM {$table}");
            $count = $stmt->fetch()['count'];
            echo "<p style='color: green;'>✓ Table '{$table}': {$count} enregistrements</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Table '{$table}': " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3 style='color: #0c5460;'>🚀 Prochaines Étapes :</h3>";
    echo "<ol>";
    echo "<li><strong>Mettez à jour votre fichier de configuration</strong> avec ces identifiants</li>";
    echo "<li><strong>Testez toutes les fonctionnalités</strong> de l'application</li>";
    echo "<li><strong>Profitez de votre système</strong> TransInter pleinement opérationnel</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ ÉCHEC DE CONNEXION</h3>";
    echo "<p><strong>Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    
    // Specific error handling
    if (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<p><strong>Problème:</strong> Identifiants incorrects</p>";
        echo "<p><strong>Solution:</strong> Vérifiez le mot de passe dans votre panel Hostinger</p>";
    } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<p><strong>Problème:</strong> Base de données introuvable</p>";
        echo "<p><strong>Solution:</strong> Créez la base de données dans Hostinger</p>";
    }
}

echo "<h3>Liens de Navigation :</h3>";
echo "<div style='display: flex; gap: 15px; flex-wrap: wrap;'>";
echo "<a href='/Projet_Transport_Interrubain/admin/companies.php' style='padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>🏢 Gestion des Compagnies</a>";
echo "<a href='/Projet_Transport_Interrubain/admin/users.php' style='padding: 10px 15px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>👥 Gestion des Utilisateurs</a>";
echo "<a href='/Projet_Transport_Interrubain/' style='padding: 10px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;'>🏠 Accueil</a>";
echo "</div>";
?>