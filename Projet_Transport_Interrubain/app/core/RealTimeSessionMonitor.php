<?php
/**
 * Real-time Session Security Monitor
 * Vérifie en continu le statut de l'utilisateur et de sa compagnie
 * Déconnecte immédiatement si bloqué
 */

class RealTimeSessionMonitor {
    private $pdo;
    private $userId;
    
    public function __construct($userId, $pdo = null) {
        $this->userId = $userId;
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
    }
    
    /**
     * Vérifie le statut en temps réel et déconnecte si nécessaire
     */
    public function checkAndEnforce() {
        try {
            // Vérifier le statut utilisateur et compagnie
            $stmt = $this->pdo->prepare("
                SELECT 
                    u.statut as user_status,
                    u.blocked_due_to_company,
                    c.statut as company_status,
                    c.nom as company_name
                FROM utilisateur u 
                LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie 
                WHERE u.id_utilisateur = ?
            ");
            $stmt->execute([$this->userId]);
            $userDetails = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userDetails) {
                $isBlocked = false;
                $errorMessage = '';
                
                // Vérifier si l'utilisateur est bloqué directement
                if (isset($userDetails['user_status']) && $userDetails['user_status'] == 0 && $userDetails['blocked_due_to_company'] == 0) {
                    $isBlocked = true;
                    $errorMessage = 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.';
                }
                // Vérifier si l'utilisateur est bloqué à cause de la compagnie
                elseif (isset($userDetails['company_status']) && ($userDetails['company_status'] == 0 || $userDetails['company_status'] == 'inactif' || $userDetails['company_status'] == 'bloque' || $userDetails['company_status'] == '')) {
                    $isBlocked = true;
                    $companyName = $userDetails['company_name'] ?? 'votre compagnie';
                    $errorMessage = 'Votre compagnie ('.$companyName.') a été désactivée. Vous ne pouvez pas accéder au système tant que la compagnie n\'est pas réactivée.';
                }
                
                if ($isBlocked) {
                    $this->forceLogout($errorMessage);
                    return false; // Utilisateur bloqué
                }
            }
            
            return true; // Utilisateur autorisé
        } catch (Exception $e) {
            error_log("Erreur vérification statut temps réel: " . $e->getMessage());
            // En cas d'erreur, autoriser l'accès pour éviter de bloquer les utilisateurs légitimes
            return true;
        }
    }
    
    /**
     * Force la déconnexion de l'utilisateur
     */
    private function forceLogout($errorMessage) {
        // Détruire la session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        
        // Rediriger avec message d'erreur
        $encodedMessage = urlencode($errorMessage);
        header('Location: /Projet_Transport_Interrubain/?error=blocked&message='.$encodedMessage);
        exit;
    }
    
    /**
     * Middleware pour protéger les pages sensibles
     */
    public static function protectPage($userId, $pdo = null) {
        $monitor = new self($userId, $pdo);
        return $monitor->checkAndEnforce();
    }
    
    /**
     * Middleware pour protéger les requêtes AJAX
     */
    public static function protectAjax($userId, $pdo = null) {
        $monitor = new self($userId, $pdo);
        $allowed = $monitor->checkAndEnforce();
        
        if (!$allowed) {
            // Pour les requêtes AJAX, renvoyer une réponse JSON
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Votre session a été terminée. Veuillez vous reconnecter.',
                'redirect' => '/Projet_Transport_Interrubain/'
            ]);
            exit;
        }
        
        return true;
    }
}

// Auto-protection pour toutes les pages (si utilisateur connecté)
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
    RealTimeSessionMonitor::protectPage($_SESSION['user_id']);
}
?>