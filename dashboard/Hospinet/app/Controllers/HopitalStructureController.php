<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\EtablissementModel;
use App\Models\InfrastructureModel;
use App\Models\ServiceMedicalModel;
use App\Models\PersonnelHospitalierModel;
use App\Core\Security;

class HopitalStructureController extends BaseController {
    protected $etablissementModel;
    protected $infrastructureModel;
    protected $serviceMedicalModel;
    protected $personnelHospitalierModel;

    public function __construct() {
        $this->etablissementModel = new EtablissementModel();
        $this->infrastructureModel = new InfrastructureModel();
        $this->serviceMedicalModel = new ServiceMedicalModel();
        $this->personnelHospitalierModel = new PersonnelHospitalierModel();
    }

    /**
     * Afficher la structure d'un hôpital
     */
    public function showStructure(Request $request, int $id): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $_SESSION['error_message'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'avez pas les permissions nécessaires.';
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer l'établissement
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $id) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        $etablissement = $this->etablissementModel->findById($id);
        
        if (!$etablissement) {
            // Établissement non trouvé
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Récupérer les infrastructures
        $infrastructures = $this->infrastructureModel->findByEtablissement($id);

        // Récupérer les services médicaux
        $servicesMedicaux = $this->serviceMedicalModel->findByEtablissement($id);

        // Récupérer les catégories de personnel
        $personnelSoignants = $this->personnelHospitalierModel->findByCategorie($id, 'Soignant');
        $personnelAdministratifs = $this->personnelHospitalierModel->findByCategorie($id, 'Administratif');
        $personnelTechniques = $this->personnelHospitalierModel->findByCategorie($id, 'Technique_Logistique');

        // Compter les utilisateurs réels dans la base de données
        $userCounts = $this->getUserCountsByRole($id);

        $this->render('pages/etablissements/gestion_structure', [
            'etablissement' => $etablissement,
            'infrastructures' => $infrastructures,
            'servicesMedicaux' => $servicesMedicaux,
            'personnelSoignants' => $personnelSoignants,
            'personnelAdministratifs' => $personnelAdministratifs,
            'personnelTechniques' => $personnelTechniques,
            'userCounts' => $userCounts,
            'userRole' => $userRole,
            'isLocalAdmin' => $this->isLocalAdmin()
        ]);
    }

