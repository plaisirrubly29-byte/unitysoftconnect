<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Security;
use App\Models\PatientModel;
use App\Models\LoginModel;

class PatientController extends BaseController {
    private PatientModel $patients;
    private LoginModel $logins;

    public function __construct() { $this->patients = new PatientModel(); $this->logins = new LoginModel(); }

    public function index(Request $request = null, int $etablissementId = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        
        // Récupérer le rôle de l'utilisateur
        $userRole = $_SESSION['user']['role'] ?? null;
        $authEtabId = $this->getAuthEtablissementId();
        
        // Priorité à l'ID de l'URL, puis à celui de la session
        $targetEtabId = $etablissementId ?: $authEtabId;
        
        // Sécurité : si l'utilisateur est lié à un établissement, il ne peut voir que celui-ci
        if ($authEtabId) {
            $targetEtabId = $authEtabId;
            // Si l'utilisateur essaie d'accéder à la liste globale, on le redirige vers sa version filtrée
            if ($etablissementId === null) {
                $this->redirect('/hopital/' . $authEtabId . '/patients');
                return;
            }
        }
        
        if ($userRole === 'Admin' && !$targetEtabId) {
            // Les admins centraux sans cible voient tous les patients
            $list = $this->patients->getAllPatients();
        } elseif ($targetEtabId) {
            // Les admins locaux ou ciblés ne voient que les patients de leur établissement
            $list = $this->getPatientsByEtablissement($targetEtabId);
        } else {
            // Si l'utilisateur n'est pas associé à un établissement, afficher une liste vide
            $list = [];
        }
        
        $this->render('pages/patients/index', ['patients' => $list]);
    }
    
    /**
     * Obtenir les patients d'un établissement spécifique
     */
    private function getPatientsByEtablissement(int $etablissementId): array {
        $pdo = \App\Models\BaseModel::getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*, u.nom, u.prenom, u.email, u.telephone, u.adresse, u.date_naissance 
            FROM patient p 
            LEFT JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur 
            WHERE p.id_etablissement = :etablissement_id 
            ORDER BY u.nom, u.prenom"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);
        return $stmt->fetchAll() ?: [];
    }

    public function create(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $csrf = Security::generateCsrfToken();
        $this->render('pages/patients/create', ['csrfToken' => $csrf]);
    }

    public function store(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/patients'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->render('pages/patients/create', ['error' => 'Erreur de sécurité.', 'csrfToken' => Security::generateCsrfToken()]); return; }
        $nom = trim($_POST['nom'] ?? ''); $prenom = trim($_POST['prenom'] ?? ''); $email = trim($_POST['email'] ?? ''); $telephone = trim($_POST['telephone'] ?? ''); $dateNaissance = $_POST['date_naissance'] ?? ''; $username = trim($_POST['username'] ?? ''); $password = $_POST['password'] ?? '';
        $errors = []; if ($nom==='') $errors[]='Le nom est requis.'; if ($prenom==='') $errors[]='Le prénom est requis.'; if ($email==='' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Email invalide.'; if (!empty($telephone) && !Security::validatePhoneNumber($telephone)) $errors[]='Le numéro de téléphone doit contenir entre 8 et 11 chiffres. Si 11 chiffres, il doit commencer par 509 suivi de 31-39, 40-49, 55 ou 56.'; if ($username==='') $errors[]="Nom d'utilisateur requis."; if (strlen($password) < 6) $errors[]='Mot de passe trop court.';
        if ($errors) { $this->render('pages/patients/create', ['errors' => $errors, 'csrfToken' => Security::generateCsrfToken()]); return; }
        if ($this->logins->emailExists($email)) { $this->render('pages/patients/create', ['error' => 'Email existe déjà.', 'csrfToken' => Security::generateCsrfToken()]); return; }
        if ($this->logins->usernameExists($username)) { $this->render('pages/patients/create', ['error' => "Nom d'utilisateur existe déjà.", 'csrfToken' => Security::generateCsrfToken()]); return; }
        $id = $this->logins->createPatientLogin($username, Security::hashPassword($password), $email, $nom, $prenom, $telephone, $dateNaissance);
        if (!$id) { $this->render('pages/patients/create', ['error' => 'Création échouée.', 'csrfToken' => Security::generateCsrfToken()]); return; }
        $this->redirect('/patients');
    }

    public function show(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0; if ($id<=0) { http_response_code(404); echo 'Patient non trouvé'; return; }
        $patient = $this->patients->getPatientById($id); 
        
        if (!$patient) { http_response_code(404); echo 'Patient non trouvé'; return; }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $patient['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Ce patient n\'appartient pas à votre établissement.';
            $this->redirect('/patients');
            return;
        }

        $this->render('pages/patients/show', ['patient' => $patient]);
    }

    public function edit(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0; if ($id<=0) { $this->redirect('/patients'); return; }
        $patient = $this->patients->getPatientById($id); 
        
        if (!$patient) { $this->redirect('/patients'); return; }

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $patient['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Ce patient n\'appartient pas à votre établissement.';
            $this->redirect('/patients');
            return;
        }

        $csrf = Security::generateCsrfToken();
        $this->render('pages/patients/edit', ['patient' => $patient, 'csrfToken' => $csrf]);
    }

    public function update(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/patients'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/patients'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/patients'); return; }

        // Restriction multi-établissements
        $patient = $this->patients->getPatientById($id);
        if (!$patient) { $this->redirect('/patients'); return; }
        
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $patient['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous ne pouvez pas modifier ce patient.';
            $this->redirect('/patients');
            return;
        }

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'date_naissance' => $_POST['date_naissance'] ?? ''
        ];
        $this->patients->updatePatient($id, $data);
        $this->redirect('/hospinet/patients/show?id='.$id);
    }

