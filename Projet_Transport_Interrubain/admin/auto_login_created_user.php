<?php
require_once __DIR__ . '/../app/config/session_config.php';
require_once __DIR__ . '/../app/config/Database.php';

// Check if auto-login is requested
if (isset($_SESSION['auto_login_requested']) && $_SESSION['auto_login_requested'] === true) {
    $email = $_SESSION['created_user_email'] ?? '';
    $provisionalPassword = $_SESSION['provisional_password'] ?? '';
    
    if (!empty($email) && !empty($provisionalPassword)) {
        try {
            $conn = getPDO();
            
            // Fetch the user with the provisional password
            $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ? AND statut = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($provisionalPassword, $user['mot_de_passe'])) {
                // Set up the session
                $_SESSION['user_id'] = $user['id_utilisateur'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_role'] = $user['rôle'];
                
                // Clear the auto-login flags
                unset($_SESSION['auto_login_requested']);
                unset($_SESSION['created_user_email']);
                unset($_SESSION['provisional_password']);
                
                // Redirect to user dashboard
                header('Location: /Projet_Transport_Interrubain/user/dashboard.php');
                exit;
            }
        } catch (Exception $e) {
            // Log error but continue
            error_log("Auto-login failed: " . $e->getMessage());
        }
    }
    
    // Clear auto-login flags if login failed
    unset($_SESSION['auto_login_requested']);
    unset($_SESSION['created_user_email']);
    unset($_SESSION['provisional_password']);
}

// If we reach here, redirect to login page
header('Location: /Projet_Transport_Interrubain/');
exit;
?>