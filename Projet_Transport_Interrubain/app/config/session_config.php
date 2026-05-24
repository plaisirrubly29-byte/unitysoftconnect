<?php
// Configuration de session sécurisée avec déconnexion automatique
// Ces paramètres doivent être définis avant que la session ne soit démarrée

// Include user status checker
require_once __DIR__ . '/../core/UserStatusChecker.php';

if (session_status() == PHP_SESSION_NONE) {
    // Définir les paramètres de session avant de démarrer la session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
    // Configuration pour déconnexion automatique lorsque le navigateur ferme
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_lifetime', 0); // Cookie expiré quand le navigateur ferme
    ini_set('session.gc_maxlifetime', 1440); // 24 minutes d'inactivité maximum
    
    session_start();
    
    // Marquer le moment de la dernière activité
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    }
    
    // Vérifier l'inactivité
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1440)) {
        // Session expirée par inactivité
        session_unset();
        session_destroy();
        session_start();
    }
    
    // Mettre à jour l'heure de la dernière activité
    $_SESSION['last_activity'] = time();
    
} elseif (session_status() == PHP_SESSION_ACTIVE) {
    // Si la session est déjà active, vérifier que les paramètres sont corrects
    if (ini_get('session.cookie_httponly') != 1) {
        ini_set('session.cookie_httponly', 1);
    }
    if (ini_get('session.use_strict_mode') != 1) {
        ini_set('session.use_strict_mode', 1);
    }
    if (ini_get('session.cookie_samesite') != 'Lax') {
        ini_set('session.cookie_samesite', 'Lax');
    }
    if (ini_get('session.cookie_lifetime') != 0) {
        ini_set('session.cookie_lifetime', 0);
    }
    
    // Vérifier l'inactivité pour les sessions actives
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1440)) {
        // Session expirée par inactivité
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['last_activity'] = time();
    } else {
        $_SESSION['last_activity'] = time();
    }
}
?>