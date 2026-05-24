<?php
/**
 * Blocked User Modification Manager
 * Gère les modifications d'utilisateurs bloqués
 * Empêche la modification tant que l'utilisateur est bloqué
 */

class BlockedUserModificationManager {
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
     * Vérifie si un utilisateur est bloqué
     */
    public function isUserBlocked($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Utilisateur bloqué si statut = 0 ou 'inactif'
            return $user && (isset($user['statut']) && ($user['statut'] == 0 || $user['statut'] == 'inactif'));
        } catch (Exception $e) {
            error_log("Error checking user block status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si un utilisateur peut être modifié (n'est pas bloqué)
     */
    public function canModifyUser($userId) {
        return !$this->isUserBlocked($userId);
    }
    
    /**
     * Middleware de protection pour les modifications d'utilisateurs
     */
    public function protectUserModification($userId) {
        if ($this->isUserBlocked($userId)) {
            throw new Exception("Modification impossible : l'utilisateur est bloqué. Veuillez le débloquer avant d'effectuer des modifications.");
        }
        return true;
    }
    
    /**
     * Vérifie si l'utilisateur courant peut modifier ses propres données
     */
    public function canCurrentUserModifySelf() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        return $this->canModifyUser($_SESSION['user_id']);
    }
    
    /**
     * Vérifie si l'utilisateur courant peut modifier un autre utilisateur
     */
    public function canCurrentUserModifyOther($targetUserId) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Vérifier que l'utilisateur cible n'est pas bloqué
        if ($this->isUserBlocked($targetUserId)) {
            return false;
        }
        
        // Vérifier que l'utilisateur courant a les permissions nécessaires
        // (typiquement, seuls les admins peuvent modifier d'autres utilisateurs)
        return $this->isAdmin($_SESSION['user_id']);
    }
    
    /**
     * Vérifie si un utilisateur est administrateur
     */
    private function isAdmin($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT rôle FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $user && $user['rôle'] === 'admin';
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obtient le message d'erreur approprié
     */
    public function getBlockedUserMessage($userId = null) {
        if ($userId && $this->isUserBlocked($userId)) {
            return "Modification impossible : cet utilisateur est bloqué. Veuillez le débloquer avant d'effectuer des modifications.";
        }
        
        if (isset($_SESSION['user_id']) && $this->isUserBlocked($_SESSION['user_id'])) {
            return "Modification impossible : votre compte est bloqué. Veuillez contacter l'administrateur pour le débloquer.";
        }
        
        return "Modification autorisée.";
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function requireUnblockedUser($userId, $pdo = null) {
        $manager = new self($pdo);
        return $manager->protectUserModification($userId);
    }
    
    /**
     * Vérification rapide pour l'utilisateur courant
     */
    public static function currentUserCanModifyProfile($pdo = null) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        $manager = new self($pdo);
        return $manager->canCurrentUserModifySelf();
    }
    
    /**
     * Vérification pour modifier un autre utilisateur
     */
    public static function currentUserCanModifyUser($targetUserId, $pdo = null) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        $manager = new self($pdo);
        return $manager->canCurrentUserModifyOther($targetUserId);
    }
    
    /**
     * Génère un message d'avertissement HTML
     */
    public static function generateBlockedWarning($userId = null, $pdo = null) {
        $manager = new self($pdo);
        $message = $manager->getBlockedUserMessage($userId);
        
        if (strpos($message, 'Modification impossible') !== false) {
            return "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> $message</div>";
        }
        
        return "";
    }
}
?>