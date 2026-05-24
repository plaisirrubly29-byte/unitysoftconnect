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
     * Méthode magique pour permettre l'appel des méthodes publiques depuis les vues
     */
    public function __call($method, $args) {
        if (method_exists($this, $method)) {
            return call_user_func_array([$this, $method], $args);
        }
        throw new \BadMethodCallException("Method $method does not exist");
    }

    /**
     * Afficher les administrateurs centraux
     */
    public function centralAdmin(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Seuls les admins centraux peuvent accéder à cette liste
        if ($this->getAuthEtablissementId()) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier les permissions
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer les administrateurs centraux (sans établissement)
        $centralAdmins = $this->getCentralAdmins();

        $this->render('pages/users/central_admin_list', [
            'admins' => $centralAdmins,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher les administrateurs d'un hôpital
     */
    public function hospitalAdmin(Request $request, int $hospitalId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $hospitalId) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier les permissions
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Charger le modèle d'établissement
        $etablissementModel = new \App\Models\EtablissementModel();
        $hospital = $etablissementModel->findById($hospitalId);
        
        if (!$hospital) {
            $_SESSION['error_message'] = 'Hôpital non trouvé.';
            $this->redirect('/users/admin-selection');
            return;
        }

        // Récupérer les administrateurs de cet hôpital
        $hospitalAdmins = $this->getHospitalAdmins($hospitalId);

        $this->render('pages/users/hospital_admin_list', [
            'admins' => $hospitalAdmins,
            'hospital' => $hospital,
            'userRole' => $userRole
        ]);
    }

    /**
     * Récupérer les administrateurs centraux
     */
    private function getCentralAdmins(): array {
        try {
            $pdo = BaseModel::getConnection();
            
            // Récupérer TOUS les administrateurs centraux (pour affichage avec filtres)
            $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.telephone, u.date_naissance, u.adresse, 
                           u.date_creation as user_date_creation, l.id_login, l.username, l.role, l.statut, 
                           l.date_creation as login_date_creation, l.id_etablissement
                    FROM utilisateur u 
                    LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                    WHERE l.role = 'Admin' AND (l.id_etablissement IS NULL OR l.id_etablissement = 0)
                    ORDER BY l.statut DESC, u.nom, u.prenom";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\PDOException $e) {
            error_log("ERREUR RÉCUPÉRATION ADMINS CENTRAUX: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupérer tout le personnel d'un hôpital (Admin, Médecin, Infirmier, Secrétaire)
     */
    private function getHospitalAdmins($hospitalId): array {
        try {
            $pdo = BaseModel::getConnection();
            
            // Récupérer TOUT le personnel de l'hôpital (Admin, Médecin, Infirmier, Secrétaire)
            $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.telephone, u.date_naissance, u.adresse, 
                           u.specialisation, u.date_creation as user_date_creation, l.id_login, l.username, l.role, l.statut, 
                           l.date_creation as login_date_creation, l.id_etablissement
                    FROM utilisateur u 
                    LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                    WHERE l.role IN ('Admin', 'Medecin', 'Infirmier', 'Secretaire') AND l.id_etablissement = ?
                    ORDER BY FIELD(l.role, 'Admin', 'Medecin', 'Infirmier', 'Secretaire'), l.statut DESC, u.nom, u.prenom";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hospitalId]);
            return $stmt->fetchAll() ?: [];
        } catch (\PDOException $e) {
            error_log("ERREUR RÉCUPÉRATION PERSONNEL HÔPITAL $hospitalId: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Interface de sélection pour l'administration
     */
    public function adminSelection(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Rediriger si admin local
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId) {
            $this->redirect('/users/admin/hospital/' . $authEtabId);
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Charger les modèles nécessaires
        $etablissementModel = new \App\Models\EtablissementModel();
        
        // Récupérer les établissements
        $etablissements = $etablissementModel->findAll();
        
        // Ajouter le compte d'administrateurs pour chaque établissement
        foreach ($etablissements as &$etablissement) {
            $etablissement['admin_count'] = $this->getHospitalAdminCount($etablissement['id_etablissement']);
        }
        unset($etablissement); // Libérer la référence
        
        // Compter les administrateurs centraux
        $centralAdminCount = $this->getUserCountByType('admin');

        $this->render('pages/users/admin_selection', [
            'etablissements' => $etablissements,
            'centralAdminCount' => $centralAdminCount,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher la page de sélection des hôpitaux (page dédiée)
     */
    public function hospitalSelection(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Rediriger si admin local
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId) {
            $this->redirect('/users/admin/hospital/' . $authEtabId);
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Charger les modèles nécessaires
        $etablissementModel = new \App\Models\EtablissementModel();
        
        // Récupérer les établissements
        $etablissements = $etablissementModel->findAll();
        
        // Ajouter le compte d'administrateurs pour chaque établissement
        foreach ($etablissements as &$etablissement) {
            $etablissement['admin_count'] = $this->getHospitalAdminCount($etablissement['id_etablissement']);
        }
        unset($etablissement); // Libérer la référence

        $this->render('pages/users/hospital_selection', [
            'etablissements' => $etablissements,
            'userRole' => $userRole
        ]);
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
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';
        $role = isset($_GET['role']) ? trim($_GET['role']) : '';
        $statut = isset($_GET['statut']) ? trim($_GET['statut']) : '';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        
        // Log pour le débogage
        error_log("FILTRAGE - Type: '$type', Role: '$role', Statut: '$statut', Search: '$search'");
        
        // Récupérer les utilisateurs filtrés selon le type
        if (!empty($type)) {
            $users = $this->getUsersByType($type, $role, $statut, $search);
        } else {
            $users = [];
        }
        
        // Log du nombre de résultats
        error_log("RÉSULTATS TROUVÉS: " . count($users));

        $this->render('pages/users/list_categorized', [
            'users' => $users,
            'userRole' => $userRole
        ]);
    }

    /**
     * Récupérer les utilisateurs filtrés selon le type d'utilisateur
     */
    private function getUsersByType($type, $role = '', $statut = '', $search = ''): array {
        try {
            $pdo = BaseModel::getConnection();
            $authEtabId = $this->getAuthEtablissementId();
            
            // Définir les rôles selon le type
            $rolesByType = [
                'admin' => ['Admin'],
                'personnel' => ['Medecin', 'Infirmier', 'Secretaire'],
                'patients' => ['Patient']
            ];
            
            $allowedRoles = $rolesByType[$type] ?? [];
            
            if (empty($allowedRoles)) {
                return [];
            }
            
            // Construction dynamique de la requête
            $conditions = ["l.role IN ('" . implode("','", $allowedRoles) . "')"];
            $params = [];

            // Restriction multi-établissements
            if ($authEtabId) {
                $conditions[] = "l.id_etablissement = ?";
                $params[] = $authEtabId;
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
            
            // Si c'est du personnel, on peut filtrer par fonction spécifique
            if ($type === 'personnel' && !empty($role)) {
                $conditions[] = "l.role = ?";
                $params[] = $role;
            }
            
            $whereClause = "WHERE " . implode(" AND ", $conditions);
            
            $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.telephone, u.date_naissance, u.adresse, u.date_creation as user_date_creation, l.id_login, l.username, l.role, l.statut, l.date_creation as login_date_creation 
                    FROM utilisateur u 
                    LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                    $whereClause
                    ORDER BY u.nom, u.prenom";
            
            error_log("REQUÊTE SQL TYPE $type: $sql");
            error_log("PARAMÈTRES: " . json_encode($params));
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll() ?: [];
            
            error_log("NOMBRE DE RÉSULTATS TYPE $type: " . count($results));
            
            return $results;
        } catch (\PDOException $e) {
            error_log("ERREUR PDO TYPE $type: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compter les administrateurs ACTIFS pour un hôpital spécifique
     */
    public function getHospitalAdminCount($hospitalId): int {
        try {
            $pdo = BaseModel::getConnection();
            
            // Compter UNIQUEMENT les administrateurs actifs
            $sql = "SELECT COUNT(*) as count 
                    FROM login 
                    WHERE role = 'Admin' 
                    AND id_etablissement = ?
                    AND statut = 'Actif'";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hospitalId]);
            $result = $stmt->fetch();
            
            return $result['count'] ?? 0;
        } catch (\PDOException $e) {
            error_log("ERREUR COMPTAGE ADMIN HÔPITAL $hospitalId: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Compter les utilisateurs par type
     */
    public function getUserCountByType($type): int {
        try {
            $pdo = BaseModel::getConnection();
            
            // Définir les rôles selon le type
            $rolesByType = [
                'admin' => ['Admin'],
                'personnel' => ['Medecin', 'Infirmier', 'Secretaire'],
                'patients' => ['Patient']
            ];
            
            $allowedRoles = $rolesByType[$type] ?? [];
            
            if (empty($allowedRoles)) {
                return 0;
            }
            
            // Pour les admins, compter UNIQUEMENT les administrateurs centraux (sans établissement)
            if ($type === 'admin') {
                $sql = "SELECT COUNT(*) as count 
                        FROM login 
                        WHERE role IN ('" . implode("','", $allowedRoles) . "')
                        AND statut = 'Actif'
                        AND (id_etablissement IS NULL OR id_etablissement = 0)";
            } else {
                // Pour les autres types, compter tous les utilisateurs actifs
                $sql = "SELECT COUNT(*) as count 
                        FROM login 
                        WHERE role IN ('" . implode("','", $allowedRoles) . "')
                        AND statut = 'Actif'";
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            
            return $result['count'] ?? 0;
        } catch (\PDOException $e) {
            error_log("ERREUR COMPTAGE UTILISATEURS TYPE $type: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Récupérer les utilisateurs filtrés selon rôle, statut, email ou username
     */
    private function getFilteredUsers($role, $statut, $search): array {
        try {
            $pdo = BaseModel::getConnection();
            $authEtabId = $this->getAuthEtablissementId();
            
            // Construction dynamique de la requête
            $conditions = [];
            $params = [];

            // Restriction multi-établissements
            if ($authEtabId) {
                $conditions[] = "l.id_etablissement = ?";
                $params[] = $authEtabId;
            }
            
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
            
            $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.telephone, u.date_naissance, u.adresse, u.date_creation as user_date_creation, l.id_login, l.username, l.role, l.statut, l.date_creation as login_date_creation 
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
        $authEtabId = $this->getAuthEtablissementId();
        
        $where = "";
        $params = [];
        if ($authEtabId) {
            $where = " WHERE l.id_etablissement = :etab_id ";
            $params['etab_id'] = $authEtabId;
        }

        $stmt = $pdo->prepare("
            SELECT 
                u.id_utilisateur,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                u.adresse,
                u.date_creation as user_date_creation,
                l.id_login,
                l.username,
                l.role,
                l.statut,
                l.date_creation as login_date_creation
            FROM utilisateur u
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            $where
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute($params);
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
                $this->redirect('/users');
                return;
            }

            // Récupérer les informations de connexion actuelles
            $currentLogin = $this->getLoginInfoById($loginId);
            if (!$currentLogin) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/users');
                return;
            }

            // PROTECTION : Empêcher un utilisateur de bloquer son propre login
            $currentUserId = $_SESSION['user']['id'] ?? null;
            if ($currentLogin['id_login'] == $currentUserId) {
                $_SESSION['error_message'] = 'Vous ne pouvez pas modifier le statut de votre propre compte.';
                $this->redirect('/users');
                return;
            }

            // Déterminer le nouveau statut (bascule entre Actif et Suspendu)
            $newStatus = $currentLogin['statut'] === 'Actif' ? 'Suspendu' : 'Actif';

            try {
                $pdo = BaseModel::getConnection();
                
                // Si on réactive un compte suspendu, forcer le changement de mot de passe
                if ($newStatus === 'Actif' && $currentLogin['statut'] === 'Suspendu') {
                    $stmt = $pdo->prepare("
                        UPDATE login 
                        SET statut = :statut, 
                            premier_connexion = TRUE 
                        WHERE id_login = :id_login
                    ");
                    $stmt->execute([
                        'statut' => $newStatus,
                        'id_login' => $loginId
                    ]);
                    $statusMessage = "activé. L'utilisateur devra changer son mot de passe à la prochaine connexion";
                } else {
                    // Sinon, juste changer le statut
                    $stmt = $pdo->prepare("UPDATE login SET statut = :statut WHERE id_login = :id_login");
                    $stmt->execute([
                        'statut' => $newStatus,
                        'id_login' => $loginId
                    ]);
                    $statusMessage = $newStatus === 'Actif' ? 'activé' : 'suspendu';
                }

                $_SESSION['success_message'] = "Compte $statusMessage avec succès.";
            } catch (\Exception $e) {
                error_log("Erreur lors du changement de statut du compte: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors du changement de statut du compte.';
            }
            
            $this->redirect('/users');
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
            $this->redirect('/users');
            return;
        }

        // Vérifier si l'utilisateur a déjà un compte de connexion
        $loginInfo = $this->getLoginInfoByUserId($userId);
        if ($loginInfo) {
            // L'utilisateur a déjà un compte
            $_SESSION['error_message'] = "Cet utilisateur a déjà un compte de connexion.";
            $this->redirect('/users');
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
                $this->redirect('/users');
                return;
            }

            // Récupérer et valider les données
            $loginData = [
                'username' => trim($_POST['username'] ?? ''),
                'role' => $_POST['role'] ?? 'Patient',
                'etablissement' => $_POST['etablissement'] ?? null,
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
                $this->redirect("/users/$userId/create-login");
                return;
            }

            try {
                // Créer le compte de connexion
                $passwordHash = Security::hashPassword($loginData['password']);
                
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    INSERT INTO login (username, password_hash, role, id_etablissement, statut, id_utilisateur, date_creation)
                    VALUES (:username, :password_hash, :role, :id_etablissement, 'Actif', :id_utilisateur, NOW())
                ");
                $stmt->execute([
                    'username' => $loginData['username'],
                    'password_hash' => $passwordHash,
                    'role' => $loginData['role'],
                    'id_etablissement' => $loginData['etablissement'],
                    'id_utilisateur' => $userId
                ]);

                $_SESSION['success_message'] = 'Compte de connexion créé avec succès.';
                $this->redirect('/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du compte de connexion.';
                $this->redirect("/users/$userId/create-login");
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

        // Vérifier si c'est le propre compte de l'utilisateur
        $currentUserId = $_SESSION['user']['id'] ?? null;
        $isOwnAccount = ($login['id_login'] == $currentUserId);

        $this->render('pages/users/edit_login', [
            'login' => $login,
            'user' => $user,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole,
            'isOwnAccount' => $isOwnAccount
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
                $this->redirect("/users/login/$loginId/edit");
                return;
            }

            // Récupérer les informations de connexion actuelles
            $currentLogin = $this->getLoginInfoById($loginId);
            if (!$currentLogin) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/users');
                return;
            }

            // PROTECTION : Vérifier si c'est le propre compte de l'utilisateur
            $currentUserId = $_SESSION['user']['id'] ?? null;
            $isOwnAccount = ($currentLogin['id_login'] == $currentUserId);

            // Récupérer et valider les données
            $loginData = [
                'username' => trim($_POST['username'] ?? ''),
                'role' => $_POST['role'] ?? $currentLogin['role'],
                'etablissement' => $_POST['etablissement'] ?? $currentLogin['id_etablissement'],
                'statut' => $_POST['statut'] ?? $currentLogin['statut']
            ];

            // PROTECTION : Si c'est son propre compte, empêcher la modification du rôle et de l'établissement
            if ($isOwnAccount) {
                // Forcer les valeurs actuelles pour le rôle et l'établissement
                $loginData['role'] = $currentLogin['role'];
                $loginData['etablissement'] = $currentLogin['id_etablissement'];
                
                // Vérifier si l'utilisateur a tenté de modifier ces champs
                $attemptedRoleChange = isset($_POST['role']) && $_POST['role'] !== $currentLogin['role'];
                $attemptedEtabChange = isset($_POST['etablissement']) && $_POST['etablissement'] != $currentLogin['id_etablissement'];
                
                if ($attemptedRoleChange || $attemptedEtabChange) {
                    $_SESSION['error_message'] = 'Vous ne pouvez pas modifier votre propre rôle ou établissement.';
                    $this->redirect("/users/login/$loginId/edit");
                    return;
                }
            }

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
                    $errors[] = 'L\'utilisateur système doit avoir entre 20 et 70 ans.';
                }
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/users/login/$loginId/edit");
                return;
            }

            try {
                // Mettre à jour le compte de connexion
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    UPDATE login 
                    SET username = :username, role = :role, id_etablissement = :id_etablissement, statut = :statut
                    WHERE id_login = :login_id
                ");
                $stmt->execute([
                    'username' => $loginData['username'],
                    'role' => $loginData['role'],
                    'id_etablissement' => $loginData['etablissement'],
                    'statut' => $loginData['statut'],
                    'login_id' => $loginId
                ]);

                $_SESSION['success_message'] = 'Compte de connexion mis à jour avec succès.';
                $this->redirect('/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la mise à jour du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la mise à jour du compte de connexion.';
                $this->redirect("/users/login/$loginId/edit");
                return;
            }
        } else {
            $this->editLogin($request, $loginId);
        }
    }

    /**
     * Afficher le formulaire de confirmation de réinitialisation de mot de passe
     */
    public function showResetPasswordForm(Request $request, int $loginId): void {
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
            $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
            $this->redirect('/users');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/users/reset_password_confirm', [
            'login' => $login,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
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
                $this->redirect('/users');
                return;
            }

            // Récupérer les informations de connexion
            $login = $this->getLoginInfoById($loginId);
            if (!$login) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/users');
                return;
            }

            try {
                // Générer un nouveau mot de passe aléatoire
                $newPassword = bin2hex(random_bytes(12));
                $passwordHash = Security::hashPassword($newPassword);
                
                // Mettre à jour le mot de passe ET forcer le changement à la prochaine connexion
                $pdo = BaseModel::getConnection();
                $stmt = $pdo->prepare("
                    UPDATE login 
                    SET password_hash = :password_hash,
                        premier_connexion = TRUE
                    WHERE id_login = :login_id
                ");
                $stmt->execute([
                    'password_hash' => $passwordHash,
                    'login_id' => $loginId
                ]);

                // Stocker le nouveau mot de passe en session pour l'afficher
                $_SESSION['new_password'] = $newPassword;
                $_SESSION['user_for_password'] = $login['username'];
                
                $_SESSION['success_message'] = 'Mot de passe réinitialisé avec succès. L\'utilisateur devra le changer à sa prochaine connexion.';
                $this->redirect('/users/password-reset-success');
            } catch (\Exception $e) {
                error_log("Erreur lors de la réinitialisation du mot de passe: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la réinitialisation du mot de passe.';
                $this->redirect('/users');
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
            $this->redirect('/users');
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
                $this->redirect('/users');
                return;
            }

            // Récupérer les informations de connexion avant suppression
            $loginToDelete = $this->getLoginInfoById($loginId);
            if (!$loginToDelete) {
                $_SESSION['error_message'] = 'Compte de connexion non trouvé.';
                $this->redirect('/users');
                return;
            }

            // PROTECTION : Empêcher un utilisateur de supprimer son propre login
            $currentUserId = $_SESSION['user']['id'] ?? null;
            if ($loginToDelete['id_login'] == $currentUserId) {
                $_SESSION['error_message'] = 'Vous ne pouvez pas supprimer votre propre compte.';
                $this->redirect('/users');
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
                $this->redirect('/users');
            } catch (\Exception $e) {
                error_log("Erreur lors de la suppression du compte de connexion: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la suppression du compte de connexion.';
                $this->redirect('/users');
                return;
            }
        }
    }

    /**
     * Afficher le formulaire de création d'un utilisateur
     */
    public function create(Request $request = null): void {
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

        // Récupérer l'ID de l'hôpital (soit via GET, soit via le référent)
        $hospitalId = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : null;
        
        if (!$hospitalId) {
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if (preg_match('#/users/admin/hospital/([0-9]+)#', $referer, $matches)) {
                $hospitalId = (int)$matches[1];
            }
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/users/create', [
            'csrfToken' => $csrfToken,
            'userRole' => $userRole,
            'hospitalId' => $hospitalId
        ]);
    }

    /**
     * Créer un utilisateur
     */
    public function store(Request $request = null): void {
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
            // Récupérer l'ID de l'hôpital si présent
            $hospitalId = isset($_POST['hospital_id']) ? (int)$_POST['hospital_id'] : null;
            $redirectOnError = '/users/create' . ($hospitalId ? '?hospital_id=' . $hospitalId : '');

            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect($redirectOnError);
                return;
            }

            // Récupérer et valider les données
            $userData = [
                'nom' => trim($_POST['nom'] ?? ''),
                'prenom' => trim($_POST['prenom'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'telephone' => '+(509) ' . trim($_POST['telephone'] ?? ''), // Ajouter le préfixe automatiquement
                'date_naissance' => !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null,
                'adresse' => trim($_POST['adresse'] ?? ''),
                'specialisation' => !empty($_POST['specialisation_autre']) ? trim($_POST['specialisation_autre']) : trim($_POST['specialisation'] ?? ''),
                'role' => trim($_POST['role'] ?? '')
            ];

            // Données de connexion (si fournies)
            $password = $_POST['mot_de_passe'] ?? '';
            $confirmPassword = $_POST['confirmation_mot_de_passe'] ?? '';
            $statutCompte = $_POST['statut_compte'] ?? 'Actif';

            // Validation
            $errors = [];
            
            // Validation nom et prénom (lettres, espaces, tirets uniquement)
            if (empty($userData['nom'])) {
                $errors[] = 'Le nom est requis.';
            } elseif (!preg_match('/^[A-Za-zÀ-ÿ\s-]+$/', $userData['nom'])) {
                $errors[] = 'Le nom ne peut contenir que des lettres, espaces et tirets.';
            }
            
            if (empty($userData['prenom'])) {
                $errors[] = 'Le prénom est requis.';
            } elseif (!preg_match('/^[A-Za-zÀ-ÿ\s-]+$/', $userData['prenom'])) {
                $errors[] = 'Le prénom ne peut contenir que des lettres, espaces et tirets.';
            }
            
            if (empty($userData['email'])) {
                $errors[] = 'L\'email est requis.';
            } elseif (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'email n\'est pas valide.';
            }
            
            // Validation du téléphone (+(509) 00 00 0000)
            if (!empty($userData['telephone'])) {
                // Retirer le préfixe pour valider seulement les chiffres
                $phoneDigits = trim(str_replace(['+(509)', ' '], '', $userData['telephone']));
                if (!preg_match('/^\d{8}$/', $phoneDigits)) {
                    $errors[] = 'Le numéro de téléphone doit contenir exactement 8 chiffres.';
                }
            }
            
            // Validation du rôle
            if (empty($userData['role'])) {
                $errors[] = 'La catégorie est requise.';
            } elseif (!in_array($userData['role'], ['Admin', 'Medecin', 'Infirmier', 'Secretaire', 'Patient'])) {
                $errors[] = 'Catégorie invalide.';
            }
            
            // Validation de la spécialisation
            if (empty($userData['specialisation'])) {
                $errors[] = 'La spécialisation/poste est requis.';
            }
            
            // Validation de l'âge pour les utilisateurs administratifs (20-70 ans)
            if (!empty($userData['date_naissance']) && !empty($userData['role']) && $userData['role'] !== 'Patient') {
                $birthDate = new \DateTime($userData['date_naissance']);
                $today = new \DateTime();
                $age = $today->diff($birthDate)->y;
                
                if ($age < 20) {
                    $errors[] = 'L\'utilisateur système doit avoir au moins 20 ans.';
                } elseif ($age > 70) {
                    $errors[] = 'L\'utilisateur système ne peut pas avoir plus de 70 ans.';
                }
            }
            
            // Validation date de naissance obligatoire
            if (empty($userData['date_naissance'])) {
                $errors[] = 'La date de naissance est requise.';
            }

            if ($hospitalId || !empty($password)) {
                if (empty($password)) {
                    $errors[] = 'Le mot de passe est requis pour créer un compte.';
                } elseif (strlen($password) < 8) {
                    $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
                } elseif ($password !== $confirmPassword) {
                    $errors[] = 'Les mots de passe ne correspondent pas.';
                }
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect($redirectOnError);
                return;
            }

            try {
                $pdo = BaseModel::getConnection();
                
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE email = :email");
                $stmt->execute(['email' => $userData['email']]);
                if ($stmt->fetchColumn() > 0) {
                    $_SESSION['error_message'] = 'Cet email est déjà utilisé.';
                    $this->redirect($redirectOnError);
                    return;
                }

                $pdo->beginTransaction();

                // 1. Créer l'utilisateur
                $stmt = $pdo->prepare("INSERT INTO utilisateur (nom, prenom, email, telephone, date_naissance, adresse, specialisation, date_creation) VALUES (:nom, :prenom, :email, :telephone, :date_naissance, :adresse, :specialisation, NOW())");
                $stmt->execute([
                    'nom' => $userData['nom'],
                    'prenom' => $userData['prenom'],
                    'email' => $userData['email'],
                    'telephone' => $userData['telephone'],
                    'date_naissance' => $userData['date_naissance'],
                    'adresse' => $userData['adresse'],
                    'specialisation' => $userData['specialisation']
                ]);

                $userId = $pdo->lastInsertId();
                
                // 2. Créer le compte de connexion si password est présent
                if (!empty($password)) {
                    // Générer un username (prenom.nom + ID)
                    $username = strtolower(
                        preg_replace('/[^a-z0-9]/i', '', $userData['prenom']) . '.' . 
                        preg_replace('/[^a-z0-9]/i', '', $userData['nom'])
                    );
                    
                    // Assurer l'unicité du username
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login WHERE username = :username");
                    $stmt->execute(['username' => $username]);
                    if ($stmt->fetchColumn() > 0) {
                        $username .= $userId; // Ajouter l'ID si le username existe déjà
                    }
                    
                    $passwordHash = Security::hashPassword($password);
                    $role = $userData['role']; // Utiliser le rôle sélectionné dans le formulaire
                    
                    // Déterminer l'établissement
                    $idEtablissement = null;
                    if ($hospitalId) {
                        $idEtablissement = $hospitalId;
                    } elseif (isset($_SESSION['user']['id_etablissement'])) {
                        $idEtablissement = $_SESSION['user']['id_etablissement'];
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO login (username, password_hash, role, id_etablissement, statut, id_utilisateur, premier_connexion, date_creation) 
                        VALUES (:username, :password_hash, :role, :id_etablissement, :statut, :id_utilisateur, TRUE, NOW())
                    ");
                    $stmt->execute([
                        'username' => $username,
                        'password_hash' => $passwordHash,
                        'role' => $role,
                        'id_etablissement' => $idEtablissement,
                        'statut' => $statutCompte,
                        'id_utilisateur' => $userId
                    ]);
                    
                    $pdo->commit();
                    
                    $_SESSION['success_message'] = "Utilisateur créé avec succès. Identifiant: <strong>$username</strong> - Mot de passe communiqué.";
                    
                    if ($hospitalId) {
                        $this->redirect('/users/admin/hospital/' . $hospitalId);
                    } else {
                        $this->redirect('/users');
                    }
                } else {
                    $pdo->commit();
                    $_SESSION['success_message'] = 'Utilisateur créé avec succès (sans compte de connexion).';
                    $this->redirect('/users');
                }
            } catch (\Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log("Erreur lors de la création de l'utilisateur: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création de l\'utilisateur : ' . $e->getMessage();
                $this->redirect($redirectOnError);
                return;
            }
        } else {
            $this->create($request);
        }
    }
    
    /**
     * API : Rechercher des utilisateurs par nom/prénom/email
     */
    public function searchApi(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->json(['success' => false, 'message' => 'Non authentifié'], 401);
            return;
        }
        
        $query = isset($_GET['q']) ? trim($_GET['q']) : '';
        
        if (empty($query) || strlen($query) < 2) {
            $this->json(['success' => false, 'message' => 'Requête trop courte'], 400);
            return;
        }
        
        try {
            $pdo = BaseModel::getConnection();
            $searchTerm = '%' . $query . '%';
            
            // Rechercher uniquement les utilisateurs qui N'ONT PAS encore de fiche personnel
            $sql = "SELECT u.id_utilisateur as id, u.nom, u.prenom, u.email, u.telephone
                    FROM utilisateur u
                    LEFT JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                    WHERE p.id_personnel IS NULL
                    AND (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search)
                    ORDER BY u.nom, u.prenom
                    LIMIT 20";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':search' => $searchTerm]);
            $users = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            
            $this->json(['success' => true, 'users' => $users]);
        } catch (\Exception $e) {
            error_log("Erreur recherche utilisateurs: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Erreur serveur'], 500);
        }
    }
}