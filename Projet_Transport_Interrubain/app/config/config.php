<?php
// Database configuration

// Configuration pour environnement en ligne (Hostinger) - ACTIVE
// Cette configuration est utilisée pour l'hébergement
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'u169849183_transinter');
define('DB_USER', 'u169849183_u169849183_roo');
define('DB_PASS', 'Rupla@2001');

// Configuration pour environnement local (XAMPP) - COMMENTEE
// Décommentez ces lignes et commentez la configuration en ligne quand vous travaillez en local
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'u169849183_transinter');
// define('DB_USER', 'root');
// define('DB_PASS', '');

// Site configuration
// Use dynamic URL detection for better deployment flexibility
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('SITE_URL', $protocol . '://' . $host . '/Projet_Transport_Interrubain');
define('SITE_NAME', 'TransInter');

// Session defaults are now handled in session_config.php

// Error reporting (PRODUCTION)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', 0); // Mettre à 0 en production

// Timezone - Utiliser le fuseau horaire du serveur pour la production
date_default_timezone_set('UTC'); // ou le fuseau horaire local du serveur

// Security
define('PASSWORD_HASH_COST', 12);