<?php
// Home Controller for TransInter Platform
require_once __DIR__ . '/../app/BaseController.php';

class HomeController extends BaseController {
    
    public function index() {
        // Get statistics with proper error handling
        $stats = $this->getStatistics();
        
        // Get companies for carousel
        $companies = $this->getActiveCompanies();
        
        // Render view with data
        $this->renderView('home', [
            'stats' => $stats,
            'companies' => $companies
        ]);
    }
    
    private function getStatistics() {
        try {
            // Companies count - Fixed SQL syntax
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM compagnie WHERE statut = ?");
            $stmt->execute([1]);
            $companies = $stmt->fetchColumn();
            
            // Destinations count - Fixed SQL syntax
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT ville_arrivee) as count FROM trajet");
            $stmt->execute();
            $destinations = $stmt->fetchColumn();
            
            return [
                'companies' => $companies ?: 50,
                'destinations' => $destinations ?: 100
            ];
        } catch (Exception $e) {
            error_log("Error getting statistics: " . $e->getMessage());
            return [
                'companies' => 50,
                'destinations' => 100
            ];
        }
    }
    
    private function getActiveCompanies() {
        try {
            $stmt = $this->db->prepare("SELECT nom FROM compagnie WHERE statut = ? ORDER BY nom");
            $stmt->execute([1]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting companies: " . $e->getMessage());
            return [];
        }
    }
    
    public function handleLogin() {
        if (!isset($_POST['login'])) {
            return ['success' => false, 'error' => 'Requête invalide'];
        }
        
        $username = trim($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            return ['success' => false, 'error' => 'Veuillez remplir tous les champs.'];
        }
        
        try {
            $query = "SELECT id_utilisateur, nom, email, mot_de_passe, rôle, statut, id_compagnie FROM utilisateur WHERE nom = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Check if account is deactivated/blocked
                if (isset($user['statut']) && $user['statut'] == 0) {
                    return ['success' => false, 'error' => 'Votre compte a été désactivé/bloqué. Veuillez contacter l\'administrateur.'];
                }
                
                // Check if user's company is blocked
                if (isset($user['id_compagnie']) && !empty($user['id_compagnie'])) {
                    $stmt = $this->db->prepare("SELECT statut FROM compagnie WHERE id_compagnie = ?");
                    $stmt->execute([$user['id_compagnie']]);
                    $company = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($company && isset($company['statut']) && ($company['statut'] == 0 || $company['statut'] == 'inactif' || $company['statut'] == 'bloque' || $company['statut'] == '')) {
                        return ['success' => false, 'error' => 'Votre compagnie a été désactivée/bloquée. Vous ne pouvez pas vous connecter tant que la compagnie n\'est pas réactivée.'];
                    }
                }
                
                if (password_verify($password, $user['mot_de_passe'])) {
                    // Login successful
                    $_SESSION['user_id'] = $user['id_utilisateur'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['rôle'];
                    $_SESSION['user_company_id'] = $user['id_compagnie'];
                    
                    // Determine redirect URL based on role
                    $redirectUrl = SITE_URL . '/user/dashboard.php';
                    switch ($user['rôle']) {
                        case 'admin':
                            $redirectUrl = SITE_URL . '/admin/';
                            break;
                        case 'agent':
                            $redirectUrl = SITE_URL . '/agent/agent_dashboard.php';
                            break;
                        case 'secretaire':
                        case 'secrétaire':
                            $redirectUrl = SITE_URL . '/agent/secretary_dashboard.php';
                            break;
                        case 'compagnie':
                            $redirectUrl = SITE_URL . '/compagnie/dashboard.php';
                            break;
                        case 'passager':
                        default:
                            $redirectUrl = SITE_URL . '/user/dashboard.php';
                            break;
                    }
                    
                    return ['success' => true, 'redirect' => $redirectUrl];
                } else {
                    // Login failed - immediate rejection without lockout
                    return ['success' => false, 'error' => 'Nom d\'utilisateur ou mot de passe incorrect'];
                }
            } else {
                // User not found - immediate rejection without lockout
                return ['success' => false, 'error' => 'Nom d\'utilisateur ou mot de passe incorrect'];
            }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Une erreur est survenue lors de la connexion.'];
        }
    }
}
?>