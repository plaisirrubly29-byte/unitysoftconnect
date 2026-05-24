<?php
// Test de la réponse AJAX du login
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Test de Login AJAX</h1>";

// Simuler une requête POST de login
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['login'] = '1';
$_POST['email'] = 'test_user'; // Remplacer par un nom d'utilisateur valide
$_POST['password'] = 'test_password'; // Remplacer par un mot de passe valide

// Charger les fichiers nécessaires
require_once 'app/config/config.php';
require_once 'app/BaseController.php';
require_once 'controler/HomeController.php';

try {
    $controller = new HomeController();
    $response = $controller->handleLogin();
    
    echo "<h2>✅ Réponse du contrôleur :</h2>";
    echo "<pre style='background: #f0f0f0; padding: 15px; border-radius: 5px;'>";
    print_r($response);
    echo "</pre>";
    
    echo "<h2>JSON encodé :</h2>";
    echo "<pre style='background: #f0f0f0; padding: 15px; border-radius: 5px;'>";
    echo json_encode($response, JSON_PRETTY_PRINT);
    echo "</pre>";
    
    echo "<h2>Type de la réponse :</h2>";
    echo "<p>Type: " . gettype($response) . "</p>";
    
    if (is_array($response)) {
        echo "<p style='color: green;'>✅ La réponse est bien un tableau</p>";
    } else {
        echo "<p style='color: red;'>❌ La réponse n'est PAS un tableau</p>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
    echo "<h2>❌ Erreur :</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Fichier:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Ligne:</strong> " . $e->getLine() . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "<hr>";
echo "<h2>Instructions :</h2>";
echo "<ol>";
echo "<li>La réponse doit être un tableau PHP</li>";
echo "<li>Le JSON encodé doit être valide (pas de caractères bizarres)</li>";
echo "<li>Si vous voyez des erreurs, corrigez-les avant de tester le login sur la page principale</li>";
echo "</ol>";
?>
