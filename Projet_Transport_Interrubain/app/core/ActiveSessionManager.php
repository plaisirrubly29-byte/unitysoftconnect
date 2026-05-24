<?php
/**
 * Active Session Manager
 * Gère une seule session active par utilisateur
 * Invalidation automatique des anciennes sessions
 */

class ActiveSessionManager {
    private $pdo;
    
    public function __construct($pdo = null) {
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
    }
    
    /**
     * Enregistre une nouvelle session active
     * Invalide les sessions précédentes de cet utilisateur
     */
    public function registerSession($userId, $sessionId = null) {
        if ($sessionId === null) {
            $sessionId = session_id();
        }
        
        try {
            // Invalider les sessions précédentes de cet utilisateur
            $this->invalidateUserSessions($userId);
            
            // Enregistrer la nouvelle session active
            $stmt = $this->pdo->prepare("
                INSERT INTO active_sessions 
                (user_id, session_id, ip_address, user_agent, login_time, last_activity, is_active)
                VALUES (?, ?, ?, ?, NOW(), NOW(), TRUE)
            ");
            
            $stmt->execute([
                $userId,
                $sessionId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error registering active session: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Invalide toutes les sessions d'un utilisateur
     */
    public function invalidateUserSessions($userId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE active_sessions 
                SET is_active = FALSE, last_activity = NOW()
                WHERE user_id = ? AND is_active = TRUE
            ");
            $stmt->execute([$userId]);
            
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Error invalidating user sessions: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Vérifie si une session est active et valide
     */
    public function isValidSession($userId, $sessionId = null) {
        if ($sessionId === null) {
            $sessionId = session_id();
        }
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, is_active, last_activity 
                FROM active_sessions 
                WHERE user_id = ? AND session_id = ? AND is_active = TRUE
            ");
            $stmt->execute([$userId, $sessionId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $session && $session['is_active'] == 1;
        } catch (Exception $e) {
            error_log("Error checking session validity: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour l'activité de la session courante
     */
    public function updateSessionActivity($userId, $sessionId = null) {
        if ($sessionId === null) {
            $sessionId = session_id();
        }
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE active_sessions 
                SET last_activity = NOW()
                WHERE user_id = ? AND session_id = ? AND is_active = TRUE
            ");
            $stmt->execute([$userId, $sessionId]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error updating session activity: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Invalide une session spécifique
     */
    public function invalidateSession($userId, $sessionId = null) {
        if ($sessionId === null) {
            $sessionId = session_id();
        }
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE active_sessions 
                SET is_active = FALSE, last_activity = NOW()
                WHERE user_id = ? AND session_id = ?
            ");
            $stmt->execute([$userId, $sessionId]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error invalidating session: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Middleware de protection - vérifie et gère les sessions concurrentes
     */
    public function enforceSingleSession($userId, $sessionId = null) {
        if ($sessionId === null) {
            $sessionId = session_id();
        }
        
        // Vérifier si la session courante est valide
        if (!$this->isValidSession($userId, $sessionId)) {
            // Session invalide - détruire la session locale
            $this->destroyLocalSession();
            
            // Rediriger vers la page de login
            $errorMessage = urlencode('Votre compte est connecté depuis un autre appareil. Cette session a été déconnectée.');
            header("Location: /Projet_Transport_Interrubain/?error=concurrent_login&message={$errorMessage}");
            exit();
        }
        
        // Mettre à jour l'activité
        $this->updateSessionActivity($userId, $sessionId);
        return true;
    }
    
    /**
     * Détruit la session locale proprement
     */
    private function destroyLocalSession() {
        // Supprimer toutes les variables de session
        $_SESSION = array();
        
        // Supprimer le cookie de session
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
     * Obtient les statistiques des sessions actives
     */
    public function getActiveSessionsStats($userId = null) {
        try {
            if ($userId) {
                $stmt = $this->pdo->prepare("
                    SELECT COUNT(*) as active_count, MAX(last_activity) as last_seen
                    FROM active_sessions 
                    WHERE user_id = ? AND is_active = TRUE
                ");
                $stmt->execute([$userId]);
            } else {
                $stmt = $this->pdo->prepare("
                    SELECT COUNT(*) as total_active, 
                           COUNT(DISTINCT user_id) as unique_users
                    FROM active_sessions 
                    WHERE is_active = TRUE
                ");
                $stmt->execute();
            }
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Nettoie les sessions expirées (plus de 24h d'inactivité)
     */
    public function cleanupExpiredSessions() {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE active_sessions 
                SET is_active = FALSE
                WHERE is_active = TRUE 
                AND last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute();
            
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Error cleaning expired sessions: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function checkConcurrentLogin($userId, $pdo = null, $sessionId = null) {
        $manager = new self($pdo);
        return $manager->enforceSingleSession($userId, $sessionId);
    }
    
    /**
     * Enregistre une nouvelle session (à appeler après login réussi)
     */
    public static function registerNewSession($userId, $pdo = null, $sessionId = null) {
        $manager = new self($pdo);
        return $manager->registerSession($userId, $sessionId);
    }
}
?>