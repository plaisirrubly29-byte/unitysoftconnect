<?php
// Load configuration
require_once 'app/config/config.php';

// Start session with secure settings
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security headers
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer-when-downgrade");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header("Content-Security-Policy: default-src 'self' https: data:; img-src 'self' https: data:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:; font-src 'self' https: data:");

// Handle login POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    require_once 'controler/HomeController.php';
    $controller = new HomeController();
    $result = $controller->handleLogin();
    if ($result) {
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

// Simple routing for the application
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];
$base_path = dirname($script_name);

// Remove base path and query string from request URI
$path = str_replace($base_path, '', $request_uri);
$path = strtok($path, '?');

// Handle routing
switch ($path) {
    case '/':
    case '':
        // Load home page
        require_once 'controler/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
        
    case '/home':
        // Load home page
        require_once 'controler/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
        
    default:
        // For any other path, show the home page
        require_once 'controler/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
}
?>