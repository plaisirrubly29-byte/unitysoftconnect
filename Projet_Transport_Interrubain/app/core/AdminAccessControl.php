<?php
/**
 * Admin Access Control Manager
 * Gère les permissions d'accès pour les administrateurs
 * Permet la consultation en lecture seule des données des compagnies bloquées
 */

class AdminAccessControl {
    private $pdo;
    
    // Getter pour l'accès PDO depuis l'extérieur
    public function getPDO() {
        return $this->pdo;
    }
    
    public function __construct($pdo = null) {
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
    }
    
    /**
     * Vérifie si l'utilisateur est un administrateur
     */
    public function isAdmin($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT rôle FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $user && $user['rôle'] === 'admin';
        } catch (Exception $e) {
            error_log("Error checking admin status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si une compagnie est bloquée
     */
    public function isCompanyBlocked($companyId) {
        try {
            $stmt = $this->pdo->prepare("SELECT statut FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $company && $company['statut'] == 0;
        } catch (Exception $e) {
            error_log("Error checking company status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si l'action est autorisée pour un admin sur une compagnie bloquée
     * Lecture = autorisée, Modification = interdite
     */
    public function isActionAllowed($userId, $companyId, $actionType = 'read') {
        // Vérifier si l'utilisateur est admin
        if (!$this->isAdmin($userId)) {
            return false; // Seuls les admins peuvent accéder aux données bloquées
        }
        
        // Vérifier si la compagnie est bloquée
        $isBlocked = $this->isCompanyBlocked($companyId);
        
        if (!$isBlocked) {
            return true; // Compagnie active = toutes actions autorisées
        }
        
        // Compagnie bloquée : seul la lecture est autorisée
        return $actionType === 'read';
    }
    
    /**
     * Middleware pour protéger les actions de modification
     */
    public function protectModification($userId, $companyId, $resource = 'company') {
        if (!$this->isActionAllowed($userId, $companyId, 'write')) {
            $companyName = $this->getCompanyName($companyId);
            throw new Exception("Accès refusé : La compagnie '{$companyName}' est bloquée. Seule la consultation en lecture est autorisée.");
        }
        return true;
    }
    
    /**
     * Obtenir le nom de la compagnie
     */
    private function getCompanyName($companyId) {
        try {
            $stmt = $this->pdo->prepare("SELECT nom FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            return $company ? $company['nom'] : 'Compagnie inconnue';
        } catch (Exception $e) {
            return 'Compagnie inconnue';
        }
    }
    
    /**
     * Génère un message approprié selon le contexte
     */
    public function getAccessMessage($userId, $companyId, $actionType = 'read') {
        if (!$this->isAdmin($userId)) {
            return "Accès refusé : Seuls les administrateurs peuvent consulter les données des compagnies bloquées.";
        }
        
        $isBlocked = $this->isCompanyBlocked($companyId);
        $companyName = $this->getCompanyName($companyId);
        
        if ($isBlocked) {
            if ($actionType === 'read') {
                return "Consultation en lecture seule autorisée pour la compagnie bloquée '{$companyName}'.";
            } else {
                return "Modification interdite : La compagnie '{$companyName}' est bloquée.";
            }
        } else {
            return "Accès complet autorisé pour la compagnie '{$companyName}'.";
        }
    }
    
    /**
     * Vérification globale pour toutes les opérations sensibles
     */
    public static function checkAccess($userId, $companyId, $actionType = 'read', $pdo = null) {
        $accessControl = new self($pdo);
        return $accessControl->isActionAllowed($userId, $companyId, $actionType);
    }
    
    /**
     * Helper pour les vérifications rapides dans les contrôleurs
     */
    public static function requireReadAccess($userId, $companyId, $pdo = null) {
        if (!self::checkAccess($userId, $companyId, 'read', $pdo)) {
            throw new Exception("Accès en lecture refusé pour cette compagnie.");
        }
    }
    
    public static function requireWriteAccess($userId, $companyId, $pdo = null) {
        if (!self::checkAccess($userId, $companyId, 'write', $pdo)) {
            throw new Exception("Accès en écriture refusé : la compagnie est bloquée.");
        }
    }
}
?>