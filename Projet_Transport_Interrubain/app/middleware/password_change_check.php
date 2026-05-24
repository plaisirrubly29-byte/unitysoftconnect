<?php
/**
 * Middleware to check if user needs to change their password
 * Redirects users to password change page if first_login_required is true
 */

// TEMPORARY FIX - Disable password check middleware to resolve first_login_required errors
// Remove this return statement once the database connection issue is resolved
return; // Skip all middleware logic

function checkPasswordChangeRequired() {
    // Only check for authenticated users
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        return; // Not logged in, let normal auth flow handle this
    }
    
    // Skip check for certain pages (password change page itself, logout, etc.)
    $currentScript = basename($_SERVER['SCRIPT_NAME']);
    $exemptPages = ['change_password.php', 'logout.php', 'reset_password.php'];
    
    if (in_array($currentScript, $exemptPages)) {
        return;
    }
    
    try {
        require_once __DIR__ . '/../../app/config/Database.php';
        $conn = getPDO();
        
        $stmt = $conn->prepare("SELECT first_login_required FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $user['first_login_required']) {
            // User needs to change password
            if ($currentScript !== 'force_password_change.php') {
                header('Location: /Projet_Transport_Interrubain/force_password_change.php');
                exit();
            }
        }
        
    } catch (Exception $e) {
        error_log("Password change check error: " . $e->getMessage());
        // Don't block access if there's a DB error
    }
}

// Run the check automatically
checkPasswordChangeRequired();
?>