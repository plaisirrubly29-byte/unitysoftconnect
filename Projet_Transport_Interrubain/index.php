<?php
// MODE DEBUG TEMPORAIRE - AFFICHAGE DES ERREURS DÉTAILLÉES
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Démarrer le buffering de sortie pour pouvoir nettoyer avant les réponses JSON
ob_start();

require_once 'app/config/config.php';

/* =====================
   ERROR HANDLING SETUP
===================== */
// Set custom error handler
set_error_handler(function($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        // En mode debug, afficher l'erreur directement
        echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 2px solid #f5c6cb; border-radius: 5px;'>";
        echo "<h2>❌ ERREUR DÉTECTÉE</h2>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($message) . "</p>";
        echo "<p><strong>Fichier:</strong> " . htmlspecialchars($file) . "</p>";
        echo "<p><strong>Ligne:</strong> " . $line . "</p>";
        echo "<p><strong>Sévérité:</strong> " . $severity . "</p>";
        echo "</div>";
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
});

// Set custom exception handler
set_exception_handler(function($exception) {
    error_log("Uncaught exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
    
    // Afficher l'erreur détaillée en mode debug
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 2px solid #f5c6cb; border-radius: 5px; font-family: monospace;'>";
    echo "<h2>❌ EXCEPTION NON GÉRÉE</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($exception->getMessage()) . "</p>";
    echo "<p><strong>Fichier:</strong> " . htmlspecialchars($exception->getFile()) . "</p>";
    echo "<p><strong>Ligne:</strong> " . $exception->getLine() . "</p>";
    echo "<p><strong>Code:</strong> " . $exception->getCode() . "</p>";
    echo "<h3>📍 Stack Trace:</h3>";
    echo "<pre style='background: #fff; padding: 10px; border-radius: 3px; overflow-x: auto;'>" . htmlspecialchars($exception->getTraceAsString()) . "</pre>";
    echo "</div>";
    
    // For AJAX requests, return JSON error
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $exception->getMessage(), 'file' => $exception->getFile(), 'line' => $exception->getLine()]);
        exit;
    }
    
    exit();
});

/* =====================
   SESSION SÉCURISÉE
===================== */
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // true si HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =====================
   HEADERS DE SÉCURITÉ
===================== */
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer-when-downgrade");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header("Content-Security-Policy: default-src 'self' https: data:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:; font-src 'self' https: data:; img-src 'self' https: data:");

/* =====================
   LOGIN AJAX
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    try {
        // Pas de commentaires HTML pour les requêtes AJAX
        require_once 'controler/HomeController.php';
        $controller = new HomeController();
        $response = $controller->handleLogin();
        
        // S'assurer qu'il n'y a pas de sortie avant
        ob_clean();
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        
        // S'assurer qu'il n'y a pas de sortie avant
        ob_clean();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'error' => 'Erreur de connexion: ' . $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
        exit;
    }
}

/* =====================
   ROUTAGE SIMPLE
===================== */
$request_uri = strtok($_SERVER['REQUEST_URI'], '?');

// Handle error pages
if (strpos($request_uri, '/error') !== false || (isset($_GET['code']) && $_GET['code'] == 500)) {
    $errorCode = $_GET['code'] ?? 500;
    include 'app/views/errors/error.php';
    exit();
}

// Routing avec gestion d'erreurs
try {
    echo "<!-- DEBUG: REQUEST_URI = " . htmlspecialchars($_SERVER['REQUEST_URI']) . " -->\n";
    echo "<!-- DEBUG: request_uri = " . htmlspecialchars($request_uri) . " -->\n";
    
    switch ($request_uri) {
        case '/':
        case '/home':
            echo "<!-- DEBUG: Chargement de HomeController -->\n";
            require_once 'controler/HomeController.php';
            echo "<!-- DEBUG: HomeController chargé, instanciation... -->\n";
            $controller = new HomeController();
            echo "<!-- DEBUG: HomeController instancié, appel de index()... -->\n";
            $controller->index();
            echo "<!-- DEBUG: index() exécuté avec succès -->\n";
            break;
            
        default:
            echo "<!-- DEBUG: Route par défaut, chargement de HomeController -->\n";
            require_once 'controler/HomeController.php';
            $controller = new HomeController();
            $controller->index();
            break;
    }
} catch (Exception $e) {
    error_log("Routing error: " . $e->getMessage());
    
    // Afficher l'erreur détaillée
    echo "<div style='background: #fff3cd; color: #856404; padding: 20px; margin: 20px; border: 2px solid #ffeeba; border-radius: 5px; font-family: monospace;'>";
    echo "<h2>⚠️ ERREUR DE ROUTAGE</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Fichier:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Ligne:</strong> " . $e->getLine() . "</p>";
    echo "<h3>📍 Stack Trace:</h3>";
    echo "<pre style='background: #fff; padding: 10px; border-radius: 3px; overflow-x: auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
    exit();
}