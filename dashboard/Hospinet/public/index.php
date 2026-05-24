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
$router->get('/', 'App\\Controllers\\HomeController@index');

// Routes pour l'authentification
$router->get('/login', 'App\\Controllers\\AuthController@showLoginForm');
$router->post('/login', 'App\\Controllers\\AuthController@login');
$router->get('/logout', 'App\\Controllers\\AuthController@logout');
$router->get('/forgot-password', 'App\\Controllers\\AuthController@showForgotPasswordForm');
$router->post('/forgot-password', 'App\\Controllers\\AuthController@handleForgotPassword');
$router->get('/reset-password', 'App\\Controllers\\AuthController@showResetPasswordForm');
$router->post('/reset-password', 'App\\Controllers\\AuthController@showResetPasswordForm');
$router->get('/register', 'App\\Controllers\\AuthController@showRegisterForm');
$router->post('/register', 'App\\Controllers\\AuthController@register');
// Changement de mot de passe obligatoire (première connexion)
$router->get('/auth/change-first-password', 'App\\Controllers\\AuthController@showChangeFirstPasswordForm');
$router->post('/auth/change-first-password', 'App\\Controllers\\AuthController@changeFirstPassword');
// OAuth social signup
$router->get('/oauth/google', 'App\\Controllers\\AuthController@googleRedirect');
$router->get('/oauth/google/callback', 'App\\Controllers\\AuthController@googleCallback');
$router->get('/oauth/apple', 'App\\Controllers\\AuthController@appleRedirect');
$router->post('/oauth/apple/callback', 'App\\Controllers\\AuthController@appleCallback');

// Route pour le tableau de bord
$router->get('/dashboard', 'App\\Controllers\\DashboardController@index');
$router->get('/profile', 'App\\Controllers\\DashboardController@profile');
$router->get('/hospitals', 'App\\Controllers\\HospitalController@index');
$router->get('/hospitals/([0-9]+)', 'App\\Controllers\\HospitalController@show');
$router->get('/patient-records/([0-9]+)', 'App\\Controllers\\PatientController@patientRecords');
$router->get('/appointments/create', 'App\\Controllers\\ConsultationController@createAppointment');
$router->post('/appointments/store', 'App\\Controllers\\ConsultationController@storeAppointment');
$router->get('/medications/request', 'App\\Controllers\\PatientController@requestMedication');
$router->get('/follow-up', 'App\\Controllers\\PatientController@followUp');
$router->get('/my-records', 'App\\Controllers\\PatientController@showPatientRecords');
$router->get('/register-as-patient/([0-9]+)', 'App\\Controllers\\PatientController@registerAsPatient');
// API dashboard
$router->get('/dashboard/api/data', 'App\\Controllers\\DashboardController@apiData');

// Routes Personnel
$router->get('/personnel', 'App\\Controllers\\PersonnelController@index');
$router->get('/personnel/selection', 'App\\Controllers\\PersonnelController@selection');
$router->get('/personnel/create', 'App\\Controllers\\PersonnelController@create');
$router->post('/personnel', 'App\\Controllers\\PersonnelController@store');
$router->get('/personnel/([0-9]+)', 'App\\Controllers\\PersonnelController@show');
$router->get('/personnel/([0-9]+)/edit', 'App\\Controllers\\PersonnelController@edit');
$router->post('/personnel/([0-9]+)', 'App\\Controllers\\PersonnelController@update');
$router->post('/personnel/([0-9]+)/status', 'App\\Controllers\\PersonnelController@changeStatus');

// Routes Utilisateurs
// Interface de sélection administration
$router->get('/users/admin-selection', 'App\\Controllers\\UserController@adminSelection');
$router->get('/users/hospital-selection', 'App\\Controllers\\UserController@hospitalSelection');

// Gestion de l'administration
$router->get('/users/admin/central', 'App\\Controllers\\UserController@centralAdmin');
$router->get('/users/admin/hospital/([0-9]+)', 'App\\Controllers\\UserController@hospitalAdmin');

// Gestion des utilisateurs
$router->get('/users', 'App\\Controllers\\UserController@index');
$router->get('/users/([0-9]+)/create-login', 'App\\Controllers\\UserController@createLogin');
$router->post('/users/([0-9]+)/store-login', 'App\\Controllers\\UserController@storeLogin');
$router->get('/users/login/([0-9]+)/edit', 'App\\Controllers\\UserController@editLogin');
$router->post('/users/login/([0-9]+)/update', 'App\\Controllers\\UserController@updateLogin');
$router->get('/users/login/([0-9]+)/reset-password', 'App\\Controllers\\UserController@showResetPasswordForm');
$router->post('/users/login/([0-9]+)/reset-password', 'App\\Controllers\\UserController@resetPassword');
$router->get('/users/password-reset-success', 'App\\Controllers\\UserController@passwordResetSuccess');
$router->post('/users/login/([0-9]+)/delete', 'App\\Controllers\\UserController@destroyLogin');
$router->post('/users/login/([0-9]+)/status', 'App\\Controllers\\UserController@changeLoginStatus');
// Création d'un utilisateur (fiche de base)
$router->get('/users/create', 'App\\Controllers\\UserController@create');
$router->post('/users', 'App\\Controllers\\UserController@store');

