<?php
/**
 * Admin Company Data Access Helpers
 * Fonctions simples pour contrôler l'accès aux données des compagnies
 */

require_once __DIR__ . '/AdminAccessControl.php';

// Helpers globaux pour faciliter l'utilisation dans les contrôleurs

/**
 * Vérifie si un admin peut lire les données d'une compagnie
 */
function adminCanReadCompanyData($userId, $companyId, $pdo = null) {
    return AdminAccessControl::checkAccess($userId, $companyId, 'read', $pdo);
}

/**
 * Vérifie si un admin peut modifier les données d'une compagnie
 */
function adminCanModifyCompanyData($userId, $companyId, $pdo = null) {
    return AdminAccessControl::checkAccess($userId, $companyId, 'write', $pdo);
}

/**
 * Obtient le niveau d'accès pour une compagnie
 */
function getCompanyDataAccessLevel($userId, $companyId, $pdo = null) {
    if (!AdminAccessControl::checkAccess($userId, $companyId, 'read', $pdo)) {
        return 'denied';
    }
    
    if (AdminAccessControl::checkAccess($userId, $companyId, 'write', $pdo)) {
        return 'full';
    }
    
    return 'readonly';
}

/**
 * Middleware pour protéger les lectures
 */
function requireCompanyReadAccess($userId, $companyId, $pdo = null) {
    AdminAccessControl::requireReadAccess($userId, $companyId, $pdo);
}

/**
 * Middleware pour protéger les écritures
 */
function requireCompanyWriteAccess($userId, $companyId, $pdo = null) {
    AdminAccessControl::requireWriteAccess($userId, $companyId, $pdo);
}

/**
 * Génère un message d'interface utilisateur
 */
function getCompanyAccessMessage($userId, $companyId, $actionType = 'read', $pdo = null) {
    $accessControl = new AdminAccessControl($pdo);
    return $accessControl->getAccessMessage($userId, $companyId, $actionType);
}
?>