    public function destroy(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/patients'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/patients'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/patients'); return; }

        // Restriction multi-établissements
        $patient = $this->patients->getPatientById($id);
        if (!$patient) { $this->redirect('/patients'); return; }

        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $patient['id_etablissement'] != $authEtabId) {
            $_SESSION['error_message'] = 'Accès refusé. Vous ne pouvez pas supprimer ce patient.';
            $this->redirect('/patients');
            return;
        }

        $this->patients->deactivatePatient($id);
        $this->redirect('/patients');
    }

    public function export(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $rows = $this->patients->getAllPatients();
        header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="patients.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID','Nom','Prénom','Email','Téléphone','Date de naissance','Username','Statut']);
        foreach ($rows as $r) { fputcsv($out, [$r['id_login'],$r['nom'],$r['prenom'],$r['email'],$r['telephone'],$r['date_naissance'],$r['username'],$r['statut']]); }
        fclose($out); exit;
    }
    public function showRecords() {
        // Récupérer l'utilisateur connecté
        $user = $_SESSION['user'] ?? [];
        // Ici, on pourrait charger les données médicales du patient depuis le modèle
        $this->render('pages/patient_records', [
            'user' => $user
        ], 'Mon dossier médical');
    }

    /**
     * Affiche les dossiers médicaux d'un patient pour un hôpital spécifique
     */
    public function patientRecords(Request $request = null, int $hospitalId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Récupérer l'utilisateur connecté
        $user = $_SESSION['user'];
        
        // Vérifier si l'utilisateur est un patient dans l'hôpital
        $isPatient = $this->isUserPatientInHospital($user['id'], $hospitalId);
        
        if (!$isPatient) {
            // Rediriger avec un message d'erreur
            $_SESSION['error_message'] = 'Vous n\'êtes pas enregistré comme patient dans cet hôpital.';
            $this->redirect('/hospitals/' . $hospitalId);
            return;
        }

        // Récupérer les dossiers médicaux du patient dans cet hôpital
        $dossiers = $this->getPatientDossiers($user['id'], $hospitalId);

        // Données à passer à la vue
        $data = [
            'user' => $user,
            'hospitalId' => $hospitalId,
            'dossiers' => $dossiers
        ];

        $this->render('pages/patient_records', $data, 'Mes dossiers médicaux');
    }

    /**
     * Permet à un utilisateur de devenir patient dans un hôpital
     */
    public function registerAsPatient(Request $request = null, int $hospitalId): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        $user = $_SESSION['user'];
        
        // Enregistrer l'utilisateur comme patient dans l'hôpital
        $success = $this->addPatientToHospital($user['id'], $hospitalId);
        
        if ($success) {
            $_SESSION['success_message'] = 'Vous avez été enregistré comme patient dans cet hôpital.';
        } else {
            $_SESSION['error_message'] = 'Erreur lors de l\'enregistrement comme patient.';
        }
        
        $this->redirect('/hospitals/' . $hospitalId);
    }

    /**
     * Permet à un patient de demander un médicament
     */
    public function requestMedication(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        $hospitalId = (int)($_GET['hospital_id'] ?? 0);
        $user = $_SESSION['user'];
        
        // Vérifier si l'utilisateur est un patient dans l'hôpital
        $isPatient = $this->isUserPatientInHospital($user['id'], $hospitalId);
        
        if (!$isPatient) {
            $_SESSION['error_message'] = 'Vous devez être enregistré comme patient dans cet hôpital pour effectuer cette action.';
            $this->redirect('/hospitals/' . $hospitalId);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Traiter la demande de médicament
            $medicament = trim($_POST['medicament'] ?? '');
            $raison = trim($_POST['raison'] ?? '');
            
            if (empty($medicament)) {
                $this->render('pages/medication_request', [
                    'error' => 'Veuillez spécifier le médicament demandé',
                    'hospitalId' => $hospitalId
                ], 'Demande de médicament');
                return;
            }
            
            $success = $this->submitMedicationRequest($user['id'], $hospitalId, $medicament, $raison);
            
            if ($success) {
                $_SESSION['success_message'] = 'Votre demande de médicament a été envoyée avec succès.';
                $this->redirect('/hospitals/' . $hospitalId);
            } else {
                $this->render('pages/medication_request', [
                    'error' => 'Erreur lors de la demande de médicament',
                    'hospitalId' => $hospitalId
                ], 'Demande de médicament');
            }
        } else {
            $this->render('pages/medication_request', [
                'hospitalId' => $hospitalId
            ], 'Demande de médicament');
        }
    }

    /**
     * Vérifie si un utilisateur est un patient dans un hôpital spécifique
     */
    private function isUserPatientInHospital(int $userId, int $hospitalId): bool {
        $pdo = \App\Models\BaseModel::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_hospital WHERE id_patient = :user_id AND id_etablissement = :hospital_id AND statut = 'Actif'");
        $stmt->execute([
            'user_id' => $userId,
            'hospital_id' => $hospitalId
        ]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Ajoute un patient à un hôpital
     */
    private function addPatientToHospital(int $userId, int $hospitalId): bool {
        $pdo = \App\Models\BaseModel::getConnection();
        try {
            $stmt = $pdo->prepare("SELECT id FROM patient_hospital WHERE id_patient = :user_id AND id_etablissement = :hospital_id");
            $stmt->execute([
                'user_id' => $userId,
                'hospital_id' => $hospitalId
            ]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Mettre à jour le statut si le patient est déjà inscrit
                $stmt = $pdo->prepare("UPDATE patient_hospital SET statut = 'Actif', date_inscription = NOW() WHERE id_patient = :user_id AND id_etablissement = :hospital_id");
                return $stmt->execute([
                    'user_id' => $userId,
                    'hospital_id' => $hospitalId
                ]);
            } else {
                // Inscrire le patient dans l'hôpital
                $stmt = $pdo->prepare("INSERT INTO patient_hospital (id_patient, id_etablissement, date_inscription, statut) VALUES (:user_id, :hospital_id, NOW(), 'Actif')");
                return $stmt->execute([
                    'user_id' => $userId,
                    'hospital_id' => $hospitalId
                ]);
            }
        } catch (\Exception $e) {
            error_log("Erreur lors de l'inscription du patient à l'hôpital: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les dossiers médicaux d'un patient dans un hôpital spécifique
     */
    private function getPatientDossiers(int $userId, int $hospitalId): array {
        $pdo = \App\Models\BaseModel::getConnection();
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom as medecin_nom, m.prenom as medecin_prenom
            FROM dossier_patient d
            LEFT JOIN medecin m ON d.id_medecin = m.id_medecin
            WHERE d.id_patient = :user_id AND d.id_etablissement = :hospital_id
            ORDER BY d.date_creation DESC
        ");
        $stmt->execute([
            'user_id' => $userId,
            'hospital_id' => $hospitalId
        ]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Soumet une demande de médicament
     */
    private function submitMedicationRequest(int $userId, int $hospitalId, string $medicament, string $raison): bool {
        $pdo = \App\Models\BaseModel::getConnection();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO demande_medicament (id_patient, id_etablissement, medicament, raison, date_demande, statut)
                VALUES (:user_id, :hospital_id, :medicament, :raison, NOW(), 'En attente')
            ");
            return $stmt->execute([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'medicament' => $medicament,
                'raison' => $raison
            ]);
        } catch (\Exception $e) {
            error_log("Erreur lors de la demande de médicament: " . $e->getMessage());
            return false;
        }
    }
}