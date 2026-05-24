<?php
/**
 * User Role Manager
 * Gère l'attribution et la modification des rôles utilisateurs
 * Seuls les administrateurs peuvent modifier les rôles
 */

class UserRoleManager {
    private $pdo;
    private $allowedRoles = ['admin', 'agent', 'secretaire', 'secrétaire', 'passager'];
    
    public function __construct($pdo = null) {
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
    }
    
    /**
     * Vérifie si un utilisateur est administrateur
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
     * Vérifie si un rôle est valide
     */
    public function isValidRole($role) {
        return in_array($role, $this->allowedRoles);
    }
    
    /**
     * Obtient les rôles autorisés pour attribution par admin
     */
    public function getAllowedRoles() {
        return $this->allowedRoles;
    }
    
    /**
     * Obtient les rôles disponibles pour le dropdown admin
     * Exclut les rôles non pertinents selon les spécifications
     */
    public function getAdminAssignableRoles() {
        // Selon les spécifications, seuls ces rôles doivent être disponibles
        return [
            'admin' => 'Administrateur',
            'agent' => 'Agent de compagnie'
            // 'chauffeur' et 'secrétaire' sont explicitement exclus
        ];
    }
    
    /**
     * Modifie le rôle d'un utilisateur (réservé aux admins)
     */
    public function updateUserRole($targetUserId, $newRole, $adminUserId) {
        // Vérifier que l'administrateur est valide
        if (!$this->isAdmin($adminUserId)) {
            throw new Exception("Accès refusé : seuls les administrateurs peuvent modifier les rôles.");
        }
        
        // Vérifier que le rôle est valide
        if (!$this->isValidRole($newRole)) {
            throw new Exception("Rôle invalide : '$newRole'");
        }
        
        // Vérifier que l'utilisateur cible existe
        if (!$this->userExists($targetUserId)) {
            throw new Exception("Utilisateur introuvable.");
        }
        
        // Empêcher un admin de se retirer ses propres droits admin
        if ($targetUserId == $adminUserId && $newRole !== 'admin') {
            throw new Exception("Vous ne pouvez pas vous retirer les droits d'administrateur.");
        }
        
        try {
            $stmt = $this->pdo->prepare("UPDATE utilisateur SET rôle = ? WHERE id_utilisateur = ?");
            $result = $stmt->execute([$newRole, $targetUserId]);
            
            if ($result) {
                // Logger le changement de rôle
                $this->logRoleChange($targetUserId, $newRole, $adminUserId);
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Error updating user role: " . $e->getMessage());
            throw new Exception("Erreur lors de la modification du rôle.");
        }
    }
    
    /**
     * Vérifie si un utilisateur existe
     */
    private function userExists($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$userId]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Enregistre le changement de rôle dans les logs
     */
    private function logRoleChange($userId, $newRole, $adminId) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO role_changes (user_id, new_role, changed_by, change_date) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $newRole, $adminId]);
        } catch (Exception $e) {
            // Ne pas bloquer l'opération pour les erreurs de log
            error_log("Error logging role change: " . $e->getMessage());
        }
    }
    
    /**
     * Obtient l'historique des changements de rôle d'un utilisateur
     */
    public function getRoleHistory($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT rc.new_role, rc.change_date, u.nom as admin_name
                FROM role_changes rc
                LEFT JOIN utilisateur u ON rc.changed_by = u.id_utilisateur
                WHERE rc.user_id = ?
                ORDER BY rc.change_date DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Middleware pour protéger les modifications de rôle
     */
    public static function requireAdminForRoleChange($adminUserId, $pdo = null) {
        $manager = new self($pdo);
        if (!$manager->isAdmin($adminUserId)) {
            throw new Exception("Accès refusé : seuls les administrateurs peuvent modifier les rôles.");
        }
        return true;
    }
    
    /**
     * Vérification rapide si un utilisateur peut modifier des rôles
     */
    public static function canModifyRoles($userId, $pdo = null) {
        $manager = new self($pdo);
        return $manager->isAdmin($userId);
    }
    
    /**
     * Génère le HTML pour le dropdown des rôles admin
     */
    public static function generateRoleDropdown($selectedRole = null, $excludeCurrentUser = false, $currentUserId = null) {
        $manager = new self();
        $roles = $manager->getAdminAssignableRoles();
        
        $html = '<select name="role" class="form-control" required>';
        $html .= '<option value="">Sélectionnez un rôle</option>';
        
        foreach ($roles as $roleValue => $roleLabel) {
            // Exclure l'utilisateur courant s'il est admin
            if ($excludeCurrentUser && $currentUserId && $roleValue === 'admin') {
                continue;
            }
            
            $selected = ($selectedRole === $roleValue) ? 'selected' : '';
            $html .= "<option value=\"$roleValue\" $selected>$roleLabel</option>";
        }
        
        $html .= '</select>';
        return $html;
    }
}
?>