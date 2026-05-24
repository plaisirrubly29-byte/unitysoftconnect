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
    public function index(Request $request = null, int $etablissementId = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions
        $userRole = $_SESSION['user']['role'];
        $userEtabId = $this->getAuthEtablissementId();
        
        // Priorité à l'ID passé dans l'URL, puis au paramètre GET
        $selectedEtabParam = $etablissementId ?: (isset($_GET['etablissement']) ? $_GET['etablissement'] : null);
        $isCentral = ($selectedEtabParam === 'central' || $selectedEtabParam === '0' || $selectedEtabParam === 0);
        $selectedEtabId = $isCentral ? 0 : ($selectedEtabParam ? (int)$selectedEtabParam : null);

        // Restriction multi-établissements : si l'utilisateur est lié à un établissement, 
        // il ne peut voir que celui-ci, même s'il est Admin.
        if ($userEtabId) {
            $selectedEtabId = $userEtabId;
            $isCentral = false;
            
            // Si l'utilisateur essaie d'accéder à la liste globale ou à un autre établissement,
            // on le redirige vers sa version filtrée
            if ($etablissementId === null && !isset($_GET['etablissement'])) {
                $this->redirect('/hopital/' . $userEtabId . '/personnel');
                return;
            }
        } elseif ($userRole !== 'Admin') {
            // Cas rare: non-admin sans établissement lié
            $selectedEtabId = null;
            $isCentral = true;
        }

        // Si c'est un Admin sans sélection explicite et sans établissement lié (Admin Central)
        if ($userRole === 'Admin' && $selectedEtabParam === null && !$userEtabId) {
            $this->redirect('/personnel/selection');
            return;
        }

        // Utiliser l'établissement lié si rien n'est sélectionné
        if ($selectedEtabParam === null && $selectedEtabId === null) {
            $selectedEtabId = $userEtabId;
            $isCentral = (!$userEtabId);
        }

        if ($isCentral) {
            $personnel = $this->personnelModel->getCentralPersonnel();
            $currentEtablissement = ['id_etablissement' => 0, 'nom' => 'Administration Centrale'];
        } elseif ($selectedEtabId) {
            $personnel = $this->personnelModel->getPersonnelByEtablissement($selectedEtabId);
            $currentEtablissement = $this->personnelModel->getEtablissementById($selectedEtabId);
        } else {
            $personnel = $this->personnelModel->getAllPersonnel();
            $currentEtablissement = null;
        }

        // Récupérer les statistiques filtrées
        $statsEtabId = ($userEtabId !== null) ? $userEtabId : $selectedEtabId;
        $stats = $this->personnelModel->getPersonnelStats($statsEtabId);
        $etablissementStats = $this->personnelModel->getPersonnelStatsByEtablissement($statsEtabId);
        
        // Filtrer les établissements pour les admins locaux
        if ($userEtabId) {
            $etablissements = array_filter($this->personnelModel->getAllEtablissements(), function($e) use ($userEtabId) {
                return (int)$e['id_etablissement'] === (int)$userEtabId;
            });
        } else {
            $etablissements = $this->personnelModel->getAllEtablissements();
        }

        // Déterminer si l'interface doit être restreinte (Admin local)
        $isLocalAdmin = $this->isLocalAdmin();
        
        // Si l'utilisateur est un admin local, on force l'établissement de sa session
        if ($userEtabId) {
            $selectedEtabId = $userEtabId;
            $isCentral = false;
            $isLocalAdmin = true; // Forcer à true si id_etablissement est présent
        }
        
        // Si on arrive via une route spécifique d'hôpital (/hopital/X/personnel)
        // et que l'utilisateur n'a pas d'établissement globalement assigné (session stale),
        // on peut considérer qu'il agit en tant qu'admin local pour cet établissement
        // si on veut être souple, mais il vaut mieux corriger la session.
        
        $this->render('pages/personnel/list', [
            'personnel' => $personnel,
            'stats' => $stats,
            'etablissements' => $etablissements,
            'etablissementStats' => $etablissementStats,
            'userRole' => $userRole,
            'selectedEtablissement' => $currentEtablissement,
            'isLocalAdmin' => $isLocalAdmin
        ]);
    }

    /**
     * Interface de sélection d'établissement pour la gestion du personnel
     */
    public function selection(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions
        $userRole = $_SESSION['user']['role'];
        if ($userRole !== 'Admin') {
            $this->redirect('/dashboard');
            return;
        }

        // Restriction multi-établissements : si l'utilisateur est lié à un établissement,
        // il est renvoyé directement vers la liste de son établissement.
        $userEtabId = $this->getAuthEtablissementId();
        if ($userEtabId) {
            $this->redirect('/personnel?etablissement=' . $userEtabId);
            return;
        }

        // Récupérer les établissements
        $etablissements = $this->personnelModel->getAllEtablissements();
        
        // Ajouter les statistiques pour chaque établissement
        foreach ($etablissements as &$etab) {
            $etab['personnel_count'] = $this->personnelModel->getHospitalPersonnelCount($etab['id_etablissement']);
        }
        
        // Récupérer le nombre de personnel central
        $centralPersonnelCount = $this->personnelModel->getCentralPersonnelCount();
        
        $this->render('pages/personnel/selection', [
            'etablissements' => $etablissements,
            'centralPersonnelCount' => $centralPersonnelCount,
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

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $person['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Ce membre du personnel appartient à un autre établissement.';
            $this->redirect('/personnel');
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

        // Récupérer l'ID de l'établissement pré-sélectionné
        $authEtabId = $this->getAuthEtablissementId();
        $selectedEtabParam = isset($_GET['etablissement']) ? $_GET['etablissement'] : null;
        $selectedEtabId = ($selectedEtabParam === 'central') ? 0 : ($selectedEtabParam ? (int)$selectedEtabParam : null);

        // Restriction multi-établissements
        if ($authEtabId) {
            $selectedEtabId = $authEtabId;
        }
        
        // Récupérer le nom de l'établissement si admin local
        $etablissementNom = null;
        $batiments = [];
        if ($selectedEtabId > 0) {
            $etabData = $this->personnelModel->getEtablissementById($selectedEtabId);
            $etablissementNom = $etabData['nom'] ?? null;
            
            // Récupérer les bâtiments de cet établissement
            $pdo = BaseModel::getConnection();
            $stmt = $pdo->prepare("SELECT idBatiment, nomBatiment FROM batiments WHERE idEtablissement = :etab_id ORDER BY nomBatiment");
            $stmt->execute([':etab_id' => $selectedEtabId]);
            $batiments = $stmt->fetchAll() ?: [];
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();
        
        // Récupérer les établissements
        $etablissements = $this->personnelModel->getAllEtablissements();

        // Récupérer tous les utilisateurs pour la sélection
        $pdo = BaseModel::getConnection();
        $stmt = $pdo->query("
            SELECT u.id_utilisateur, u.nom, u.prenom, u.email 
            FROM utilisateur u 
            WHERE u.id_utilisateur NOT IN (SELECT id_utilisateur FROM personnel)
            ORDER BY u.nom, u.prenom
        ");
        $availableUsers = $stmt->fetchAll() ?: [];

        // Listes pour les sélections
        $categories = [
            'Médical', 
            'Paramédical', 
            'Administratif', 
            'Technique', 
            'Logistique',
            'Autre'
        ];

        $fonctions = [
            'Médecin',
            'Infirmier',
            'Aide-soignant',
            'Sage-femme',
            'Pharmacien',
            'Laborantin',
            'Radiologue',
            'Secrétaire médicale',
            'Comptable',
            "Agent d'entretien",
            'Chauffeur',
            "Agent de sécurité",
            'Directeur',
            'Administrateur',
            'Autre'
        ];

        $this->render('pages/personnel/create', [
            'csrfToken' => $csrfToken,
            'etablissements' => $etablissements,
            'availableUsers' => $availableUsers,
            'userRole' => $userRole,
            'selectedEtabId' => $selectedEtabId,
            'etablissementNom' => $etablissementNom,
            'batiments' => $batiments,
            'categories' => $categories,
            'fonctions' => $fonctions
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
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect('/personnel/create');
                return;
            }
            
            // Déterminer le mode (existant ou nouveau)
            $mode = $_POST['mode'] ?? 'existant';
            
            // Récupérer les données communes
            $idEtablissement = (int)($_POST['id_etablissement'] ?? 0);
            $fonction = trim($_POST['fonction'] ?? '');
            $categorie = trim($_POST['categorie'] ?? '');
            $idBatiment = !empty($_POST['id_batiment']) ? (int)$_POST['id_batiment'] : null;
            
            // Si "Autre" est sélectionné, utiliser la fonction personnalisée
            $autreFonction = trim($_POST['autre_fonction'] ?? '');
            if ($fonction === 'Autre' && !empty($autreFonction)) {
                $fonction = $autreFonction;
            }

            // Restriction multi-établissements
            $authEtabId = $this->getAuthEtablissementId();
            if ($authEtabId) {
                $idEtablissement = $authEtabId;
            }
            
            try {
                $pdo = BaseModel::getConnection();
                $pdo->beginTransaction();
                
                $idUtilisateur = 0;
                
                // MODE NOUVEAU : Créer un nouvel utilisateur complet
                if ($mode === 'nouveau') {
                    // Récupérer les données de l'utilisateur
                    $nom = trim($_POST['nom'] ?? '');
                    $prenom = trim($_POST['prenom'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $telephone = trim($_POST['telephone'] ?? '');
                    $dateNaissance = $_POST['date_naissance'] ?? '';
                    $sexe = $_POST['sexe'] ?? '';
                    $adresse = trim($_POST['adresse'] ?? '');
                    $username = trim($_POST['username'] ?? '');
                    $role = trim($_POST['role'] ?? '');
                    
                    // Validation du mode nouveau
                    $errors = [];
                    if (empty($nom)) $errors[] = 'Le nom est requis.';
                    if (empty($prenom)) $errors[] = 'Le prénom est requis.';
                    if (empty($email)) $errors[] = 'L\'email est requis.';
                    if (empty($telephone)) $errors[] = 'Le téléphone est requis.';
                    if (empty($dateNaissance)) $errors[] = 'La date de naissance est requise.';
                    if (empty($sexe)) $errors[] = 'Le sexe est requis.';
                    if (empty($username)) $errors[] = 'Le nom d\'utilisateur est requis.';
                    if (empty($role)) $errors[] = 'Le rôle est requis.';
                    if (empty($fonction)) $errors[] = 'La fonction est requise.';
                    if (empty($categorie)) $errors[] = 'La catégorie est requise.';
                    
                    if (!empty($errors)) {
                        $pdo->rollBack();
                        $_SESSION['error_message'] = implode(' ', $errors);
                        $this->redirect('/personnel/create' . ($idEtablissement > 0 ? '?etablissement=' . $idEtablissement : ''));
                        return;
                    }
                    
                    // Vérifier si l'email existe déjà
                    $stmtCheck = $pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = :email");
                    $stmtCheck->execute([':email' => $email]);
                    if ($stmtCheck->fetch()) {
                        $pdo->rollBack();
                        $_SESSION['error_message'] = 'Un utilisateur avec cet email existe déjà.';
                        $this->redirect('/personnel/create' . ($idEtablissement > 0 ? '?etablissement=' . $idEtablissement : ''));
                        return;
                    }
                    
                    // Vérifier si le username existe déjà
                    $stmtCheckLogin = $pdo->prepare("SELECT id_login FROM login WHERE username = :username");
                    $stmtCheckLogin->execute([':username' => $username]);
                    if ($stmtCheckLogin->fetch()) {
                        $pdo->rollBack();
                        $_SESSION['error_message'] = 'Ce nom d\'utilisateur existe déjà.';
                        $this->redirect('/personnel/create' . ($idEtablissement > 0 ? '?etablissement=' . $idEtablissement : ''));
                        return;
                    }
                    
                    // 1. Créer l'utilisateur dans la table utilisateur
                    $stmtUser = $pdo->prepare("
                        INSERT INTO utilisateur (nom, prenom, email, telephone, date_naissance, sexe, adresse, date_creation)
                        VALUES (:nom, :prenom, :email, :telephone, :date_naissance, :sexe, :adresse, NOW())
                    ");
                    $stmtUser->execute([
                        ':nom' => $nom,
                        ':prenom' => $prenom,
                        ':email' => $email,
                        ':telephone' => $telephone,
                        ':date_naissance' => $dateNaissance,
                        ':sexe' => $sexe,
                        ':adresse' => $adresse
                    ]);
                    $idUtilisateur = (int)$pdo->lastInsertId();
                    
                    // 2. Créer le compte login
                    $defaultPassword = password_hash('Hospinet@2025', PASSWORD_DEFAULT);
                    $stmtLogin = $pdo->prepare("
                        INSERT INTO login (id_utilisateur, username, password_hash, role, statut, id_etablissement, premier_connexion, date_creation)
                        VALUES (:id_utilisateur, :username, :password_hash, :role, 'Actif', :id_etablissement, 1, NOW())
                    ");
                    $finalEtabId = $idEtablissement > 0 ? $idEtablissement : null;
                    $stmtLogin->execute([
                        ':id_utilisateur' => $idUtilisateur,
                        ':username' => $username,
                        ':password_hash' => $defaultPassword,
                        ':role' => $role,
                        ':id_etablissement' => $finalEtabId
                    ]);
                    
                } else {
                    // MODE EXISTANT : Utiliser un utilisateur existant
                    $idUtilisateur = (int)($_POST['id_utilisateur'] ?? 0);
                    
                    // Validation du mode existant
                    $errors = [];
                    if ($idUtilisateur <= 0) $errors[] = 'L\'utilisateur est requis.';
                    if (empty($fonction)) $errors[] = 'La fonction est requise.';
                    if (empty($categorie)) $errors[] = 'La catégorie est requise.';
                    
                    if (!empty($errors)) {
                        $pdo->rollBack();
                        $_SESSION['error_message'] = implode(' ', $errors);
                        $this->redirect('/personnel/create' . ($idEtablissement > 0 ? '?etablissement=' . $idEtablissement : ''));
                        return;
                    }
                    
                    // Mettre à jour l'établissement dans la table login pour cet utilisateur
                    $finalEtabId = $idEtablissement > 0 ? $idEtablissement : null;
                    $stmtLogin = $pdo->prepare("
                        UPDATE login 
                        SET id_etablissement = :id_etablissement 
                        WHERE id_utilisateur = :id_utilisateur
                    ");
                    $stmtLogin->execute([
                        ':id_etablissement' => $finalEtabId,
                        ':id_utilisateur' => $idUtilisateur
                    ]);
                }
                
                // 3. Insérer dans la table personnel (commun aux deux modes)
                $stmt = $pdo->prepare("
                    INSERT INTO personnel (id_utilisateur, id_etablissement, fonction, categorie, id_batiment, date_creation)
                    VALUES (:id_utilisateur, :id_etablissement, :fonction, :categorie, :id_batiment, NOW())
                ");
                
                $finalEtabId = $idEtablissement > 0 ? $idEtablissement : null;
                
                $stmt->execute([
                    ':id_utilisateur' => $idUtilisateur,
                    ':id_etablissement' => $finalEtabId,
                    ':fonction' => $fonction,
                    ':categorie' => $categorie,
                    ':id_batiment' => $idBatiment
                ]);

                $pdo->commit();

                $message = ($mode === 'nouveau') 
                    ? 'Utilisateur créé et affecté comme personnel avec succès. Mot de passe par défaut : Hospinet@2025' 
                    : 'Personnel enregistré et affecté avec succès.';
                $_SESSION['success_message'] = $message;
                
                $redirectUrl = '/personnel';
                if ($idEtablissement > 0) {
                    $redirectUrl .= '?etablissement=' . $idEtablissement;
                } else {
                    $redirectUrl .= '?etablissement=central';
                }
                
                $this->redirect($redirectUrl);
            } catch (\Exception $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("Erreur lors de l'enregistrement du personnel: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de l\'enregistrement du personnel. ' . $e->getMessage();
                $this->redirect('/personnel/create' . ($idEtablissement > 0 ? '?etablissement=' . $idEtablissement : ''));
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

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $person['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Ce membre du personnel appartient à un autre établissement.';
            $this->redirect('/personnel');
            return;
        }

        // Récupérer les établissements
        $etablissements = $this->personnelModel->getAllEtablissements();

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        // Listes pour les sélections
        $categories = ['Médical', 'Paramédical', 'Administratif', 'Technique', 'Logistique', 'Autre'];
        $fonctions = ['Médecin', 'Infirmier', 'Aide-soignant', 'Sage-femme', 'Pharmacien', 'Laborantin', 'Radiologue', 'Secrétaire médicale', 'Comptable', "Agent d'entretien", 'Chauffeur', "Agent de sécurité", 'Directeur', 'Administrateur', 'Autre'];

        $this->render('pages/personnel/edit', [
            'person' => $person,
            'etablissements' => $etablissements,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole,
            'categories' => $categories,
            'fonctions' => $fonctions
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
                'categorie' => trim($_POST['categorie'] ?? ''),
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
                    $this->redirect('/hospinet/personnel');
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
                $this->redirect('/hospinet/personnel');
                return;
            }

            try {
                // Restriction multi-établissements
                $person = $this->personnelModel->getPersonnelById($id);
                $authEtabId = $this->getAuthEtablissementId();
                if ($authEtabId && $person['id_etablissement'] != $authEtabId) {
                    $_SESSION['error_message'] = 'Accès refusé. Vous ne pouvez pas supprimer ce membre du personnel.';
                    $this->redirect('/personnel');
                    return;
                }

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
            
            $this->redirect('/hospinet/personnel');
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
                $this->redirect('/hospinet/personnel');
                return;
            }

            $statut = $_POST['statut'] ?? 'Actif';

            try {
                // Restriction multi-établissements
                $person = $this->personnelModel->getPersonnelById($id);
                $authEtabId = $this->getAuthEtablissementId();
                if ($authEtabId && $person['id_etablissement'] != $authEtabId) {
                    $_SESSION['error_message'] = 'Accès refusé. Vous ne pouvez pas changer le statut de ce membre du personnel.';
                    $this->redirect('/personnel');
                    return;
                }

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
            
            $this->redirect('/hospinet/personnel');
        }
    }
    
    /**
     * API : Rechercher du personnel par nom/prénom pour un établissement
     */
    public function searchApi(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->json(['success' => false, 'message' => 'Non authentifié'], 401);
            return;
        }
        
        $etablissementId = isset($_GET['etablissement_id']) ? (int)$_GET['etablissement_id'] : null;
        $query = isset($_GET['q']) ? trim($_GET['q']) : '';
        
        if (!$etablissementId || empty($query)) {
            $this->json(['success' => false, 'message' => 'Paramètres manquants'], 400);
            return;
        }
        
        try {
            $personnel = $this->personnelModel->searchPersonnelByEtablissement($etablissementId, $query);
            $this->json(['success' => true, 'personnel' => $personnel]);
        } catch (\Exception $e) {
            error_log("Erreur recherche personnel: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Erreur serveur'], 500);
        }
    }
}