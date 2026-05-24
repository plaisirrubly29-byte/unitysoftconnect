<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Security;
use App\Models\PatientModel;
use App\Models\ConsultationModel;
use App\Models\BaseModel;

class ConsultationController extends BaseController {
    private PatientModel $patients;
    private ConsultationModel $consultations;
    public function __construct() { $this->patients = new PatientModel(); $this->consultations = new ConsultationModel(); }

    public function index(Request $request = null, int $etablissementId = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $success = isset($_GET['success']);
        $user = $_SESSION['user'] ?? [];
        $role = $user['role'] ?? '';
        $loginId = (int)($user['id'] ?? 0);
        $authEtabId = $this->getAuthEtablissementId();

        // Déterminer l'établissement cible (URL ou session)
        $targetEtabId = $etablissementId ?: $authEtabId;

        // Sécurité : si l'utilisateur est lié à un établissement, il ne peut voir que celui-ci
        if ($authEtabId) {
            $targetEtabId = $authEtabId;
            // Si l'utilisateur essaie d'accéder à la liste globale, on le redirige vers sa version filtrée
            if ($etablissementId === null) {
                $this->redirect('/hopital/' . $authEtabId . '/consultations');
                return;
            }
        }

        if (in_array($role, ['Medecin','Infirmier'])) {
            $rows = $this->consultations->listByMedecinLogin($loginId);
        } elseif ($targetEtabId) {
            // Filtrer par établissement si spécifié dans l'URL ou imposé par la session
            $rows = $this->consultations->listByEtablissement($targetEtabId);
        } else {
            $rows = $this->consultations->listAll();
        }
        
        $this->render('pages/consultations/index', [
            'success' => $success, 
            'consultations' => $rows,
            'isLocalAdmin' => $this->isLocalAdmin(),
            'targetEtabId' => $targetEtabId
        ]);
    }

    public function show(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0; if ($id<=0) { http_response_code(404); echo 'Consultation non trouvée'; return; }
        $consultation = $this->consultations->getById($id); if (!$consultation) { http_response_code(404); echo 'Consultation non trouvée'; return; }
        $this->render('pages/consultations/show', ['consultation' => $consultation]);
    }

    public function create(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $csrf = Security::generateCsrfToken();
        $patients = $this->patients->getAllPatients();
        $doctorSignature = ($_SESSION['user']['username'] ?? '') . ' (ID ' . (string)($_SESSION['user']['id'] ?? 0) . ')';
        $pdo = BaseModel::getConnection();
        $stmtE = $pdo->prepare("SELECT id_etablissement FROM Login WHERE id_login = :lid LIMIT 1");
        $stmtE->execute(['lid' => (int)($_SESSION['user']['id'] ?? 0)]);
        $eid = (int)($stmtE->fetch()['id_etablissement'] ?? 0);
        $departments = [];
        if ($eid > 0) {
            $stmtD = $pdo->prepare("SELECT DISTINCT p.departement FROM personnel p JOIN utilisateur u ON p.id_utilisateur = u.id_utilisateur JOIN login l ON u.id_utilisateur = l.id_utilisateur WHERE l.id_etablissement = :eid AND p.departement IS NOT NULL AND p.departement <> '' ORDER BY p.departement");
            $stmtD->execute(['eid' => $eid]);
            $departments = array_map(function($r){ return $r['departement']; }, $stmtD->fetchAll() ?: []);
        }
        $this->render('pages/consultations/create', ['csrfToken' => $csrf, 'patients' => $patients, 'doctorSignature' => $doctorSignature, 'departments' => $departments]);
    }

