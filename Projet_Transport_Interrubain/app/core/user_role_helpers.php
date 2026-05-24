<?php
/**
 * User Role Management Helpers
 * Fonctions pour gérer les rôles utilisateurs dans les formulaires
 */

require_once __DIR__ . '/UserRoleManager.php';

/**
 * Vérifie si l'utilisateur courant peut modifier des rôles
 */
function currentUserCanModifyRoles($pdo = null) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    return UserRoleManager::canModifyRoles($_SESSION['user_id'], $pdo);
}

/**
 * Middleware pour protéger les modifications de rôle
 */
function requireAdminForRoleModification($pdo = null) {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Vous devez être connecté pour effectuer cette action.");
    }
    
    UserRoleManager::requireAdminForRoleChange($_SESSION['user_id'], $pdo);
}

/**
 * Génère le dropdown HTML pour la sélection de rôle (admin seulement)
 */
function generateAdminRoleDropdown($selectedRole = null, $excludeCurrentUser = false) {
    if (!currentUserCanModifyRoles()) {
        // Si ce n'est pas un admin, afficher le rôle actuel en lecture seule
        $roleLabels = [
            'admin' => 'Administrateur',
            'agent' => 'Agent de compagnie',
            'secretaire' => 'Secrétaire',
            'secrétaire' => 'Secrétaire',
            'passager' => 'Passager'
        ];
        
        $currentRole = $selectedRole ?: 'passager';
        $label = $roleLabels[$currentRole] ?? $currentRole;
        return "<span class='current-role badge bg-info'>$label</span>";
    }
    
    // Si c'est un admin, générer le dropdown
    return UserRoleManager::generateRoleDropdown($selectedRole, $excludeCurrentUser, $_SESSION['user_id'] ?? null);
}

/**
 * Traite une requête de modification de rôle
 */
function processRoleUpdateRequest($postData, $pdo = null) {
    try {
        // Vérifier que l'utilisateur est admin
        requireAdminForRoleModification($pdo);
        
        // Extraire les données
        $targetUserId = $postData['user_id'] ?? null;
        $newRole = $postData['role'] ?? null;
        $adminUserId = $_SESSION['user_id'];
        
        if (!$targetUserId || !$newRole) {
            return [
                'success' => false,
                'message' => 'Données incomplètes pour la modification du rôle.'
            ];
        }
        
        // Effectuer la modification
        $manager = new UserRoleManager($pdo);
        $result = $manager->updateUserRole($targetUserId, $newRole, $adminUserId);
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Rôle modifié avec succès.'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Échec de la modification du rôle.'
            ];
        }
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Obtient l'historique des changements de rôle d'un utilisateur
 */
function getUserRoleHistory($userId, $pdo = null) {
    $manager = new UserRoleManager($pdo);
    return $manager->getRoleHistory($userId);
}

/**
 * Affiche l'historique des rôles dans un format lisible
 */
function displayRoleHistory($userId, $pdo = null) {
    $history = getUserRoleHistory($userId, $pdo);
    
    if (empty($history)) {
        return "<p class='text-muted'>Aucun historique de changement de rôle.</p>";
    }
    
    $html = "<div class='role-history'>";
    $html .= "<h6>Historique des rôles :</h6>";
    $html .= "<ul class='list-group'>";
    
    foreach ($history as $entry) {
        $date = date('d/m/Y H:i', strtotime($entry['change_date']));
        $admin = $entry['admin_name'] ?? 'Système';
        $html .= "<li class='list-group-item'>";
        $html .= "<strong>{$entry['new_role']}</strong> ";
        $html .= "<small class='text-muted'>par {$admin} le {$date}</small>";
        $html .= "</li>";
    }
    
    $html .= "</ul>";
    $html .= "</div>";
    
    return $html;
}
?>