<?php
/**
 * Session Timeout Helpers
 * Fonctions simples pour gérer l'expiration des sessions
 */

require_once __DIR__ . '/SessionTimeoutManager.php';

/**
 * Vérifie et applique le timeout de session
 * @param int $timeoutMinutes Durée du timeout en minutes (défaut: 30)
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @param string|null $redirectUrl URL de redirection (optionnel)
 * @return bool True si la session est valide, exit() si expirée
 */
function enforceSessionTimeout($timeoutMinutes = 30, $pdo = null, $redirectUrl = null) {
    return SessionTimeoutManager::checkTimeout($timeoutMinutes, $pdo, $redirectUrl);
}

/**
 * Met à jour le timestamp de dernière activité
 * @param int $timeoutMinutes Durée du timeout en minutes (défaut: 30)
 * @param PDO|null $pdo Connexion PDO optionnelle
 */
function updateSessionActivity($timeoutMinutes = 30, $pdo = null) {
    SessionTimeoutManager::touchSession($timeoutMinutes, $pdo);
}

/**
 * Vérifie si la session est expirée
 * @param int $timeoutMinutes Durée du timeout en minutes (défaut: 30)
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @return bool True si expirée, False sinon
 */
function isSessionTimedOut($timeoutMinutes = 30, $pdo = null) {
    $manager = new SessionTimeoutManager($timeoutMinutes, $pdo);
    return $manager->isSessionExpired();
}

/**
 * Obtient le temps restant avant expiration
 * @param int $timeoutMinutes Durée du timeout en minutes (défaut: 30)
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @return int Secondes restantes
 */
function getSessionTimeRemaining($timeoutMinutes = 30, $pdo = null) {
    $manager = new SessionTimeoutManager($timeoutMinutes, $pdo);
    return $manager->getTimeRemaining();
}

/**
 * Force l'expiration de la session
 * @param PDO|null $pdo Connexion PDO optionnelle
 */
function forceSessionExpiration($pdo = null) {
    $manager = new SessionTimeoutManager(30, $pdo);
    $manager->expireSession();
}

/**
 * Génère un message d'avertissement de timeout
 * @param int $seconds Secondes restantes
 * @return string Message formaté
 */
function getSessionTimeoutWarning($seconds) {
    if ($seconds <= 0) {
        return "Votre session a expiré.";
    }
    
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;
    
    if ($minutes > 0) {
        return "Session expire dans {$minutes} minute" . ($minutes > 1 ? 's' : '') . 
               ($remainingSeconds > 0 ? " et {$remainingSeconds} seconde" . ($remainingSeconds > 1 ? 's' : '') : '');
    } else {
        return "Session expire dans {$seconds} seconde" . ($seconds > 1 ? 's' : '');
    }
}

/**
 * Middleware pour les pages nécessitant une session active
 * Utilisation: appeler cette fonction au début de chaque page protégée
 */
function requireActiveSession($timeoutMinutes = 30, $pdo = null) {
    // Vérifier que l'utilisateur est connecté
    if (!isset($_SESSION['user_id'])) {
        header('Location: /Projet_Transport_Interrubain/?error=not_logged_in');
        exit();
    }
    
    // Appliquer le timeout
    enforceSessionTimeout($timeoutMinutes, $pdo);
    
    // Mettre à jour l'activité
    updateSessionActivity($timeoutMinutes, $pdo);
    
    return true;
}
?>