<?php
/**
 * Page Protection Middleware
 * À inclure dans les pages nécessitant une protection
 * Vérifie automatiquement le statut utilisateur et compagnie
 */

// Protection automatique pour toutes les pages
require_once __DIR__ . '/SessionSecurityManager.php';

// Vérification de session et autorisation
SessionSecurityManager::protectPage();

// Helper functions pour faciliter l'utilisation
function requireRole($role) {
    require_once __DIR__ . '/SessionSecurityManager.php';
    return SessionSecurityManager::protectPage($role);
}

function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        require_once dirname(__DIR__) . '/config/Database.php';
        $pdo = getPDO();
        
        $stmt = $pdo->prepare("
            SELECT u.*, c.nom as company_name, c.statut as company_status
            FROM utilisateur u 
            LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
            WHERE u.id_utilisateur = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return null;
    }
}

// Affichage conditionnel basé sur le rôle
function isAdmin() {
    $user = getCurrentUser();
    return $user && $user['rôle'] === 'admin';
}

function isAgent() {
    $user = getCurrentUser();
    return $user && $user['rôle'] === 'agent';
}

function isSecretary() {
    $user = getCurrentUser();
    return $user && ($user['rôle'] === 'secretaire' || $user['rôle'] === 'secrétaire');
}

function isCompany() {
    $user = getCurrentUser();
    return $user && $user['rôle'] === 'compagnie';
}

function isPassenger() {
    $user = getCurrentUser();
    return $user && $user['rôle'] === 'passager';
}

// Vérification de statut compagnie
function isCompanyActive() {
    $user = getCurrentUser();
    return $user && isset($user['company_status']) && $user['company_status'] == 1;
}
?>