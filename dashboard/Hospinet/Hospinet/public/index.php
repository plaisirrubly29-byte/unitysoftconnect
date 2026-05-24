<?php
// public/index.php - Contrôleur Frontal

declare(strict_types=1);

// DEBUGGING: Activer l'affichage des erreurs immédiatement
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer-when-downgrade");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header("Content-Security-Policy: default-src 'self' https: data:; img-src 'self' https: data:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:; font-src 'self' https: data:");

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Autoloader simple pour charger les classes de l'application
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../app/';
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Inclusion des fichiers de configuration et des dépendances
require_once __DIR__ . '/../config/database.php';

// Chargement de variables d'environnement depuis un fichier .env (si présent)
$envFile = __DIR__ . '/../.env';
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

use App\Core\Request;
use App\Core\Router;

// Initialisation de la requête et du routeur
$request = new Request($_SERVER, $_GET, $_POST, $_COOKIE, $_FILES);
$router = new Router($request);

/*
 * Définition des routes de l'application.
 * Le routeur associe une URL et une méthode HTTP (GET, POST) à une action de contrôleur.
 */
$router->get('/dashboard/Hospinet', 'App\\Controllers\\HomeController@index');

// Routes pour l'authentification
$router->get('/dashboard/Hospinet/login', 'App\\Controllers\\AuthController@showLoginForm');
$router->post('/dashboard/Hospinet/login', 'App\\Controllers\\AuthController@login');
$router->get('/dashboard/Hospinet/logout', 'App\\Controllers\\AuthController@logout');
$router->get('/dashboard/Hospinet/forgot-password', 'App\\Controllers\\AuthController@showForgotPasswordForm');
$router->post('/dashboard/Hospinet/forgot-password', 'App\\Controllers\\AuthController@handleForgotPassword');
$router->get('/dashboard/Hospinet/reset-password', 'App\\Controllers\\AuthController@showResetPasswordForm');
$router->post('/dashboard/Hospinet/reset-password', 'App\\Controllers\\AuthController@showResetPasswordForm');
$router->get('/dashboard/Hospinet/register', 'App\\Controllers\\AuthController@showRegisterForm');
$router->post('/dashboard/Hospinet/register', 'App\\Controllers\\AuthController@register');
// OAuth social signup
$router->get('/oauth/google', 'App\\Controllers\\AuthController@googleRedirect');
$router->get('/oauth/google/callback', 'App\\Controllers\\AuthController@googleCallback');
$router->get('/oauth/apple', 'App\\Controllers\\AuthController@appleRedirect');
$router->post('/oauth/apple/callback', 'App\\Controllers\\AuthController@appleCallback');

// Route pour le tableau de bord
$router->get('/dashboard/Hospinet/dashboard', 'App\\Controllers\\DashboardController@index');
$router->get('/dashboard/Hospinet/profile', 'App\\Controllers\\DashboardController@profile');
$router->get('/dashboard/Hospinet/hospitals', 'App\\Controllers\\HospitalController@index');
$router->get('/dashboard/Hospinet/hospitals/([0-9]+)', 'App\\Controllers\\HospitalController@show');
$router->get('/dashboard/Hospinet/patient-records/([0-9]+)', 'App\\Controllers\\PatientController@patientRecords');
$router->get('/dashboard/Hospinet/appointments/create', 'App\\Controllers\\ConsultationController@createAppointment');
$router->post('/dashboard/Hospinet/appointments/store', 'App\\Controllers\\ConsultationController@storeAppointment');
$router->get('/dashboard/Hospinet/medications/request', 'App\\Controllers\\PatientController@requestMedication');
$router->get('/dashboard/Hospinet/follow-up', 'App\\Controllers\\PatientController@followUp');
$router->get('/dashboard/Hospinet/my-records', 'App\\Controllers\\PatientController@showPatientRecords');
$router->get('/dashboard/Hospinet/register-as-patient/([0-9]+)', 'App\\Controllers\\PatientController@registerAsPatient');
// API dashboard
$router->get('/dashboard/Hospinet/dashboard/api/data', 'App\\Controllers\\DashboardController@apiData');

// Routes Personnel
$router->get('/dashboard/Hospinet/personnel', 'App\\Controllers\\PersonnelController@index');
$router->get('/dashboard/Hospinet/personnel/create', 'App\\Controllers\\PersonnelController@create');
$router->post('/dashboard/Hospinet/personnel', 'App\\Controllers\\PersonnelController@store');
$router->get('/dashboard/Hospinet/personnel/([0-9]+)', 'App\\Controllers\\PersonnelController@show');
$router->get('/dashboard/Hospinet/personnel/([0-9]+)/edit', 'App\\Controllers\\PersonnelController@edit');
$router->post('/dashboard/Hospinet/personnel/([0-9]+)', 'App\\Controllers\\PersonnelController@update');
$router->post('/dashboard/Hospinet/personnel/([0-9]+)/status', 'App\\Controllers\\PersonnelController@changeStatus');