    public function store(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/consultations'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/consultations'); return; }
        $patientLoginId = (int)($_POST['patient_login_id'] ?? 0);
        $departement = trim($_POST['departement'] ?? '');
        $motif = trim($_POST['motif'] ?? '');
        $contexte = trim($_POST['contexte'] ?? '');
        $antecedents_personnels = trim($_POST['antecedents_personnels'] ?? '');
        $antecedents_familiaux = trim($_POST['antecedents_familiaux'] ?? '');
        $habitudes = trim($_POST['habitudes'] ?? '');
        $observations = trim($_POST['observations'] ?? '');
        $tension = trim($_POST['tension'] ?? '');
        $temperature = trim($_POST['temperature'] ?? '');
        $frequence_cardiaque = trim($_POST['frequence_cardiaque'] ?? '');
        $saturation_o2 = trim($_POST['saturation_o2'] ?? '');
        $examens_complementaires = trim($_POST['examens_complementaires'] ?? '');
        $diagnostic = trim($_POST['diagnostic'] ?? '');
        $prescriptions = trim($_POST['prescriptions'] ?? '');
        $conseils = trim($_POST['conseils'] ?? '');
        $resume = trim($_POST['resume'] ?? '');
        $signature = [
            'id_login' => (int)($_SESSION['user']['id'] ?? 0),
            'username' => (string)($_SESSION['user']['username'] ?? '')
        ];
        $prochain_rdv_date = trim($_POST['prochain_rdv_date'] ?? '');
        $prochain_rdv_time = trim($_POST['prochain_rdv_time'] ?? '');
        $date_consultation = trim($_POST['date_consultation'] ?? '');
        $heure_consultation = trim($_POST['heure_consultation'] ?? '');
        if ($patientLoginId <= 0 || $motif === '' ) { $this->redirect('/consultations'); return; }

        $symptomes = json_encode([
            'motif' => $motif,
            'contexte' => $contexte,
            'antecedents' => [
                'personnels' => $antecedents_personnels,
                'familiaux' => $antecedents_familiaux,
                'habitudes' => $habitudes
            ],
            'examen' => [
                'observations' => $observations,
                'tension' => $tension,
                'temperature' => $temperature,
                'frequence_cardiaque' => $frequence_cardiaque,
                'saturation_o2' => $saturation_o2,
                'examens_complementaires' => $examens_complementaires
            ]
        ], JSON_UNESCAPED_UNICODE);

        $prescription = json_encode([
            'diagnostic' => $diagnostic,
            'prescriptions' => $prescriptions,
            'conseils' => $conseils,
            'suivi' => [
                'prochain_rdv_date' => $prochain_rdv_date,
                'prochain_rdv_time' => $prochain_rdv_time
            ],
            'resume' => $resume,
            'signature' => $signature
        ], JSON_UNESCAPED_UNICODE);

        $pdo = BaseModel::getConnection();
        // Obtenir id_patient depuis id_login du patient
        $stmtP = $pdo->prepare("SELECT p.id_patient FROM Patient p JOIN Utilisateur u ON p.id_utilisateur=u.id_utilisateur JOIN Login l ON l.id_utilisateur=u.id_utilisateur WHERE l.id_login = :lid");
        $stmtP->execute(['lid' => $patientLoginId]);
        $rowP = $stmtP->fetch();
        $id_patient = $rowP['id_patient'] ?? null;
        if (!$id_patient) { $this->redirect('/consultations'); return; }

        // Obtenir id_medecin depuis l'utilisateur connecté
        $loginId = (int)($_SESSION['user']['id'] ?? 0);
        $stmtM = $pdo->prepare("SELECT m.id_medecin FROM Login l JOIN Utilisateur u ON l.id_utilisateur=u.id_utilisateur JOIN Personnel p ON u.id_utilisateur=p.id_utilisateur JOIN Medecin m ON p.id_personnel=m.id_personnel WHERE l.id_login = :lid LIMIT 1");
        $stmtM->execute(['lid' => $loginId]);
        $rowM = $stmtM->fetch();
        $id_medecin = $rowM['id_medecin'] ?? null;
        if (!$id_medecin) { $id_medecin = 0; }

        // Insérer dans Dossier_Patient
        $date_entree = null;
        if ($date_consultation !== '' && $heure_consultation !== '') { $date_entree = $date_consultation . ' ' . $heure_consultation . ':00'; }
        $stmt = $pdo->prepare("INSERT INTO dossier_patient (id_patient, id_medecin, symptomes, departement, chambre_no, lit_no, date_entree, prescription, id_login, date_enregistrement) VALUES (:id_patient, :id_medecin, :symptomes, :departement, :chambre_no, :lit_no, :date_entree, :prescription, :id_login, NOW())");
        $stmt->execute([
            'id_patient' => $id_patient,
            'id_medecin' => $id_medecin,
            'symptomes' => $symptomes,
            'departement' => $departement,
            'chambre_no' => '',
            'lit_no' => '',
            'date_entree' => $date_entree ?: date('Y-m-d H:i:s'),
            'prescription' => $prescription,
            'id_login' => $loginId
        ]);

        $this->redirect('/consultations?success=1');
    }

    /**
     * Enregistre un nouveau rendez-vous
     */
    public function storeAppointment(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard');
            return;
        }

        // Valider le token CSRF
        $csrf = $_POST['csrf_token'] ?? '';
        if (!Security::validateCsrfToken($csrf)) {
            $_SESSION['error_message'] = 'Erreur de sécurité.';
            $this->redirect('/dashboard');
            return;
        }

        $user = $_SESSION['user'];
        $hospitalId = (int)($_POST['hospital_id'] ?? 0);
        $serviceId = trim($_POST['service'] ?? '');
        $medecinId = (int)($_POST['medecin'] ?? 0);
        $date = trim($_POST['date'] ?? '');
        $heure = trim($_POST['heure'] ?? '');
        $motif = trim($_POST['motif'] ?? '');
        
        // Valider les données
        if (empty($date) || empty($heure) || empty($motif)) {
            $_SESSION['error_message'] = 'Veuillez remplir tous les champs requis.';
            $this->redirect('/appointments/create?hospital_id=' . $hospitalId);
            return;
        }

        // Vérifier si la date est valide
        $dateRdv = \DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $heure);
        if (!$dateRdv || $dateRdv < new \DateTime()) {
            $_SESSION['error_message'] = 'La date du rendez-vous doit être dans le futur.';
            $this->redirect('/appointments/create?hospital_id=' . $hospitalId);
            return;
        }

        // Enregistrer le rendez-vous
        $success = $this->saveAppointment($user['id'], $hospitalId, $serviceId, $medecinId, $date, $heure, $motif);
        
        if ($success) {
            $_SESSION['success_message'] = 'Votre rendez-vous a été enregistré avec succès.';
        } else {
            $_SESSION['error_message'] = 'Erreur lors de l\'enregistrement du rendez-vous.';
        }
        
        $this->redirect('/hospitals/' . $hospitalId);
    }

    /**
     * Enregistre un rendez-vous dans la base de données
     */
    private function saveAppointment(int $userId, int $hospitalId, string $service, int $medecinId, string $date, string $heure, string $motif): bool {
        // Cette méthode devrait enregistrer le rendez-vous dans la base de données
        // Pour l'instant, retournons true
        // À implémenter selon la structure de la base de données
        return true;
    }

    /**
     * Vérifie si un utilisateur est un patient dans un hôpital
     */
    private function isUserPatientInHospital(int $userId, int $hospitalId, PatientModel $patientModel): bool {
        // Cette méthode devrait vérifier si l'utilisateur est un patient dans l'hôpital
        // Pour l'instant, retournons true pour permettre le test
        // À implémenter selon la structure de la base de données
        return true;
    }

    /**
     * Récupère les médecins disponibles dans un hôpital
     */
    private function getAvailableMedecins(int $hospitalId): array {
        // Cette méthode devrait récupérer les médecins disponibles dans l'hôpital
        // Pour l'instant, retournons un tableau vide
        // À implémenter selon la structure de la base de données
        return [];
    }

    /**
     * Récupère les services d'un hôpital
     */
    private function getHospitalServices(int $hospitalId): array {
        // Cette méthode devrait récupérer les services de l'hôpital
        // Pour l'instant, retournons un tableau vide
        // À implémenter selon la structure de la base de données
        return [];
    }
}
