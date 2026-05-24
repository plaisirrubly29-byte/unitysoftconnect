<?php
/**
 * Email Change Session Manager
 * Gère l'invalidation de session lors du changement d'email
 * Reconnexion obligatoire après modification
 */

class EmailChangeSessionManager {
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
     * Vérifie si l'email a changé et invalide la session si nécessaire
     */
    public function handleEmailChange($userId, $newEmail, $oldEmail = null) {
        // Si l'ancien email n'est pas fourni, le récupérer depuis la base
        if ($oldEmail === null) {
            $oldEmail = $this->getCurrentUserEmail($userId);
        }
        
        // Vérifier si l'email a vraiment changé
        if ($oldEmail !== null && strtolower(trim($oldEmail)) !== strtolower(trim($newEmail))) {
            // L'email a changé - invalider la session
            $this->invalidateUserSessions($userId);
            $this->logEmailChange($userId, $oldEmail, $newEmail);
            return true;
        }
        
        return false; // Pas de changement d'email
    }
    
    /**
     * Invalide toutes les sessions actives d'un utilisateur
     */
    public function invalidateUserSessions($userId) {
        try {
            // Mettre à jour la table active_sessions
            $stmt = $this->pdo->prepare("
                UPDATE active_sessions 
                SET is_active = FALSE, last_activity = NOW()
                WHERE user_id = ? AND is_active = TRUE
            ");
            $stmt->execute([$userId]);
            
            // Supprimer également de la table de suivi si elle existe
            $this->clearSessionTracking($userId);
            
            return true;
        } catch (Exception $e) {
            error_log("Error invalidating user sessions: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Nettoie le suivi de session pour un utilisateur
     */
    private function clearSessionTracking($userId) {
        try {
            // Si vous avez d'autres tables de suivi de session, les nettoyer ici
            // Par exemple, une table personnalisée pour les sessions
        } catch (Exception $e) {
            // Ne pas bloquer le processus principal pour les erreurs de nettoyage
            error_log("Error clearing session tracking: " . $e->getMessage());
        }
    }
    
    /**
     * Obtient l'email actuel d'un utilisateur
     */
    public function getCurrentUserEmail($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT email FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ? $user['email'] : null;
        } catch (Exception $e) {
            error_log("Error getting current user email: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Enregistre le changement d'email dans les logs
     */
    private function logEmailChange($userId, $oldEmail, $newEmail) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_change_logs (user_id, old_email, new_email, change_date, ip_address) 
                VALUES (?, ?, ?, NOW(), ?)
            ");
            $stmt->execute([
                $userId,
                $oldEmail,
                $newEmail,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("Error logging email change: " . $e->getMessage());
        }
    }
    
    /**
     * Middleware de protection - vérifie et gère le changement d'email
     */
    public function enforceEmailChangeProtection($userId, $newEmailData) {
        // Extraire l'email actuel et le nouvel email
        $currentEmail = $this->getCurrentUserEmail($userId);
        $newEmail = $newEmailData['email'] ?? $newEmailData;
        
        // Gérer le changement d'email
        $emailChanged = $this->handleEmailChange($userId, $newEmail, $currentEmail);
        
        if ($emailChanged) {
            // Détruire la session locale
            $this->destroyLocalSession();
            
            // Rediriger vers la page de login avec message
            $errorMessage = urlencode('Votre email a été modifié. Veuillez vous reconnecter avec votre nouvelle adresse email.');
            header("Location: /Projet_Transport_Interrubain/?error=email_changed&message={$errorMessage}");
            exit();
        }
        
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
     * Vérifie si un email est déjà utilisé par un autre utilisateur
     */
    public function isEmailAlreadyUsed($email, $excludeUserId = null) {
        try {
            $query = "SELECT id_utilisateur FROM utilisateur WHERE email = ?";
            $params = [$email];
            
            if ($excludeUserId !== null) {
                $query .= " AND id_utilisateur != ?";
                $params[] = $excludeUserId;
            }
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error checking email uniqueness: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function processEmailUpdate($userId, $newEmailData, $pdo = null) {
        $manager = new self($pdo);
        return $manager->enforceEmailChangeProtection($userId, $newEmailData);
    }
    
    /**
     * Vérifie l'unicité de l'email avant mise à jour
     */
    public static function validateEmailUniqueness($email, $userId = null, $pdo = null) {
        $manager = new self($pdo);
        return !$manager->isEmailAlreadyUsed($email, $userId);
    }
}
?>