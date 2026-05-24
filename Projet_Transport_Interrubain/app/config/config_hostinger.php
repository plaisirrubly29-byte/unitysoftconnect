<?php
// Configuration file for TransInter Platform - Hostinger Environment

// Database configuration for Hostinger - CORRIGÉ
// Identifiants Hostinger actifs
define('DB_HOST', '127.0.0.1');  // Hostinger utilise 127.0.0.1
define('DB_NAME', 'u169849183_transinter');
define('DB_USER', 'u169849183_u169849183_roo');  // Nom d'utilisateur corrigé
define('DB_PASS', 'Rupla@2001');  // Mot de passe actif

// Site configuration for Hostinger
define('SITE_URL', 'https://unitysoftconnect.com/Projet_Transport_Interrubain');
define('SITE_NAME', 'TransInter');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Error reporting for production
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', 0);  // 0 pour production
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set('UTC');  // Fuseau standard pour production

// Security settings
define('PASSWORD_HASH_COST', 12);

// Instructions pour Hostinger :
// 1. Base de données MySQL créée dans le panneau Hostinger
// 2. Utilisateur MySQL avec privilèges configurés
// 3. Constantes DB_* mises à jour avec identifiants réels
// 4. Structure de base de données importée depuis database/structure.sql
?>