    /**
     * Afficher le formulaire pour ajouter une infrastructure
     */
    public function createInfrastructure(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $etablissementId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier que l'établissement existe
        $etablissement = $this->etablissementModel->findById($etablissementId);
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/create_infrastructure', [
            'etablissement' => $etablissement,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer une infrastructure
     */
    public function storeInfrastructure(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect("/hopital/{$etablissementId}/create-infrastructure");
                return;
            }

            // Récupérer et valider les données
            $infrastructureData = [
                'id_etablissement' => $etablissementId,
                'nom_infrastructure' => trim($_POST['nom_infrastructure'] ?? ''),
                'type_infrastructure' => trim($_POST['type_infrastructure'] ?? ''),
                'capacite' => (int)($_POST['capacite'] ?? 0),
                'responsable' => trim($_POST['responsable'] ?? ''),
                'statut' => trim($_POST['statut'] ?? 'Actif')
            ];

            // Validation
            $errors = [];
            if (empty($infrastructureData['nom_infrastructure'])) {
                $errors[] = 'Le nom du bâtiment est requis.';
            }

            if (empty($infrastructureData['type_infrastructure'])) {
                $errors[] = 'Le type de bâtiment est requis.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/hopital/{$etablissementId}/create-infrastructure");
                return;
            }

            try {
                // Créer l'infrastructure
                $this->infrastructureModel->create($infrastructureData);

                $_SESSION['success_message'] = 'Bâtiment créé avec succès.';
                $this->redirect("/hopital/{$etablissementId}/structure");
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du bâtiment: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du bâtiment.';
                $this->redirect("/hopital/{$etablissementId}/create-infrastructure");
                return;
            }
        } else {
            $this->createInfrastructure($request, $etablissementId);
        }
    }

    /**
     * Afficher le formulaire pour ajouter un service médical
     */
    public function createServiceMedical(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $etablissementId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier que l'établissement existe
        $etablissement = $this->etablissementModel->findById($etablissementId);
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/create_service_medical', [
            'etablissement' => $etablissement,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer un service médical
     */
    public function storeServiceMedical(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect("/hopital/{$etablissementId}/create-service-medical");
                return;
            }

            // Récupérer et valider les données
            $serviceData = [
                'id_etablissement' => $etablissementId,
                'nom_service' => trim($_POST['nom_service'] ?? ''),
                'type_service' => trim($_POST['type_service'] ?? ''),
                'capacite_lits' => (int)($_POST['capacite_lits'] ?? 0),
                'nombre_personnel' => (int)($_POST['nombre_personnel'] ?? 0),
                'responsable' => trim($_POST['responsable'] ?? ''),
                'statut' => trim($_POST['statut'] ?? 'Actif')
            ];

            // Validation
            $errors = [];
            if (empty($serviceData['nom_service'])) {
                $errors[] = 'Le nom du service est requis.';
            }

            if (empty($serviceData['type_service'])) {
                $errors[] = 'Le type de service est requis.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/hopital/{$etablissementId}/create-service-medical");
                return;
            }

            try {
                // Créer le service médical
                $this->serviceMedicalModel->create($serviceData);

                $_SESSION['success_message'] = 'Service médical créé avec succès.';
                $this->redirect("/hopital/{$etablissementId}/structure");
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du service médical: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du service médical.';
                $this->redirect("/hopital/{$etablissementId}/create-service-medical");
                return;
            }
        } else {
            $this->createServiceMedical($request, $etablissementId);
        }
    }

    /**
     * Afficher le formulaire pour ajouter du personnel hospitalier
     */
    public function createPersonnelHospitalier(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $etablissementId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        // Vérifier que l'établissement existe
        $etablissement = $this->etablissementModel->findById($etablissementId);
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/create_personnel_hospitalier', [
            'etablissement' => $etablissement,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer du personnel hospitalier
     */
    public function storePersonnelHospitalier(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valider le token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::validateCsrfToken($csrfToken)) {
                $_SESSION['error_message'] = 'Erreur de sécurité. Veuillez réessayer.';
                $this->redirect("/hopital/{$etablissementId}/create-personnel");
                return;
            }

            // Récupérer et valider les données
            $personnelData = [
                'id_etablissement' => $etablissementId,
                'nom' => trim($_POST['nom'] ?? ''),
                'prenom' => trim($_POST['prenom'] ?? ''),
                'fonction' => trim($_POST['fonction'] ?? ''),
                'categorie' => trim($_POST['categorie'] ?? ''),
                'specialite' => trim($_POST['specialite'] ?? ''),
                'departement' => trim($_POST['departement'] ?? ''),
                'date_embauche' => trim($_POST['date_embauche'] ?? ''),
                'statut' => trim($_POST['statut'] ?? 'Actif')
            ];

            // Validation
            $errors = [];
            if (empty($personnelData['nom'])) {
                $errors[] = 'Le nom est requis.';
            }

            if (empty($personnelData['prenom'])) {
                $errors[] = 'Le prénom est requis.';
            }

            if (empty($personnelData['fonction'])) {
                $errors[] = 'La fonction est requise.';
            }

            if (empty($personnelData['categorie'])) {
                $errors[] = 'La catégorie est requise.';
            }

            if (empty($personnelData['specialite'])) {
                $errors[] = 'La spécialité est requise.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/hopital/{$etablissementId}/create-personnel");
                return;
            }

            try {
                // Créer le personnel hospitalier
                $this->personnelHospitalierModel->create($personnelData);

                $_SESSION['success_message'] = 'Personnel hospitalier créé avec succès.';
                $this->redirect("/hopital/{$etablissementId}/structure");
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du personnel hospitalier: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du personnel hospitalier.';
                $this->redirect("/hopital/{$etablissementId}/create-personnel");
                return;
            }
        } else {
            $this->createPersonnelHospitalier($request, $etablissementId);
        }
    }

    /**
     * Afficher la liste des services médicaux d'un hôpital
     */
    public function showServicesMedicaux(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $_SESSION['error_message'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'avez pas les permissions nécessaires.';
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer l'établissement
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $etablissementId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        $etablissement = $this->etablissementModel->findById($etablissementId);
        
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Récupérer les services médicaux
        $servicesMedicaux = $this->serviceMedicalModel->findByEtablissement($etablissementId);

        // Compter les utilisateurs réels dans la base de données
        $userCounts = $this->getUserCountsByRole($etablissementId);

        $this->render('pages/etablissements/liste_services_medicaux', [
            'etablissement' => $etablissement,
            'servicesMedicaux' => $servicesMedicaux,
            'userCounts' => $userCounts,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher la liste des bâtiments d'un hôpital
     */
    public function showBatiments(Request $request, int $etablissementId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $_SESSION['error_message'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'avez pas les permissions nécessaires.';
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer l'établissement
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $etablissementId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à gérer cet établissement.';
            $this->redirect('/dashboard');
            return;
        }

        $etablissement = $this->etablissementModel->findById($etablissementId);
        
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Récupérer les infrastructures (bâtiments)
        $batiments = $this->infrastructureModel->findByEtablissement($etablissementId);

        // Compter les utilisateurs réels dans la base de données
        $userCounts = $this->getUserCountsByRole($etablissementId);

        $this->render('pages/etablissements/liste_batiments', [
            'etablissement' => $etablissement,
            'batiments' => $batiments,
            'userCounts' => $userCounts,
            'userRole' => $userRole
        ]);
    }

    /**
     * Compter les utilisateurs par rôle pour un établissement
     * Respecte la logique métier : tous les personnels et patients sont des utilisateurs
     */
    private function getUserCountsByRole(int $etablissementId): array {
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            
            $counts = [
                'total_users' => 0,
                'personnel_total' => 0,
                'patients_total' => 0,
                'admins' => 0,
                'medecins' => 0,
                'infirmiers' => 0,
                'soignants_autres' => 0,
                'administratifs' => 0,
                'techniques' => 0
            ];

            // Compter tous les utilisateurs de l'établissement
            $queryTotal = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                          FROM utilisateur u
                          LEFT JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                          WHERE a.id_etablissement = :etab_id";
            $stmt = $pdo->prepare($queryTotal);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['total_users'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les administrateurs
            $queryAdmins = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                           FROM utilisateur u
                           JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                           WHERE a.id_etablissement = :etab_id AND a.id_role = (SELECT id_role FROM role WHERE nom_role = 'Admin' LIMIT 1)";
            $stmt = $pdo->prepare($queryAdmins);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['admins'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les médecins (via table medecin)
            $queryMedecins = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                             FROM utilisateur u
                             JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                             JOIN medecin m ON p.id_personnel = m.id_personnel
                             JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                             WHERE a.id_etablissement = :etab_id";
            $stmt = $pdo->prepare($queryMedecins);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['medecins'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les infirmiers
            $queryInfirmiers = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                               FROM utilisateur u
                               JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                               JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                               WHERE a.id_etablissement = :etab_id 
                               AND p.fonction LIKE '%infirmier%'";
            $stmt = $pdo->prepare($queryInfirmiers);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['infirmiers'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les autres personnels soignants
            $querySoignants = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                              FROM utilisateur u
                              JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                              JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                              WHERE a.id_etablissement = :etab_id 
                              AND p.categorie = 'Soignant'
                              AND p.fonction NOT LIKE '%infirmier%'
                              AND u.id_utilisateur NOT IN (
                                  SELECT u2.id_utilisateur 
                                  FROM utilisateur u2
                                  JOIN personnel p2 ON u2.id_utilisateur = p2.id_utilisateur
                                  JOIN medecin m2 ON p2.id_personnel = m2.id_personnel
                                  WHERE p2.id_etablissement = :etab_id
                              )";
            $stmt = $pdo->prepare($querySoignants);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['soignants_autres'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les personnels administratifs
            $queryAdminsPers = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                               FROM utilisateur u
                               JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                               JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                               WHERE a.id_etablissement = :etab_id AND p.categorie = 'Administratif'";
            $stmt = $pdo->prepare($queryAdminsPers);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['administratifs'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les personnels techniques
            $queryTech = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                         FROM utilisateur u
                         JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                         JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                         WHERE a.id_etablissement = :etab_id AND p.categorie = 'Technique_Logistique'";
            $stmt = $pdo->prepare($queryTech);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['techniques'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Calculer les totaux
            $counts['personnel_total'] = $counts['medecins'] + $counts['infirmiers'] + $counts['soignants_autres'] + $counts['administratifs'] + $counts['techniques'];
            
            // Compter les patients
            $queryPatients = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                             FROM utilisateur u
                             JOIN patient pa ON u.id_utilisateur = pa.id_utilisateur
                             WHERE pa.id_etablissement = :etab_id";
            $stmt = $pdo->prepare($queryPatients);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['patients_total'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            return $counts;

        } catch (\Exception $e) {
            error_log("Erreur lors du comptage des utilisateurs: " . $e->getMessage());
            // Retourner des valeurs par défaut en cas d'erreur
            return [
                'total_users' => 0,
                'personnel_total' => 0,
                'patients_total' => 0,
                'admins' => 0,
                'medecins' => 0,
                'infirmiers' => 0,
                'soignants_autres' => 0,
                'administratifs' => 0,
                'techniques' => 0
            ];
        }
    }

    /**
     * Liste tous les services médicaux de tous les établissements
     */
    public function listAllServicesMedicaux(Request $request): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $_SESSION['error_message'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'avez pas les permissions nécessaires.';
            $this->redirect('/dashboard');
            return;
        }

        try {
            // Récupérer tous les services médicaux
            $pdo = \App\Models\BaseModel::getConnection();
            $authEtabId = $this->getAuthEtablissementId();
            
            $query = "SELECT sm.*, e.nom as etablissement_nom, i.nom_infrastructure as batiment_nom
                      FROM service_medical sm
                      JOIN etablissement e ON sm.id_etablissement = e.id_etablissement
                      LEFT JOIN infrastructure i ON sm.id_infrastructure = i.id_infrastructure";
            
            if ($authEtabId) {
                $query .= " WHERE sm.id_etablissement = :etab_id";
            }
            
            $query .= " ORDER BY e.nom, sm.nom_service";
            
            $stmt = $pdo->prepare($query);
            if ($authEtabId) {
                $stmt->execute([':etab_id' => $authEtabId]);
            } else {
                $stmt->execute();
            }
            $servicesMedicaux = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Compter le total
            $totalServices = count($servicesMedicaux);
            
            // Compter par établissement
            $etablissementsCount = [];
            foreach ($servicesMedicaux as $service) {
                $etablissement = $service['etablissement_nom'];
                if (!isset($etablissementsCount[$etablissement])) {
                    $etablissementsCount[$etablissement] = 0;
                }
                $etablissementsCount[$etablissement]++;
            }

            $this->render('pages/etablissements/liste_services_medicaux_globale', [
                'servicesMedicaux' => $servicesMedicaux,
                'totalServices' => $totalServices,
                'etablissementsCount' => $etablissementsCount,
                'userRole' => $userRole
            ]);
        } catch (\Exception $e) {
            error_log("Erreur lors de la récupération des services médicaux: " . $e->getMessage());
            $_SESSION['error_message'] = 'Erreur lors du chargement des services médicaux.';
            $this->redirect('/dashboard');
        }
    }

    /**
     * Liste tous les bâtiments de tous les établissements
     */
    public function listAllBatiments(Request $request): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $_SESSION['error_message'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'avez pas les permissions nécessaires.';
            $this->redirect('/dashboard');
            return;
        }

        try {
            // Récupérer tous les bâtiments (infrastructures)
            $pdo = \App\Models\BaseModel::getConnection();
            $authEtabId = $this->getAuthEtablissementId();

            $query = "SELECT i.*, e.nom as etablissement_nom
                      FROM infrastructure i
                      JOIN etablissement e ON i.id_etablissement = e.id_etablissement";
            
            if ($authEtabId) {
                $query .= " WHERE i.id_etablissement = :etab_id";
            }
            
            $query .= " ORDER BY e.nom, i.nom_infrastructure";
            
            $stmt = $pdo->prepare($query);
            if ($authEtabId) {
                $stmt->execute([':etab_id' => $authEtabId]);
            } else {
                $stmt->execute();
            }
            $batiments = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Compter le total
            $totalBatiments = count($batiments);
            
            // Compter par établissement
            $etablissementsCount = [];
            foreach ($batiments as $batiment) {
                $etablissement = $batiment['etablissement_nom'];
                if (!isset($etablissementsCount[$etablissement])) {
                    $etablissementsCount[$etablissement] = 0;
                }
                $etablissementsCount[$etablissement]++;
            }

            $this->render('pages/etablissements/liste_batiments_globale', [
                'batiments' => $batiments,
                'totalBatiments' => $totalBatiments,
                'etablissementsCount' => $etablissementsCount,
                'userRole' => $userRole
            ]);
        } catch (\Exception $e) {
            error_log("Erreur lors de la récupération des bâtiments: " . $e->getMessage());
            $_SESSION['error_message'] = 'Erreur lors du chargement des bâtiments.';
            $this->redirect('/dashboard');
        }
    }
}