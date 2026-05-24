<?php
/**
 * User Creation Validation Manager
 * Valide les conditions de création d'utilisateurs
 * Empêche la création si la compagnie est bloquée ou inexistante
 */

class UserCreationValidator {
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
     * Valide si un utilisateur peut être créé pour une compagnie donnée
     */
    public function canCreateUser($companyId) {
        // Vérifier si la compagnie existe
        if (!$this->companyExists($companyId)) {
            return [
                'valid' => false,
                'reason' => 'company_not_found',
                'message' => "Impossible de créer un utilisateur : la compagnie n'existe pas."
            ];
        }
        
        // Vérifier si la compagnie est active
        if (!$this->isCompanyActive($companyId)) {
            $companyName = $this->getCompanyName($companyId);
            return [
                'valid' => false,
                'reason' => 'company_blocked',
                'message' => "Impossible de créer un utilisateur : la compagnie '{$companyName}' est bloquée/désactivée."
            ];
        }
        
        return [
            'valid' => true,
            'reason' => 'valid',
            'message' => 'Création d\'utilisateur autorisée.'
        ];
    }
    
    /**
     * Vérifie si une compagnie existe
     */
    public function companyExists($companyId) {
        try {
            $stmt = $this->pdo->prepare("SELECT id_compagnie FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error checking company existence: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie si une compagnie est active
     */
    public function isCompanyActive($companyId) {
        try {
            $stmt = $this->pdo->prepare("SELECT statut FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$company) return false;
            
            // Handle both numeric and string status values
            $status = $company['statut'];
            return ($status == '1' || $status == 1 || $status == 'actif');
        } catch (Exception $e) {
            error_log("Error checking company status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtient le nom de la compagnie
     */
    public function getCompanyName($companyId) {
        try {
            $stmt = $this->pdo->prepare("SELECT nom FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            return $company ? $company['nom'] : 'Compagnie #' . $companyId;
        } catch (Exception $e) {
            return 'Compagnie inconnue';
        }
    }
    
    /**
     * Middleware de validation pour la création d'utilisateurs
     */
    public function validateUserCreation($companyId) {
        $validation = $this->canCreateUser($companyId);
        
        if (!$validation['valid']) {
            throw new Exception($validation['message']);
        }
        
        return true;
    }
    
    /**
     * Obtient toutes les compagnies actives pour le dropdown
     */
    public function getActiveCompanies() {
        try {
            $stmt = $this->pdo->prepare("SELECT id_compagnie, nom FROM compagnie WHERE statut = 1 ORDER BY nom");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting active companies: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Vérification complète avant création
     */
    public static function checkCreationAllowed($companyId, $pdo = null) {
        $validator = new self($pdo);
        return $validator->canCreateUser($companyId);
    }
    
    /**
     * Middleware statique pour utilisation rapide
     */
    public static function requireValidCompany($companyId, $pdo = null) {
        $validator = new self($pdo);
        $validator->validateUserCreation($companyId);
    }
    
    /**
     * Helper pour obtenir les compagnies actives
     */
    public static function getAvailableCompanies($pdo = null) {
        $validator = new self($pdo);
        return $validator->getActiveCompanies();
    }
}
?>