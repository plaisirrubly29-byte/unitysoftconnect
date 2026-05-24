<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\PersonnelModel;
use App\Models\UserModel;
use App\Models\BaseModel;
use App\Core\Security;

class PersonnelController extends BaseController {
    protected $personnelModel;
    protected $userModel;

    public function __construct() {
        $this->personnelModel = new PersonnelModel();
        $this->userModel = new UserModel();
    }

    /**
     * Obtenir l'établissement de l'utilisateur connecté
     */
    private function getUserEtablissementId(): ?int {
        return $_SESSION['user']['id_etablissement'] ?? null;
    }

    /**
     * Afficher la liste du personnel
     */
    public function index(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin et Directeur peuvent accéder)
        $userRole = $_SESSION['user']['role'];
        if (!in_array($userRole, ['Admin', 'Directeur'])) {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer les membres du personnel
        if ($userRole === 'Directeur') {
            // Les directeurs ne voient que le personnel de leur établissement
            $etablissementId = $this->getUserEtablissementId();
            if ($etablissementId) {
                $personnel = $this->getPersonnelByEtablissement($etablissementId);
            } else {
                $personnel = [];
            }
        } else {
            // Les admins voient tout le personnel
            $personnel = $this->personnelModel->getAllPersonnel();
        }

        $stats = $this->personnelModel->getPersonnelStats();
        $etablissements = $this->personnelModel->getAllEtablissements();
        $etablissementStats = $this->personnelModel->getPersonnelStatsByEtablissement();

        $this->render('pages/personnel/list', [
            'personnel' => $personnel,
            'stats' => $stats,
            'etablissements' => $etablissements,
            'etablissementStats' => $etablissementStats,
            'userRole' => $userRole
        ]);
    }

