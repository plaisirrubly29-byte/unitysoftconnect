<?php
/**
 * User Status Checker
 * Vérifie si un utilisateur est bloqué et gère la déconnexion automatique
 * Inclut la vérification du statut de la compagnie associée
 */

function checkUserStatus($userId, $pdo = null) {
    try {
        // Get PDO connection if not provided
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $pdo = getPDO();
        }
        
        // Check user status and associated company status
        $stmt = $pdo->prepare("SELECT u.statut, c.statut as company_status FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If user is blocked (statut = 0)
        if ($user && isset($user['statut']) && $user['statut'] == 0) {
            return false; // User is blocked
        }
        
        // If user's company is blocked (company_status = 0)
        if ($user && isset($user['company_status']) && $user['company_status'] == 0) {
            return false; // User's company is blocked
        }
        
        return true; // User and company are active
    } catch (Exception $e) {
        // In case of error, assume user is active to avoid blocking legitimate users
        error_log("Error checking user/company status: " . $e->getMessage());
        return true;
    }
}

function enforceUserStatus($userId, $pdo = null) {
    if ($pdo === null) {
        require_once dirname(__DIR__) . '/config/Database.php';
        $pdo = getPDO();
    }
    
    // Get detailed user and company status
    $stmt = $pdo->prepare("SELECT u.statut as user_status, u.blocked_due_to_company, c.statut as company_status, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$userId]);
    $userDetails = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($userDetails) {
        $isBlocked = false;
        $errorMessage = '';
        
        // Check if user is directly blocked
        if (isset($userDetails['user_status']) && $userDetails['user_status'] == 0 && $userDetails['blocked_due_to_company'] == 0) {
            $isBlocked = true;
            $errorMessage = 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.';
        }
        // Check if user is blocked due to company
        elseif (isset($userDetails['company_status']) && $userDetails['company_status'] == 0) {
            $isBlocked = true;
            $companyName = $userDetails['company_name'] ?? 'votre compagnie';
            $errorMessage = 'Votre compagnie ('.$companyName.') a été désactivée. Vous ne pouvez pas accéder au système tant que la compagnie n\'est pas réactivée.';
        }
        
        if ($isBlocked) {
            // User is blocked, destroy session and redirect
            session_destroy();
            $encodedMessage = urlencode($errorMessage);
            header('Location: /Projet_Transport_Interrubain/?error=blocked&message='.$encodedMessage);
            exit;
        }
    }
}

// Auto-check for blocked users on page load (if user is logged in)
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
    enforceUserStatus($_SESSION['user_id']);
}
?>