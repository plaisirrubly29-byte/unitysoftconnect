<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Stocker l'URL demandée pour redirection après connexion
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: /UnistySc_Website/auth/login.php');
    exit();
}

// Vérifier si l'utilisateur est un administrateur
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Enregistrer l'erreur dans les logs
    error_log("Accès refusé à l'admin panel pour l'utilisateur ID: " . ($_SESSION['user_id'] ?? 'inconnu'));
    header('Location: /UnistySc_Website/dashboard.php');
    exit();
}

// Fonction pour vérifier si l'utilisateur est admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

// Fonction pour obtenir le nom de l'administrateur
function getAdminName() {
    return $_SESSION['first_name'] ?? 'Administrateur';
}

// Fonction pour vérifier les permissions spécifiques
function hasPermission($permission) {
    // Pour l'instant, tous les admins ont tous les droits
    // Cette fonction peut être étendue pour un système de permissions plus granulaire
    return isAdmin();
}

// Enregistrer l'activité de l'administrateur
function logAdminActivity($action) {
    // Cette fonction peut être étendue pour enregistrer les activités dans une base de données
    error_log("Admin Activity: " . $action . " by " . getAdminName() . " (ID: " . $_SESSION['user_id'] . ")");
}
?>