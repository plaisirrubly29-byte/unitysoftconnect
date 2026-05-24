<?php
/**
 * Active Entity Filter
 * Filtre les utilisateurs et compagnies inactifs du système
 * Ils ne sont pas comptabilisés dans les calculs et rapports
 */

class ActiveEntityFilter {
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
     * Filtre les utilisateurs actifs uniquement
     */
    public function getActiveUsers($additionalConditions = '', $params = []) {
        $query = "SELECT * FROM utilisateur 
                  WHERE (statut = '1' OR statut = 1) 
                  AND statut IS NOT NULL 
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching active users: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte les utilisateurs actifs uniquement
     */
    public function countActiveUsers($additionalConditions = '', $params = []) {
        $query = "SELECT COUNT(*) as count FROM utilisateur 
                  WHERE (statut = '1' OR statut = 1) 
                  AND statut IS NOT NULL 
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            error_log("Error counting active users: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Filtre les compagnies actives uniquement
     */
    public function getActiveCompanies($additionalConditions = '', $params = []) {
        $query = "SELECT * FROM compagnie 
                  WHERE (statut = '1' OR statut = 1) 
                  AND statut IS NOT NULL 
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching active companies: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte les compagnies actives uniquement
     */
    public function countActiveCompanies($additionalConditions = '', $params = []) {
        $query = "SELECT COUNT(*) as count FROM compagnie 
                  WHERE (statut = '1' OR statut = 1) 
                  AND statut IS NOT NULL 
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            error_log("Error counting active companies: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Vérifie si un utilisateur est actif
     */
    public function isUserActive($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $user && isset($user['statut']) && 
                   ($user['statut'] == '1' || $user['statut'] == 1);
        } catch (Exception $e) {
            error_log("Error checking user active status: " . $e->getMessage());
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
            
            return $company && isset($company['statut']) && 
                   ($company['statut'] == '1' || $company['statut'] == 1);
        } catch (Exception $e) {
            error_log("Error checking company active status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Filtre les réservations des utilisateurs actifs uniquement
     */
    public function getReservationsFromActiveUsers($additionalConditions = '', $params = []) {
        $query = "SELECT r.* FROM reservation r
                  INNER JOIN utilisateur u ON r.id_utilisateur = u.id_utilisateur
                  WHERE (u.statut = '1' OR u.statut = 1)
                  AND u.statut IS NOT NULL
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching reservations from active users: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Filtre les trajets des compagnies actives uniquement
     */
    public function getTripsFromActiveCompanies($additionalConditions = '', $params = []) {
        $query = "SELECT t.* FROM trajet t
                  INNER JOIN compagnie c ON t.id_compagnie = c.id_compagnie
                  WHERE (c.statut = '1' OR c.statut = 1)
                  AND c.statut IS NOT NULL
                  $additionalConditions";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching trips from active companies: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Génère les clauses WHERE pour filtrer les entités actives
     */
    public function getActiveUserWhereClause() {
        return "(statut = '1' OR statut = 1) AND statut IS NOT NULL";
    }
    
    public function getActiveCompanyWhereClause() {
        return "(statut = '1' OR statut = 1) AND statut IS NOT NULL";
    }
    
    /**
     * Middleware pour les rapports - exclut les entités inactives
     */
    public function excludeInactiveEntities($reportQuery, $entityType = 'user') {
        $filterClause = $entityType === 'company' ? 
                        $this->getActiveCompanyWhereClause() : 
                        $this->getActiveUserWhereClause();
        
        // Ajouter le filtre à la requête existante
        if (stripos($reportQuery, 'WHERE') !== false) {
            // S'il y a déjà une clause WHERE, ajouter AND
            return str_ireplace('WHERE', "WHERE $filterClause AND ", $reportQuery);
        } else {
            // Sinon, ajouter WHERE
            return "$reportQuery WHERE $filterClause";
        }
    }
    
    /**
     * Validation complète - vérifie si une entité peut être comptabilisée
     */
    public function canBeCounted($entityType, $entityId) {
        switch ($entityType) {
            case 'user':
                return $this->isUserActive($entityId);
            case 'company':
                return $this->isCompanyActive($entityId);
            default:
                return false;
        }
    }
    
    /**
     * Compte tous les utilisateurs (actifs + inactifs)
     */
    public function countAllUsers() {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM utilisateur");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Compte toutes les compagnies (actives + inactives)
     */
    public function countAllCompanies() {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM compagnie");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function filterActiveUsers($pdo = null) {
        $filter = new self($pdo);
        return $filter->getActiveUsers();
    }
    
    public static function filterActiveCompanies($pdo = null) {
        $filter = new self($pdo);
        return $filter->getActiveCompanies();
    }
    
    public static function isActiveUser($userId, $pdo = null) {
        $filter = new self($pdo);
        return $filter->isUserActive($userId);
    }
    
    public static function isActiveCompany($companyId, $pdo = null) {
        $filter = new self($pdo);
        return $filter->isCompanyActive($companyId);
    }
}
?>