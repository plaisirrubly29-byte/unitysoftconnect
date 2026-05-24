<?php
/**
 * Automatic Session Management Handler
 * Gère la déconnexion automatique et la reconnexion des utilisateurs
 */

class AutoSessionManager {
    
    /**
     * Vérifie et gère l'état de la session
     * @return bool True si la session est valide, False si elle a expiré
     */
    public static function checkAndManageSession() {
        // Vérifier si la session existe
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        
        // Vérifier si l'utilisateur est connecté
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Vérifier l'inactivité (24 minutes maximum)
        $maxInactiveTime = 1440; // 24 minutes en secondes
        $currentTime = time();
        
        if (isset($_SESSION['last_activity'])) {
            $inactiveTime = $currentTime - $_SESSION['last_activity'];
            
            if ($inactiveTime > $maxInactiveTime) {
                // Session expirée par inactivité
                self::destroySession();
                return false;
            }
        }
        
        // Mettre à jour l'heure de la dernière activité
        $_SESSION['last_activity'] = $currentTime;
        return true;
    }
    
    /**
     * Détruit complètement la session
     */
    public static function destroySession() {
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
     * Réinitialise la session pour un nouvel utilisateur
     */
    public static function initializeSession($userData) {
        // Démarrer une nouvelle session
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        // Initialiser les données utilisateur
        $_SESSION['user_id'] = $userData['id_utilisateur'];
        $_SESSION['user_email'] = $userData['email'];
        $_SESSION['user_nom'] = $userData['nom'];
        $_SESSION['user_role'] = $userData['rôle'];
        $_SESSION['last_activity'] = time();
        
        // Regénérer l'ID de session pour la sécurité
        session_regenerate_id(true);
    }
    
    /**
     * Vérifie si la session a été perdue (navigateur fermé)
     * @return bool True si la session a été perdue
     */
    public static function isSessionLost() {
        return session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id']);
    }
    
    /**
     * Gère la reconnexion automatique après fermeture du navigateur
     * @param string $email Email de l'utilisateur
     * @param string $password Mot de passe (peut être le mot de passe provisoire)
     * @return bool True si reconnexion réussie
     */
    public static function autoReconnect($email, $password) {
        try {
            require_once dirname(__DIR__) . '/config/Database.php';
            $conn = getPDO();
            
            // Vérifier les identifiants
            $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ? AND statut = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['mot_de_passe'])) {
                // Réinitialiser la session
                self::initializeSession($user);
                return true;
            }
        } catch (Exception $e) {
            error_log("Auto-reconnect failed: " . $e->getMessage());
        }
        
        return false;
    }
}
?>