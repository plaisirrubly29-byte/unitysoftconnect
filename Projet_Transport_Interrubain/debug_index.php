<?php
// Diagnostic complet de l'erreur index.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Diagnostic de l'erreur index.php</h1>";

// Test 1: Chargement du fichier de configuration
echo "<h2>Test 1: Configuration</h2>";
try {
    require_once 'app/config/config.php';
    echo "<p style='color: green;'>✅ Fichier config.php chargé</p>";
    echo "<ul>";
    echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NON DÉFINI') . "</li>";
    echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NON DÉFINI') . "</li>";
    echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : 'NON DÉFINI') . "</li>";
    echo "<li>SITE_URL: " . (defined('SITE_URL') ? SITE_URL : 'NON DÉFINI') . "</li>";
    echo "<li>SITE_NAME: " . (defined('SITE_NAME') ? SITE_NAME : 'NON DÉFINI') . "</li>";
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur config.php: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Connexion base de données via BaseController
echo "<h2>Test 2: BaseController</h2>";
try {
    require_once 'app/BaseController.php';
    echo "<p style='color: green;'>✅ Fichier BaseController.php chargé</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur BaseController.php: " . $e->getMessage() . "</p>";
    echo "<p>Fichier: " . $e->getFile() . "</p>";
    echo "<p>Ligne: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    exit;
}

// Test 3: Instanciation de BaseController
echo "<h2>Test 3: Instanciation BaseController</h2>";
try {
    $base = new BaseController();
    echo "<p style='color: green;'>✅ BaseController instancié avec succès</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur instanciation BaseController: " . $e->getMessage() . "</p>";
    echo "<p>Fichier: " . $e->getFile() . "</p>";
    echo "<p>Ligne: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    exit;
}

// Test 4: Chargement du HomeController
echo "<h2>Test 4: HomeController</h2>";
try {
    require_once 'controler/HomeController.php';
    echo "<p style='color: green;'>✅ Fichier HomeController.php chargé</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur HomeController.php: " . $e->getMessage() . "</p>";
    echo "<p>Fichier: " . $e->getFile() . "</p>";
    echo "<p>Ligne: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    exit;
}

// Test 5: Instanciation du HomeController
echo "<h2>Test 5: Instanciation HomeController</h2>";
try {
    $controller = new HomeController();
    echo "<p style='color: green;'>✅ HomeController instancié avec succès</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur instanciation HomeController: " . $e->getMessage() . "</p>";
    echo "<p>Fichier: " . $e->getFile() . "</p>";
    echo "<p>Ligne: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    exit;
}

// Test 6: Vérification de la vue home.php
echo "<h2>Test 6: Vue home.php</h2>";
$viewPath = __DIR__ . '/app/views/home.php';
if (file_exists($viewPath)) {
    echo "<p style='color: green;'>✅ Fichier home.php existe</p>";
    echo "<p>Chemin: " . $viewPath . "</p>";
} else {
    echo "<p style='color: red;'>❌ Fichier home.php introuvable</p>";
    echo "<p>Chemin recherché: " . $viewPath . "</p>";
}

// Test 7: Vérification du CSRFTokenManager
echo "<h2>Test 7: CSRFTokenManager</h2>";
$csrfPath = __DIR__ . '/app/core/CSRFTokenManager.php';
if (file_exists($csrfPath)) {
    echo "<p style='color: green;'>✅ Fichier CSRFTokenManager.php existe</p>";
    try {
        require_once $csrfPath;
        echo "<p style='color: green;'>✅ CSRFTokenManager chargé</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Erreur chargement CSRFTokenManager: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Fichier CSRFTokenManager.php introuvable</p>";
}

// Test 8: Simulation d'appel de la méthode index()
echo "<h2>Test 8: Appel de la méthode index()</h2>";
try {
    session_start();
    $controller->index();
    echo "<p style='color: green;'>✅ Méthode index() exécutée avec succès</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur lors de l'exécution de index(): " . $e->getMessage() . "</p>";
    echo "<p>Fichier: " . $e->getFile() . "</p>";
    echo "<p>Ligne: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>Diagnostic terminé</h2>";
?>