// Routes Utilisateurs
$router->get('/dashboard/Hospinet/users', 'App\\Controllers\\UserController@index');
$router->get('/dashboard/Hospinet/users/([0-9]+)/create-login', 'App\\Controllers\\UserController@createLogin');
$router->post('/dashboard/Hospinet/users/([0-9]+)/store-login', 'App\\Controllers\\UserController@storeLogin');
$router->get('/dashboard/Hospinet/users/login/([0-9]+)/edit', 'App\\Controllers\\UserController@editLogin');
$router->post('/dashboard/Hospinet/users/login/([0-9]+)/update', 'App\\Controllers\\UserController@updateLogin');
$router->post('/dashboard/Hospinet/users/login/([0-9]+)/reset-password', 'App\\Controllers\\UserController@resetPassword');
$router->get('/dashboard/Hospinet/users/password-reset-success', 'App\\Controllers\\UserController@passwordResetSuccess');
$router->post('/dashboard/Hospinet/users/login/([0-9]+)/delete', 'App\\Controllers\\UserController@destroyLogin');
$router->post('/dashboard/Hospinet/users/login/([0-9]+)/status', 'App\\Controllers\\UserController@changeLoginStatus');
// Création d'un utilisateur (fiche de base)
$router->get('/dashboard/Hospinet/users/create', 'App\\Controllers\\UserController@create');
$router->post('/dashboard/Hospinet/users', 'App\\Controllers\\UserController@store');

// Gestion des comptes Médecin
$router->get('/dashboard/Hospinet/logins/medecins', 'App\\Controllers\\UserController@medecinLogins');
$router->post('/dashboard/Hospinet/users/login/([0-9]+)/audit', 'App\\Controllers\\UserController@auditLogin');

// Routes Établissements
$router->get('/dashboard/Hospinet/etablissements', 'App\\Controllers\\EtablissementController@index');
$router->get('/dashboard/Hospinet/etablissements/create', 'App\\Controllers\\EtablissementController@create');
$router->post('/dashboard/Hospinet/etablissements', 'App\\Controllers\\EtablissementController@store');
$router->get('/dashboard/Hospinet/etablissements/([0-9]+)/edit', 'App\\Controllers\\EtablissementController@edit');
$router->post('/dashboard/Hospinet/etablissements/([0-9]+)/update', 'App\\Controllers\\EtablissementController@update');
$router->post('/dashboard/Hospinet/etablissements/([0-9]+)/delete', 'App\\Controllers\\EtablissementController@destroy');
$router->post('/dashboard/Hospinet/etablissements/([0-9]+)/status', 'App\\Controllers\\EtablissementController@changeStatus');
$router->get('/dashboard/Hospinet/etablissements/api/communes/([0-9]+)', 'App\\Controllers\\EtablissementController@communes');

// Routes Consultations
$router->get('/dashboard/Hospinet/consultations', 'App\\Controllers\\ConsultationController@index');
$router->get('/dashboard/Hospinet/consultations/create', 'App\\Controllers\\ConsultationController@create');
$router->post('/dashboard/Hospinet/consultations', 'App\\Controllers\\ConsultationController@store');

// Routes Prescriptions
$router->get('/dashboard/Hospinet/prescriptions', 'App\\Controllers\\PrescriptionController@index');

// Routes Patients
$router->get('/dashboard/Hospinet/patients', 'App\\Controllers\\PatientController@index');
$router->get('/dashboard/Hospinet/patients/create', 'App\\Controllers\\PatientController@create');
$router->post('/dashboard/Hospinet/patients', 'App\\Controllers\\PatientController@store');
$router->get('/dashboard/Hospinet/patients/([0-9]+)', 'App\\Controllers\\PatientController@show');
$router->get('/dashboard/Hospinet/patients/([0-9]+)/edit', 'App\\Controllers\\PatientController@edit');
$router->post('/dashboard/Hospinet/patients/([0-9]+)/update', 'App\\Controllers\\PatientController@update');
$router->post('/dashboard/Hospinet/patients/([0-9]+)/delete', 'App\\Controllers\\PatientController@destroy');
$router->get('/dashboard/Hospinet/patients/export', 'App\\Controllers\\PatientController@export');

// Le routeur traite la requête entrante et exécute l'action correspondante
$router->dispatch();