    /**
     * Obtenir le personnel d'un établissement spécifique
     */
    private function getPersonnelByEtablissement(int $etablissementId): array {
        $pdo = BaseModel::getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.date_naissance,
                l.username,
                l.role,
                l.statut,
                l.id_etablissement,
                m.specialite,
                e.nom as etablissement_nom
            FROM personnel p
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur
            LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
            LEFT JOIN medecin m ON p.id_personnel = m.id_personnel
            LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
            WHERE l.id_etablissement = :etablissement_id
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute(['etablissement_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Afficher les détails d'un membre du personnel
     */
    public function show(Request $request, int $id): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions
        $userRole = $_SESSION['user']['role'];
        if (!in_array($userRole, ['Admin', 'Directeur'])) {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer les détails du personnel
        $person = $this->personnelModel->getPersonnelById($id);
        
        if (!$person) {
            // Personnel non trouvé
            http_response_code(404);
            echo "Personnel non trouvé";
            return;
        }

        $this->render('pages/personnel/show', [
            'person' => $person,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher le formulaire de création d'un nouveau membre du personnel
     */
    public function create(Request $request = null): void {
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

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();
        
        // Récupérer les établissements
        $etablissements = $this->personnelModel->getAllEtablissements();

        $this->render('pages/personnel/create', [
            'csrfToken' => $csrfToken,
            'etablissements' => $etablissements,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer un nouveau membre du personnel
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
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $this->render('pages/personnel/create', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.',
                    'csrfToken' => Security::generateCsrfToken()
                ]);
                return;
            }

            // Récupérer et valider les données
            $userData = [
                'nom' => trim($_POST['nom'] ?? ''),
                'prenom' => trim($_POST['prenom'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'date_naissance' => $_POST['date_naissance'] ?? '',
                'adresse' => trim($_POST['adresse'] ?? ''),
                'sexe' => $_POST['sexe'] ?? 'Autre'
            ];

            $loginData = [
                'username' => trim($_POST['username'] ?? ''),
                'role' => $_POST['role'] ?? 'Infirmier',
                'password' => $_POST['password'] ?? '',
                'id_etablissement' => $_POST['id_etablissement'] ?? null
            ];

            $personnelData = [
                'fonction' => trim($_POST['fonction'] ?? ''),
                'departement' => trim($_POST['departement'] ?? '')
            ];

            // Validation simple
            $errors = [];
            if (empty($userData['nom'])) $errors[] = 'Le nom est requis.';
            if (empty($userData['prenom'])) $errors[] = 'Le prénom est requis.';
            if (empty($userData['email']) || !filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Un email valide est requis.';
            if (!empty($userData['telephone']) && !Security::validatePhoneNumber($userData['telephone'])) $errors[] = 'Le numéro de téléphone doit contenir entre 8 et 11 chiffres. Si 11 chiffres, il doit commencer par 509 suivi de 31-39, 40-49, 55 ou 56.';
            if (!Security::validateAge($userData['date_naissance'], $loginData['role'])) $errors[] = 'L\'employé doit avoir 21 ans ou moins.';
            if (empty($loginData['username'])) $errors[] = 'Le nom d\'utilisateur est requis.';
            if (empty($loginData['password']) || strlen($loginData['password']) < 8) $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';

            if (!empty($errors)) {
                $this->render('pages/personnel/create', [
                    'error' => implode(' ', $errors),
                    'csrfToken' => Security::generateCsrfToken(),
                    'formData' => array_merge($userData, $loginData, $personnelData)
                ]);
                return;
            }

            try {
                // Créer l'utilisateur dans la base de données
                $pdo = BaseModel::getConnection();
                $pdo->beginTransaction();

                // Insérer dans la table utilisateur
                $userStmt = $pdo->prepare("
                    INSERT INTO utilisateur (nom, prenom, email, telephone, date_naissance, adresse, sexe, date_creation)
                    VALUES (:nom, :prenom, :email, :telephone, :date_naissance, :adresse, :sexe, NOW())
                ");
                $userStmt->execute($userData);
                $idUtilisateur = $pdo->lastInsertId();

                // Insérer dans la table login
                $loginData['password_hash'] = Security::hashPassword($loginData['password']);
                $loginData['id_utilisateur'] = $idUtilisateur;
                $loginData['statut'] = 'Actif';
                
                $loginStmt = $pdo->prepare("
                    INSERT INTO login (username, password_hash, role, statut, id_utilisateur, date_creation)
                    VALUES (:username, :password_hash, :role, :statut, :id_utilisateur, NOW())
                ");
                $loginStmt->execute($loginData);

                // Insérer dans la table personnel
                $personnelData['id_utilisateur'] = $idUtilisateur;
                
                $persStmt = $pdo->prepare("
                    INSERT INTO personnel (id_utilisateur, fonction, departement, date_creation)
                    VALUES (:id_utilisateur, :fonction, :departement, NOW())
                ");
                $persStmt->execute($personnelData);

                // Si c'est un médecin, insérer dans la table medecin
                if ($loginData['role'] === 'Medecin') {
                    $medecinData = [
                        'id_personnel' => $pdo->lastInsertId(),
                        'specialite' => trim($_POST['specialite'] ?? 'Généraliste')
                    ];
                    
                    $medStmt = $pdo->prepare("
                        INSERT INTO medecin (id_personnel, specialite)
                        VALUES (:id_personnel, :specialite)
                    ");
                    $medStmt->execute($medecinData);
                }

                $pdo->commit();

                // Rediriger avec un message de succès
                $_SESSION['success_message'] = 'Personnel créé avec succès.';
                $this->redirect('/dashboard/Hospinet/personnel');
            } catch (\Exception $e) {
                $pdo->rollBack();
                error_log("Erreur lors de la création du personnel: " . $e->getMessage());
                
                $this->render('pages/personnel/create', [
                    'error' => 'Erreur lors de la création du personnel. Veuillez réessayer.',
                    'csrfToken' => Security::generateCsrfToken(),
                    'formData' => array_merge($userData, $loginData, $personnelData)
                ]);
                return;
            }
        } else {
            $this->create();
        }
    }

    /**
     * Afficher le formulaire d'édition d'un membre du personnel
     */
    public function edit(Request $request, int $id): void {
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

        // Récupérer les détails du personnel
        $person = $this->personnelModel->getPersonnelById($id);
        
        if (!$person) {
            // Personnel non trouvé
            http_response_code(404);
            echo "Personnel non trouvé";
            return;
        }

        // Récupérer les établissements
        $etablissements = $this->personnelModel->getAllEtablissements();

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/personnel/edit', [
            'person' => $person,
            'etablissements' => $etablissements,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Mettre à jour un membre du personnel
     */
    public function update(Request $request, int $id): void {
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
                $this->render('pages/personnel/edit', [
                    'error' => 'Erreur de sécurité. Veuillez réessayer.',
                    'csrfToken' => Security::generateCsrfToken(),
                    'person' => ['id_personnel' => $id]
                ]);
                return;
            }

            // Récupérer et valider les données
            $userData = [
                'nom' => trim($_POST['nom'] ?? ''),
                'prenom' => trim($_POST['prenom'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'date_naissance' => $_POST['date_naissance'] ?? '',
                'adresse' => trim($_POST['adresse'] ?? ''),
                'sexe' => $_POST['sexe'] ?? 'Autre'
            ];

            $loginData = [
                'role' => $_POST['role'] ?? 'Infirmier',
                'id_etablissement' => $_POST['id_etablissement'] ?? null
            ];

            $personnelData = [
                'fonction' => trim($_POST['fonction'] ?? ''),
                'departement' => trim($_POST['departement'] ?? '')
            ];

            // Validation simple
            $errors = [];
            if (empty($userData['nom'])) $errors[] = 'Le nom est requis.';
            if (empty($userData['prenom'])) $errors[] = 'Le prénom est requis.';
            if (empty($userData['email']) || !filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Un email valide est requis.';

            if (!empty($errors)) {
                $this->render('pages/personnel/edit', [
                    'error' => implode(' ', $errors),
                    'csrfToken' => Security::generateCsrfToken(),
                    'person' => array_merge(['id_personnel' => $id], $userData, $loginData, $personnelData)
                ]);
                return;
            }

            try {
                // Mettre à jour les informations
                $updateData = [
                    'utilisateur' => $userData,
                    'login' => $loginData,
                    'personnel' => $personnelData
                ];

                $result = $this->personnelModel->updatePersonnel($id, $updateData);

                if ($result) {
                    // Rediriger avec un message de succès
                    $_SESSION['success_message'] = 'Personnel mis à jour avec succès.';
                    $this->redirect('/dashboard/Hospinet/personnel');
                } else {
                    throw new \Exception("Échec de la mise à jour");
                }
            } catch (\Exception $e) {
                error_log("Erreur lors de la mise à jour du personnel: " . $e->getMessage());
                
                $this->render('pages/personnel/edit', [
                    'error' => 'Erreur lors de la mise à jour du personnel. Veuillez réessayer.',
                    'csrfToken' => Security::generateCsrfToken(),
                    'person' => array_merge(['id_personnel' => $id], $userData, $loginData, $personnelData)
                ]);
                return;
            }
        } else {
            $this->edit($request, $id);
        }
    }

    /**
     * Supprimer un membre du personnel
     */
    public function destroy(Request $request, int $id): void {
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
                $this->redirect('/dashboard/Hospinet/personnel');
                return;
            }

            try {
                // Mettre à jour le statut à "Supprimé" au lieu de supprimer physiquement
                $result = $this->personnelModel->updateStatus($id, 'Supprimé');
                
                if ($result) {
                    $_SESSION['success_message'] = 'Personnel supprimé avec succès.';
                } else {
                    $_SESSION['error_message'] = 'Erreur lors de la suppression du personnel.';
                }
            } catch (\Exception $e) {
                error_log("Erreur lors de la suppression du personnel: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la suppression du personnel.';
            }
            
            $this->redirect('/dashboard/Hospinet/personnel');
        }
    }

    /**
     * Changer le statut d'un membre du personnel
     */
    public function changeStatus(Request $request, int $id): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin et Directeur)
        $userRole = $_SESSION['user']['role'];
        if (!in_array($userRole, ['Admin', 'Directeur'])) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité.';
                $this->redirect('/dashboard/Hospinet/personnel');
                return;
            }

            $statut = $_POST['statut'] ?? 'Actif';

            try {
                $result = $this->personnelModel->updateStatus($id, $statut);
                
                if ($result) {
                    $_SESSION['success_message'] = 'Statut mis à jour avec succès.';
                } else {
                    $_SESSION['error_message'] = 'Erreur lors de la mise à jour du statut.';
                }
            } catch (\Exception $e) {
                error_log("Erreur lors de la mise à jour du statut: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la mise à jour du statut.';
            }
            
            $this->redirect('/dashboard/Hospinet/personnel');
        }
    }
}