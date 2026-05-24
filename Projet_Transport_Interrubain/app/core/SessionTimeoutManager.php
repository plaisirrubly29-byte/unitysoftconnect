<?php
/**
 * Session Timeout Manager
 * Gère l'expiration automatique des sessions après inactivité
 * Configuration: 30 minutes par défaut
 */

class SessionTimeoutManager {
    private $timeoutDuration; // Durée en secondes
    private $pdo;
    
    public function __construct($timeoutMinutes = 30, $pdo = null) {
        $this->timeoutDuration = $timeoutMinutes * 60; // Convertir en secondes
        
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
        
        // Démarrer la session si elle n'est pas déjà démarrée
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
    
    /**
     * Initialise ou met à jour le timestamp de la dernière activité
     */
    public function updateLastActivity() {
        $_SESSION['last_activity'] = time();
        $_SESSION['session_timeout'] = $this->timeoutDuration;
    }
    
    /**
     * Vérifie si la session est expirée
     */
    public function isSessionExpired() {
        // Si aucune activité n'a été enregistrée, considérer comme active
        if (!isset($_SESSION['last_activity'])) {
            $this->updateLastActivity();
            return false;
        }
        
        $elapsedTime = time() - $_SESSION['last_activity'];
        return $elapsedTime > $this->timeoutDuration;
    }
    
    /**
     * Obtient le temps restant avant expiration
     */
    public function getTimeRemaining() {
        if (!isset($_SESSION['last_activity'])) {
            return $this->timeoutDuration;
        }
        
        $elapsedTime = time() - $_SESSION['last_activity'];
        $remainingTime = $this->timeoutDuration - $elapsedTime;
        
        return max(0, $remainingTime);
    }
    
    /**
     * Force l'expiration de la session
     */
    public function expireSession() {
        // Enregistrer l'activité de déconnexion pour les logs
        $this->logSessionActivity('expired');
        
        // Détruire la session proprement
        $this->destroySession();
        
        return true;
    }
    
    /**
     * Détruit la session de manière sécurisée
     */
    public function destroySession() {
        // Supprimer toutes les variables de session
        $_SESSION = array();
        
        // Supprimer le cookie de session si il existe
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Détruire la session
        session_destroy();
    }
    
    /**
     * Middleware de protection - vérifie et gère l'expiration
     */
    public function enforceTimeout($redirectUrl = null) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return true; // Pas de session = pas de timeout
        }
        
        // Si l'utilisateur n'est pas connecté, pas de vérification nécessaire
        if (!isset($_SESSION['user_id'])) {
            return true;
        }
        
        if ($this->isSessionExpired()) {
            // Enregistrer l'expiration
            $this->expireSession();
            
            // Redirection vers la page de login avec message
            $redirectDestination = $redirectUrl ?? '/Projet_Transport_Interrubain/';
            $errorMessage = urlencode('Votre session a expiré en raison d\'inactivité. Veuillez vous reconnecter.');
            
            header("Location: {$redirectDestination}?error=session_expired&message={$errorMessage}");
            exit();
        }
        
        // Mettre à jour l'activité
        $this->updateLastActivity();
        return true;
    }
    
    /**
     * Enregistre l'activité de session dans les logs
     */
    private function logSessionActivity($activityType) {
        try {
            if (isset($_SESSION['user_id'])) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO session_logs (user_id, activity_type, ip_address, user_agent, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $activityType,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                ]);
            }
        } catch (Exception $e) {
            // Ne pas bloquer l'application pour les erreurs de log
            error_log("Session log error: " . $e->getMessage());
        }
    }
    
    /**
     * Obtient les statistiques de session pour un utilisateur
     */
    public function getSessionStats($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_sessions,
                    MAX(created_at) as last_login,
                    MIN(created_at) as first_login
                FROM session_logs 
                WHERE user_id = ? AND activity_type = 'login'
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function checkTimeout($timeoutMinutes = 30, $pdo = null, $redirectUrl = null) {
        $manager = new self($timeoutMinutes, $pdo);
        return $manager->enforceTimeout($redirectUrl);
    }
    
    /**
     * Helper pour mettre à jour l'activité
     */
    public static function touchSession($timeoutMinutes = 30, $pdo = null) {
        $manager = new self($timeoutMinutes, $pdo);
        $manager->updateLastActivity();
    }
}
?>