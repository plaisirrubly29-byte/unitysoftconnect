<?php
// Fichier pour gérer les callbacks OAuth

// Démarrer la session
session_start();

// Définir le chemin vers l'autoload
require_once __DIR__ . '/app/Core/autoloader.php';
// Charger la configuration de la base de données pour la fonction getPDO()
require_once __DIR__ . '/config/database.php';

// Charger les variables d'environnement
$envFile = __DIR__ . '/.env';
if (file_exists($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0) { continue; }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $val = trim($parts[1]);
            if ($key !== '') {
                $_ENV[$key] = $val;
                putenv($key . '=' . $val);
            }
        }
    }
}

// Initialiser le contrôleur d'authentification
$authController = new \App\Controllers\AuthController();

// Récupérer la route depuis REQUEST_URI pour gérer correctement les paramètres GET
$requestUri = $_SERVER['REQUEST_URI'] ?? '';

// Extraire la route et les paramètres
$parsedUrl = parse_url($requestUri);
$path = $parsedUrl['path'] ?? '';
$queryString = $parsedUrl['query'] ?? '';

// Parser les paramètres de la requête
parse_str($queryString, $_GET);

// Vérifier quel type de callback OAuth est demandé
$routeParam = $_GET['route'] ?? '';
$rawQuery = $_SERVER['QUERY_STRING'] ?? '';
$debug = (isset($_GET['debug']) || (($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?? 'false') === 'true'));

try {
    if (
        strpos($path, '/oauth/google/callback') !== false ||
        strpos($routeParam, '/oauth/google/callback') !== false ||
        strpos($requestUri, '/oauth/google/callback') !== false ||
        strpos($rawQuery, '/oauth/google/callback') !== false
    ) {
        $authController->googleCallback();
        exit;
    }
    
    if (
        strpos($path, '/oauth/apple/callback') !== false ||
        strpos($routeParam, '/oauth/apple/callback') !== false ||
        strpos($requestUri, '/oauth/apple/callback') !== false ||
        strpos($rawQuery, '/oauth/apple/callback') !== false
    ) {
        $authController->appleCallback();
        exit;
    }
    
    if (
        strpos($path, '/oauth/google') !== false ||
        strpos($routeParam, '/oauth/google') !== false ||
        strpos($requestUri, '/oauth/google') !== false ||
        strpos($rawQuery, '/oauth/google') !== false
    ) {
        $authController->googleRedirect();
        exit;
    }
    
    if (
        strpos($path, '/oauth/apple') !== false ||
        strpos($routeParam, '/oauth/apple') !== false ||
        strpos($requestUri, '/oauth/apple') !== false ||
        strpos($rawQuery, '/oauth/apple') !== false
    ) {
        $authController->appleRedirect();
        exit;
    }
    
    http_response_code(404);
    if ($debug) {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Debug OAuth</title>";
        echo "<style>body{font-family:system-ui,Segoe UI,Arial;padding:20px;background:#fafafa;color:#222}h1{margin:0 0 12px}code,pre{background:#fff;border:1px solid #eee;border-radius:6px;padding:10px}ul{list-style:disc;margin:8px 0 0 20px}</style>";
        echo "</head><body>";
        echo "<h1>404 Debug OAuth</h1>";
        echo "<p><strong>REQUEST_URI:</strong> <code>" . htmlspecialchars($requestUri) . "</code></p>";
        echo "<p><strong>Path:</strong> <code>" . htmlspecialchars($path) . "</code></p>";
        echo "<p><strong>Query String:</strong> <code>" . htmlspecialchars($queryString) . "</code></p>";
        echo "<p><strong>route param:</strong> <code>" . htmlspecialchars($routeParam) . "</code></p>";
        echo "<p><strong>APP_BASE:</strong> <code>" . htmlspecialchars($_ENV['APP_BASE'] ?? '') . "</code></p>";
        echo "<p><strong>GOOGLE_REDIRECT_URI:</strong> <code>" . htmlspecialchars($_ENV['GOOGLE_REDIRECT_URI'] ?? '') . "</code></p>";
        echo "<p><strong>APPLE_REDIRECT_URI:</strong> <code>" . htmlspecialchars($_ENV['APPLE_REDIRECT_URI'] ?? '') . "</code></p>";
        echo "<p>Ajoutez <code>?debug=1</code> à l'URL pour afficher cette page de diagnostic.</p>";
        echo "</body></html>";
    } else {
        echo "404 - Route OAuth non trouvée";
    }
} catch (\Throwable $e) {
    error_log('OAuth Handler Error: ' . $e->getMessage());
    http_response_code(500);
    if ($debug) {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Debug OAuth Error</title>";
        echo "<style>body{font-family:system-ui,Segoe UI,Arial;padding:20px;background:#fafafa;color:#222}h1{margin:0 0 12px}code,pre{background:#fff;border:1px solid #eee;border-radius:6px;padding:10px}</style>";
        echo "</head><body>";
        echo "<h1>Erreur serveur OAuth</h1>";
        echo "<p><strong>Message:</strong> <code>" . htmlspecialchars($e->getMessage()) . "</code></p>";
        echo "<p><strong>REQUEST_URI:</strong> <code>" . htmlspecialchars($requestUri) . "</code></p>";
        echo "<p><strong>Path:</strong> <code>" . htmlspecialchars($path) . "</code></p>";
        echo "<p><strong>route param:</strong> <code>" . htmlspecialchars($routeParam) . "</code></p>";
        echo "</body></html>";
    } else {
        echo "Erreur serveur OAuth";
    }
}
