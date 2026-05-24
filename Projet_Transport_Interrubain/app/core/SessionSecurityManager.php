<?php
/**
 * Enhanced Session Security Manager
 * Gère la déconnexion automatique des utilisateurs bloqués
 * Vérifie le statut utilisateur et compagnie en temps réel
 */

class SessionSecurityManager {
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
     * Vérifie si l'utilisateur est toujours autorisé
     */
    public function isUserAuthorized($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    u.statut as user_status,
                    u.nom as username,
                    c.statut as company_status,
                    c.nom as company_name,
                    u.rôle as user_role
                FROM utilisateur u 
                LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
                WHERE u.id_utilisateur = ?
            ");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$userData) {
                return ['authorized' => false, 'reason' => 'Utilisateur non trouvé'];
            }
            
            // Vérifier si l'utilisateur est bloqué directement
            if (isset($userData['user_status']) && $userData['user_status'] == 0) {
                return [
                    'authorized' => false, 
                    'reason' => 'Compte utilisateur bloqué',
                    'message' => 'Votre compte a été désactivé/bloqué. Veuillez contacter l\'administrateur.'
                ];
            }
            
            // Vérifier si la compagnie est bloquée
            if (isset($userData['company_status']) && $userData['company_status'] == 0) {
                $companyName = $userData['company_name'] ?? 'votre compagnie';
                return [
                    'authorized' => false, 
                    'reason' => 'Compagnie bloquée',
                    'message' => 'Votre compagnie ('.$companyName.') a été désactivée/bloquée. Vous ne pouvez pas accéder au système tant que la compagnie n\'est pas réactivée.'
                ];
            }
            
            return ['authorized' => true, 'user_data' => $userData];
            
        } catch (Exception $e) {
            error_log("Session security check error: " . $e->getMessage());
            // En cas d'erreur, on considère l'utilisateur comme non autorisé par sécurité
            return ['authorized' => false, 'reason' => 'Erreur système de sécurité'];
        }
    }
    
    /**
     * Force la déconnexion d'un utilisateur non autorisé
     */
    public function enforceAuthorization($userId, $redirectUrl = null) {
        $authCheck = $this->isUserAuthorized($userId);
        
        if (!$authCheck['authorized']) {
            // Détruire la session
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            
            // Redirection avec message d'erreur
            $errorMessage = urlencode($authCheck['message'] ?? 'Accès non autorisé');
            $redirectDestination = $redirectUrl ?? '/Projet_Transport_Interrubain/';
            
            header("Location: {$redirectDestination}?error=access_denied&message={$errorMessage}");
            exit();
        }
        
        return true;
    }
    
    /**
     * Vérification automatique pour toutes les pages protégées
     */
    public static function autoProtect($pdo = null) {
        // Ne vérifier que si l'utilisateur est connecté
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id'])) {
            return true; // Pas de session = pas de protection nécessaire
        }
        
        $manager = new self($pdo);
        return $manager->enforceAuthorization($_SESSION['user_id']);
    }
    
    /**
     * Middleware pour vérifier l'accès avant d'afficher une page
     */
    public static function protectPage($requiredRole = null, $pdo = null) {
        // Vérification de base
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id'])) {
            header('Location: /Projet_Transport_Interrubain/?error=not_logged_in');
            exit();
        }
        
        $manager = new self($pdo);
        
        // Vérifier l'autorisation
        $authResult = $manager->isUserAuthorized($_SESSION['user_id']);
        if (!$authResult['authorized']) {
            $manager->enforceAuthorization($_SESSION['user_id']);
            return false; // Ne devrait jamais être atteint grâce au exit() dans enforceAuthorization
        }
        
        // Vérifier le rôle si spécifié
        if ($requiredRole && isset($authResult['user_data']['user_role'])) {
            $userRole = $authResult['user_data']['user_role'];
            if ($userRole !== $requiredRole) {
                header('Location: /Projet_Transport_Interrubain/?error=insufficient_permissions');
                exit();
            }
        }
        
        return true;
    }
    
    /**
     * Nettoie les sessions expirées ou invalides
     */
    public function cleanupSessions() {
        // Cette méthode pourrait être étendue pour nettoyer 
        // les sessions stockées dans une table de session personnalisée
        return true;
    }
}
?>