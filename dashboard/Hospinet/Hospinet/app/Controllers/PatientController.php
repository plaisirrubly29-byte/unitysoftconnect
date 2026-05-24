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

    public function index(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $list = $this->patients->getAllPatients();
        $this->render('pages/patients/index', ['patients' => $list]);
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
        $patient = $this->patients->getPatientByLoginId($id); if (!$patient) { http_response_code(404); echo 'Patient non trouvé'; return; }
        $this->render('pages/patients/show', ['patient' => $patient]);
    }

    public function edit(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0; if ($id<=0) { $this->redirect('/patients'); return; }
        $patient = $this->patients->getPatientByLoginId($id); if (!$patient) { $this->redirect('/patients'); return; }
        $csrf = Security::generateCsrfToken();
        $this->render('pages/patients/edit', ['patient' => $patient, 'csrfToken' => $csrf]);
    }

    public function update(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/patients'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/patients'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/patients'); return; }
        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'date_naissance' => $_POST['date_naissance'] ?? ''
        ];
        $this->patients->updatePatient($id, $data);
        $this->redirect('/dashboard/Hospinet/patients/show?id='.$id);
    }

    public function destroy(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/patients'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/patients'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/patients'); return; }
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
                    'error' => 'Erreur lors de l\'envoi de la demande',
                    'hospitalId' => $hospitalId
                ], 'Demande de médicament');
                return;
            }
        }
        
        $this->render('pages/medication_request', [
            'hospitalId' => $hospitalId
        ], 'Demande de médicament');
    }

    /**
     * Permet à un patient de demander un suivi de consultation
     */
    public function followUp(Request $request = null): void {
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

        // Récupérer les consultations antérieures du patient dans cet hôpital
        $consultations = $this->getPatientConsultations($user['id'], $hospitalId);

        $this->render('pages/follow_up', [
            'hospitalId' => $hospitalId,
            'consultations' => $consultations
        ], 'Suivi de consultation');
    }

    /**
     * Vérifie si un utilisateur est un patient dans un hôpital
     */
    private function isUserPatientInHospital(int $userId, int $hospitalId): bool {
        // Vérifier si l'utilisateur est un patient dans l'hôpital
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            
            // Récupérer l'utilisateur connecté
            $query = "SELECT l.id_utilisateur FROM login l WHERE l.id_login = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $loginInfo = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$loginInfo) {
                return false;
            }
            
            $idUser = $loginInfo['id_utilisateur'];
            
            // Vérifier si l'utilisateur est un patient dans l'hôpital
            $query = "SELECT COUNT(*) as count FROM patient p WHERE p.id_utilisateur = :user_id AND p.id_etablissement = :hospital_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':user_id' => $idUser,
                ':hospital_id' => $hospitalId
            ]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return true;
            }
            
            // Vérifier si l'utilisateur est enregistré dans la table Patient_Hospital
            $query = "SELECT COUNT(*) as count FROM patient p 
                     JOIN patient_hospital ph ON p.id_patient = ph.id_patient 
                     WHERE p.id_utilisateur = :user_id AND ph.id_etablissement = :hospital_id AND ph.statut = 'Actif'";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':user_id' => $idUser,
                ':hospital_id' => $hospitalId
            ]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            return $result['count'] > 0;
        } catch (\Exception $e) {
            error_log("Erreur lors de la vérification du patient dans l'hôpital: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les dossiers médicaux d'un patient dans un hôpital
     */
    private function getPatientDossiers(int $userId, int $hospitalId): array {
        // Cette méthode devrait récupérer les dossiers médicaux du patient
        // Pour l'instant, retournons un tableau vide
        // À implémenter selon la structure de la base de données
        return [];
    }

    /**
     * Enregistre un utilisateur comme patient dans un hôpital
     */
    private function addPatientToHospital(int $userId, int $hospitalId): bool {
        // Enregistrer l'utilisateur comme patient dans l'hôpital
        try {
            $pdo = \App\Models\BaseModel::getConnection();
            
            // Récupérer l'utilisateur connecté
            $query = "SELECT l.id_utilisateur FROM login l WHERE l.id_login = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $loginInfo = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$loginInfo) {
                return false;
            }
            
            $idUser = $loginInfo['id_utilisateur'];
            
            // Récupérer l'ID du patient
            $query = "SELECT id_patient FROM patient WHERE id_utilisateur = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':user_id' => $idUser]);
            $patient = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if (!$patient) {
                return false;
            }
            
            $patientId = $patient['id_patient'];
            
            // Utiliser le modèle PatientModel pour enregistrer le patient dans l'hôpital
            $patientModel = new \App\Models\PatientModel();
            return $patientModel->registerPatientToHospital($patientId, $hospitalId);
        } catch (\Exception $e) {
            error_log("Erreur lors de l'enregistrement du patient dans l'hôpital: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Soumet une demande de médicament
     */
    private function submitMedicationRequest(int $userId, int $hospitalId, string $medicament, string $raison): bool {
        // Cette méthode devrait enregistrer la demande de médicament
        // Pour l'instant, retournons true
        // À implémenter selon la structure de la base de données
        return true;
    }

    /**
     * Récupère les consultations d'un patient dans un hôpital
     */
    private function getPatientConsultations(int $userId, int $hospitalId): array {
        // Cette méthode devrait récupérer les consultations du patient
        // Pour l'instant, retournons un tableau vide
        // À implémenter selon la structure de la base de données
        return [];
    }

    /**
     * Affiche la page des dossiers du patient
     */
    public function showPatientRecords(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        $user = $_SESSION['user'];
        
        // Rediriger vers la liste des hôpitaux pour que le patient puisse voir ses dossiers
        $this->redirect('/hospitals');
    }
}

