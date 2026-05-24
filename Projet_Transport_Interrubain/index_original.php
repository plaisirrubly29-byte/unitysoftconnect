<?php
require_once 'app/config/config.php';

/* =====================
   ERROR HANDLING SETUP
===================== */
// Set custom error handler
set_error_handler(function($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
});

// Set custom exception handler
set_exception_handler(function($exception) {
    error_log("Uncaught exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
    
    // For AJAX requests, return JSON error
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Une erreur est survenue. Veuillez réessayer plus tard.']);
        exit;
    }
    
    // For regular requests, show error page
    $errorCode = 500;
    include 'app/views/errors/error.php';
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
    require_once 'controler/HomeController.php';

    $controller = new HomeController();
    $response = $controller->handleLogin();

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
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

switch ($request_uri) {
    case '/':
    case '/home':
        require_once 'controler/HomeController.php';
        (new HomeController())->index();
        break;

    default:
        require_once 'controler/HomeController.php';
        (new HomeController())->index();
        break;
}