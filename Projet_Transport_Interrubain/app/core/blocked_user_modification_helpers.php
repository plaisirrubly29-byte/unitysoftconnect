<?php
/**
 * Blocked User Modification Helpers
 * Fonctions pour gérer les modifications d'utilisateurs bloqués
 */

require_once __DIR__ . '/BlockedUserModificationManager.php';

/**
 * Vérifie si un utilisateur peut modifier son profil
 */
function currentUserCanEditProfile($pdo = null) {
    return BlockedUserModificationManager::currentUserCanModifyProfile($pdo);
}

/**
 * Vérifie si l'utilisateur courant peut modifier un autre utilisateur
 */
function currentUserCanEditUser($targetUserId, $pdo = null) {
    return BlockedUserModificationManager::currentUserCanModifyUser($targetUserId, $pdo);
}

/**
 * Middleware pour protéger les modifications de profil
 */
function requireUnblockedUserProfile($pdo = null) {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Vous devez être connecté pour modifier votre profil.");
    }
    
    BlockedUserModificationManager::requireUnblockedUser($_SESSION['user_id'], $pdo);
}

/**
 * Middleware pour protéger les modifications d'autres utilisateurs
 */
function requireUnblockedUserForEditing($targetUserId, $pdo = null) {
    BlockedUserModificationManager::requireUnblockedUser($targetUserId, $pdo);
}

/**
 * Génère un message d'avertissement si l'utilisateur est bloqué
 */
function generateBlockedUserWarning($userId = null, $pdo = null) {
    return BlockedUserModificationManager::generateBlockedWarning($userId, $pdo);
}

/**
 * Vérifie et traite une requête de modification d'utilisateur
 */
function processUserModificationRequest($postData, $pdo = null) {
    try {
        $targetUserId = $postData['user_id'] ?? null;
        
        if (!$targetUserId) {
            return [
                'success' => false,
                'message' => 'Identifiant utilisateur manquant.'
            ];
        }
        
        // Vérifier que l'utilisateur n'est pas bloqué
        $manager = new BlockedUserModificationManager($pdo);
        if ($manager->isUserBlocked($targetUserId)) {
            return [
                'success' => false,
                'message' => "Modification impossible : l'utilisateur est bloqué. Veuillez le débloquer avant d'effectuer des modifications."
            ];
        }
        
        // Si c'est une modification par un autre utilisateur, vérifier les permissions
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $targetUserId) {
            if (!$manager->canCurrentUserModifyOther($targetUserId)) {
                return [
                    'success' => false,
                    'message' => "Accès refusé : vous n'avez pas les permissions nécessaires pour modifier cet utilisateur."
                ];
            }
        }
        
        // Si nous arrivons ici, la modification est autorisée
        return [
            'success' => true,
            'message' => 'Modification autorisée.'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Affiche un formulaire désactivé pour les utilisateurs bloqués
 */
function renderDisabledFormForBlockedUser($userId, $formContent, $pdo = null) {
    $manager = new BlockedUserModificationManager($pdo);
    
    if ($manager->isUserBlocked($userId)) {
        $warning = generateBlockedUserWarning($userId, $pdo);
        $disabledForm = str_replace('<form', '<form disabled', $formContent);
        $disabledForm = str_replace('<input', '<input disabled', $disabledForm);
        $disabledForm = str_replace('<select', '<select disabled', $disabledForm);
        $disabledForm = str_replace('<textarea', '<textarea disabled', $disabledForm);
        $disabledForm = str_replace('<button', '<button disabled', $disabledForm);
        
        return $warning . $disabledForm;
    }
    
    return $formContent;
}

/**
 * Vérifie l'état de blocage et retourne les informations appropriées
 */
function getBlockedUserStatusInfo($userId, $pdo = null) {
    $manager = new BlockedUserModificationManager($pdo);
    
    return [
        'is_blocked' => $manager->isUserBlocked($userId),
        'can_modify' => $manager->canModifyUser($userId),
        'message' => $manager->getBlockedUserMessage($userId)
    ];
}
?>