// Gestion des comptes Médecin
$router->get('/logins/medecins', 'App\\Controllers\\UserController@medecinLogins');
$router->post('/users/login/([0-9]+)/audit', 'App\\Controllers\\UserController@auditLogin');

// Routes Établissements
$router->get('/etablissements', 'App\\Controllers\\EtablissementController@index');
$router->get('/etablissements/create', 'App\\Controllers\\EtablissementController@create');
$router->post('/etablissements', 'App\\Controllers\\EtablissementController@store');
$router->get('/etablissements/([0-9]+)', 'App\\Controllers\\EtablissementController@show');
$router->get('/etablissements/([0-9]+)/edit', 'App\\Controllers\\EtablissementController@edit');
$router->post('/etablissements/([0-9]+)/update', 'App\\Controllers\\EtablissementController@update');
$router->post('/etablissements/([0-9]+)/delete', 'App\\Controllers\\EtablissementController@destroy');
$router->post('/etablissements/([0-9]+)/status', 'App\\Controllers\\EtablissementController@changeStatus');
$router->get('/etablissements/api/communes/([0-9]+)', 'App\\Controllers\\EtablissementController@communes');

// Routes Structure Hospitalière
$router->get('/hopital/([0-9]+)/structure', 'App\\Controllers\\HopitalStructureController@showStructure');
$router->get('/hopital/([0-9]+)/batiments', 'App\\Controllers\\HopitalStructureController@showBatiments');
$router->get('/hopital/([0-9]+)/create-infrastructure', 'App\\Controllers\\BatimentController@create');
$router->post('/hopital/([0-9]+)/create-infrastructure', 'App\\Controllers\\BatimentController@store');
$router->get('/hopital/([0-9]+)/services-medicaux', 'App\\Controllers\\HopitalStructureController@showServicesMedicaux');
$router->get('/hopital/([0-9]+)/create-service-medical', 'App\\Controllers\\HopitalStructureController@createServiceMedical');
$router->post('/hopital/([0-9]+)/create-service-medical', 'App\\Controllers\\HopitalStructureController@storeServiceMedical');
$router->get('/hopital/([0-9]+)/personnel', 'App\\Controllers\\PersonnelController@index');
$router->get('/hopital/([0-9]+)/patients', 'App\\Controllers\\PatientController@index');
$router->get('/hopital/([0-9]+)/consultations', 'App\\Controllers\\ConsultationController@index');
$router->get('/hopital/([0-9]+)/create-personnel', 'App\\Controllers\\HopitalStructureController@createPersonnelHospitalier');
$router->post('/hopital/([0-9]+)/create-personnel', 'App\\Controllers\\HopitalStructureController@storePersonnelHospitalier');

// Routes générales pour les listes
$router->get('/services-medicaux', 'App\\Controllers\\HopitalStructureController@listAllServicesMedicaux');
$router->get('/batiments', 'App\\Controllers\\HopitalStructureController@listAllBatiments');

// Routes alternatives avec préfixe /etablissements (pour compatibilité)
$router->get('/etablissements/([0-9]+)/batiments', 'App\\Controllers\\HopitalStructureController@showBatiments');
$router->post('/etablissements/([0-9]+)/batiments', 'App\\Controllers\\BatimentController@store');
$router->get('/etablissements/([0-9]+)/batiments/create', 'App\\Controllers\\BatimentController@create');
$router->get('/etablissements/([0-9]+)/services-medicaux', 'App\\Controllers\\HopitalStructureController@showServicesMedicaux');
$router->post('/etablissements/([0-9]+)/services-medicaux', 'App\\Controllers\\HopitalStructureController@storeServiceMedical');

// API Routes
$router->get('/api/personnel/search', 'App\\Controllers\\PersonnelController@searchApi');
$router->get('/api/users/search', 'App\\Controllers\\UserController@searchApi');

// Routes Consultations
$router->get('/consultations', 'App\\Controllers\\ConsultationController@index');
$router->get('/consultations/create', 'App\\Controllers\\ConsultationController@create');
$router->post('/consultations', 'App\\Controllers\\ConsultationController@store');

// Routes Prescriptions
$router->get('/prescriptions', 'App\\Controllers\\PrescriptionController@index');

// Routes Patients
$router->get('/patients', 'App\\Controllers\\PatientController@index');
$router->get('/patients/create', 'App\\Controllers\\PatientController@create');
$router->post('/patients', 'App\\Controllers\\PatientController@store');
$router->get('/patients/([0-9]+)', 'App\\Controllers\\PatientController@show');
$router->get('/patients/([0-9]+)/edit', 'App\\Controllers\\PatientController@edit');
$router->post('/patients/([0-9]+)/update', 'App\\Controllers\\PatientController@update');
$router->post('/patients/([0-9]+)/delete', 'App\\Controllers\\PatientController@destroy');
$router->get('/patients/export', 'App\\Controllers\\PatientController@export');

// Le routeur traite la requête entrante et exécute l'action correspondante
$router->dispatch();
