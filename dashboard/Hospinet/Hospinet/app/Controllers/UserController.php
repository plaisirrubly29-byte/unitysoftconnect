<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\UserModel;
use App\Models\LoginModel;
use App\Models\BaseModel;
use App\Core\Security;

class UserController extends BaseController {
    protected $userModel;
    protected $loginModel;

    public function __construct() {
        $this->userModel = new UserModel();
        $this->loginModel = new LoginModel();
    }

    /**
     * Afficher la liste des utilisateurs
     */
    public function index(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer les paramètres de filtrage
        $role = isset($_GET['role']) ? trim($_GET['role']) : '';
        $statut = isset($_GET['statut']) ? trim($_GET['statut']) : '';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        
        // Log pour le débogage
        error_log("FILTRAGE - Role: '$role', Statut: '$statut', Search: '$search'");
        
        // Récupérer les utilisateurs filtrés
        $users = $this->getFilteredUsers($role, $statut, $search);
        
        // Log du nombre de résultats
        error_log("RÉSULTATS TROUVÉS: " . count($users));

        $this->render('pages/users/list', [
            'users' => $users,
            'userRole' => $userRole
        ]);
    }

    /**
     * Récupérer les utilisateurs filtrés selon rôle, statut, email ou username
     */
    private function getFilteredUsers($role, $statut, $search): array {
        try {
            $pdo = BaseModel::getConnection();
            
            // Construction dynamique de la requête
            $conditions = [];
            $params = [];
            
            if (!empty($role)) {
                $conditions[] = "l.role = ?";
                $params[] = $role;
            }
            
            if (!empty($statut)) {
                $conditions[] = "l.statut = ?";
                $params[] = $statut;
            }
            
            if (!empty($search)) {
                $conditions[] = "(l.username LIKE ? OR u.email LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ?)";
                $searchParam = "%$search%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            $whereClause = "";
            if (!empty($conditions)) {
                $whereClause = "WHERE " . implode(" AND ", $conditions);
            }
            
            $sql = "SELECT u.*, l.id_login, l.username, l.role, l.statut, l.date_creation as login_date_creation 
                    FROM utilisateur u 
                    LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                    $whereClause
                    ORDER BY u.nom, u.prenom";
            
            error_log("REQUÊTE SQL: $sql");
            error_log("PARAMÈTRES: " . json_encode($params));
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll() ?: [];
            
            error_log("NOMBRE DE RÉSULTATS: " . count($results));
            
            return $results;
        } catch (\PDOException $e) {
            error_log("ERREUR PDO: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtenir tous les utilisateurs avec leurs informations de connexion
     */
    private function getAllUsersWithLoginInfo(): array {
        $pdo = BaseModel::getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                u.*,
                l.id_login,
                l.username,
                l.role,
                l.statut,
                l.date_creation as login_date_creation
            FROM utilisateur u
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtenir les informations de connexion d'un utilisateur
     */
    private function getLoginInfoByUserId(int $userId): ?array {
        $pdo = BaseModel::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM login 
            WHERE id_utilisateur = :user_id 
            LIMIT 1
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Changer le statut d'un compte de connexion
     */
    public function changeLoginStatus(Request $request, int $loginId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            // Récupérer les informations de connexion actuelles
            $currentLogin = $this->getLoginInfoById($loginId);
            if (!$currentLogin) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            // Déterminer le nouveau statut
            $newStatus = $currentLogin['statut'] === 'Actif' ? 'Inactif' : 'Actif';

            try {
                // Mettre à jour le statut
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("UPDATE login SET statut = :statut WHERE id_login = :id_login");
                $stmt->execute([
                    'statut' => $newStatus,
                    'id_login' => $loginId
                ]);

                $_SESSION['success_message'] = 'Statut du compte mis à jour avec succès.';
            } catch (\Exception $e) {
                error_log("Erreur lors du changement de statut du compte: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors du changement de statut du compte.';
            }
            
            $this->redirect('/dashboard/Hospinet/users');
        }
    }

    /**
     * Afficher le formulaire de création d'un compte de connexion
     */
    public function createLogin(Request $request, int $userId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer l'utilisateur
        $user = $this->userModel->findById($userId);
        
        if (!$user) {
            // Utilisateur non trouvé
            $_SESSION['error_message'] = 'Utilisateur non trouvé.';
            $this->redirect('/dashboard/Hospinet/users');
            return;
        }

        // Vérifier si l'utilisateur a déjà un compte de connexion
        $loginInfo = $this->getLoginInfoByUserId($userId);
        if ($loginInfo) {
            // L'utilisateur a déjà un compte
            $_SESSION['error_message'] = "Cet utilisateur a déjà un compte de connexion.";
            $this->redirect('/dashboard/Hospinet/users');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/users/create_login', [
            'user' => $user,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer un compte de connexion pour un utilisateur
     */
    public function storeLogin(Request $request, int $userId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            // Récupérer et valider les données
            $loginData = [
                'username' => trim($_POST['username'] ?? ''),
                'role' => $_POST['role'] ?? 'Patient',
                'password' => $_POST['password'] ?? '',
                'confirm_password' => $_POST['confirm_password'] ?? ''
            ];

            // Validation
            $errors = [];
            if (empty($loginData['username'])) {
                $errors[] = 'Le nom d\'utilisateur est requis.';
            } elseif ($this->loginModel->usernameExists($loginData['username'])) {
                $errors[] = 'Ce nom d\'utilisateur est déjà utilisé.';
            }

            if (empty($loginData['password'])) {
                $errors[] = 'Le mot de passe est requis.';
            } elseif (strlen($loginData['password']) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif ($loginData['password'] !== $loginData['confirm_password']) {
                $errors[] = 'Les mots de passe ne correspondent pas.';
            }

            // Vérifier l'âge de l'utilisateur si ce n'est pas un patient
            if ($loginData['role'] !== 'Patient') {
                $user = $this->userModel->findById($userId);
                if ($user && !Security::validateAge($user['date_naissance'], $loginData['role'])) {
                    $errors[] = 'L\'employé doit avoir 21 ans ou moins.';
                }
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/hospinet/users/$userId/create-login");
                return;
            }

            try {
                // Créer le compte de connexion
                $passwordHash = Security::hashPassword($loginData['password']);
                
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    INSERT INTO login (username, password_hash, role, statut, id_utilisateur, date_creation)
                    VALUES (:username, :password_hash, :role, 'Actif', :id_utilisateur, NOW())
                ");
                $stmt->execute([
                    'username' => $loginData['username'],
                    'password_hash' => $passwordHash,
                    'role' => $loginData['role'],
                    'id_utilisateur' => $userId
                ]);

                $_SESSION['success_message'] = 'Compte de connexion créé avec succès.';
                $this->redirect('/dashboard/Hospinet/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du compte de connexion.';
                $this->redirect("/hospinet/users/$userId/create-login");
                return;
            }
        } else {
            $this->createLogin($request, $userId);
        }
    }

    /**
     * Afficher le formulaire d'édition d'un compte de connexion
     */
    public function editLogin(Request $request, int $loginId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer les informations de connexion
        $login = $this->getLoginInfoById($loginId);
        
        if (!$login) {
            // Compte de connexion non trouvé
            http_response_code(404);
            echo "Compte de connexion non trouvé";
            return;
        }

        // Récupérer les informations de l'utilisateur
        $user = $this->userModel->findById($login['id_utilisateur']);
        
        if (!$user) {
            // Utilisateur non trouvé
            http_response_code(404);
            echo "Utilisateur non trouvé";
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/users/edit_login', [
            'login' => $login,
            'user' => $user,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Obtenir les informations de connexion par ID
     */
    private function getLoginInfoById(int $loginId): ?array {
        $pdo = BaseModel::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM login 
            WHERE id_login = :login_id 
            LIMIT 1
        ");
        $stmt->execute(['login_id' => $loginId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Mettre à jour un compte de connexion
     */
    public function updateLogin(Request $request, int $loginId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect("/hospinet/users/login/$loginId/edit");
                return;
            }

            // Récupérer les informations de connexion actuelles
            $currentLogin = $this->getLoginInfoById($loginId);
            if (!$currentLogin) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            // Récupérer et valider les données
            $loginData = [
                'username' => trim($_POST['username'] ?? ''),
                'role' => $_POST['role'] ?? $currentLogin['role'],
                'statut' => $_POST['statut'] ?? $currentLogin['statut']
            ];

            // Vérifier si le nom d'utilisateur a changé
            $usernameChanged = ($loginData['username'] !== $currentLogin['username']);

            // Validation
            $errors = [];
            if (empty($loginData['username'])) {
                $errors[] = 'Le nom d\'utilisateur est requis.';
            } elseif ($usernameChanged && $this->loginModel->usernameExists($loginData['username'])) {
                $errors[] = 'Ce nom d\'utilisateur est déjà utilisé.';
            }

            // Vérifier l'âge de l'utilisateur si ce n'est pas un patient
            if ($loginData['role'] !== 'Patient') {
                $user = $this->userModel->findById($currentLogin['id_utilisateur']);
                if ($user && !Security::validateAge($user['date_naissance'], $loginData['role'])) {
                    $errors[] = 'L\'employé doit avoir 21 ans ou moins.';
                }
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/hospinet/users/login/$loginId/edit");
                return;
            }

            try {
                // Mettre à jour le compte de connexion
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    UPDATE login 
                    SET username = :username, role = :role, statut = :statut
                    WHERE id_login = :login_id
                ");
                $stmt->execute([
                    'username' => $loginData['username'],
                    'role' => $loginData['role'],
                    'statut' => $loginData['statut'],
                    'login_id' => $loginId
                ]);

                $_SESSION['success_message'] = 'Compte de connexion mis à jour avec succès.';
                $this->redirect('/dashboard/Hospinet/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la mise à jour du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la mise à jour du compte de connexion.';
                $this->redirect("/hospinet/users/login/$loginId/edit");
                return;
            }
        } else {
            $this->editLogin($request, $loginId);
        }
    }

    /**
     * Réinitialiser le mot de passe d'un compte de connexion
     */
    public function resetPassword(Request $request, int $loginId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            // Récupérer les informations de connexion
            $login = $this->getLoginInfoById($loginId);
            if (!$login) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            try {
                // Générer un nouveau mot de passe aléatoire
                $newPassword = bin2hex(random_bytes(12));
                $passwordHash = Security::hashPassword($newPassword);
                
                // Mettre à jour le mot de passe
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    UPDATE login 
                    SET password_hash = :password_hash
                    WHERE id_login = :login_id
                ");
                $stmt->execute([
                    'password_hash' => $passwordHash,
                    'login_id' => $loginId
                ]);

                // Stocker le nouveau mot de passe en session pour l'afficher
                $_SESSION['new_password'] = $newPassword;
                $_SESSION['user_for_password'] = $login['username'];
                
                $_SESSION['success_message'] = 'Mot de passe réinitialisé avec succès.';
                $this->redirect('/dashboard/Hospinet/users/password-reset-success');
            } catch (\Exception $e) {
                error_log("Erreur lors de la réinitialisation du mot de passe: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la réinitialisation du mot de passe.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }
        }
    }

    /**
     * Afficher la page de succès de réinitialisation de mot de passe
     */
    public function passwordResetSuccess(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier qu'il y a un mot de passe réinitialisé en session
        if (!isset($_SESSION['new_password']) || !isset($_SESSION['user_for_password'])) {
            $this->redirect('/dashboard/Hospinet/users');
            return;
        }

        $newPassword = $_SESSION['new_password'];
        $username = $_SESSION['user_for_password'];

        // Supprimer les variables de session
        unset($_SESSION['new_password']);
        unset($_SESSION['user_for_password']);

        $this->render('pages/users/password_reset_success', [
            'newPassword' => $newPassword,
            'username' => $username,
            'userRole' => $userRole
        ]);
    }

    /**
     * Supprimer un compte de connexion
     */
    public function destroyLogin(Request $request, int $loginId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }

            try {
                // Supprimer le compte de connexion
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    DELETE FROM login 
                    WHERE id_login = :login_id
                ");
                $stmt->execute(['login_id' => $loginId]);

                $_SESSION['success_message'] = 'Compte de connexion supprimé avec succès.';
                $this->redirect('/dashboard/Hospinet/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la suppression du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la suppression du compte de connexion.';
                $this->redirect('/dashboard/Hospinet/users');
                return;
            }
        }
    }
}