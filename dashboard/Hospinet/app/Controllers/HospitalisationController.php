<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Security;
use App\Models\HospitalisationModel;
use App\Models\PatientModel;
use App\Models\BaseModel;

class HospitalisationController extends BaseController {
    private HospitalisationModel $hosp;
    private PatientModel $patients;
    public function __construct() { $this->hosp = new HospitalisationModel(); $this->patients = new PatientModel(); }

    public function index(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $user = $_SESSION['user'] ?? [];
        $role = $user['role'] ?? '';
        $loginId = (int)($user['id'] ?? 0);
        $authEtabId = $this->getAuthEtablissementId();

        if (in_array($role, ['Medecin','Infirmier'])) {
            $rows = $this->hosp->listActiveByMedecinLogin($loginId);
        } elseif ($authEtabId) {
            $rows = $this->hosp->listByEtablissement($authEtabId);
        } else {
            $rows = $this->hosp->listAll();
        }
        $this->render('pages/hospitalisations/index', ['hospitalisations' => $rows]);
    }

    public function create(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $csrf = Security::generateCsrfToken();
        $patients = $this->patients->getAllPatients();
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
        $this->render('pages/hospitalisations/create', ['csrfToken' => $csrf, 'patients' => $patients, 'departments' => $departments]);
    }

    public function store(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/hospitalisations'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/hospitalisations'); return; }
        $patientLoginId = (int)($_POST['patient_login_id'] ?? 0);
        $departement = trim($_POST['departement'] ?? '');
        $chambre = trim($_POST['chambre_no'] ?? '');
        $lit = trim($_POST['lit_no'] ?? '');
        $date = trim($_POST['date_entree'] ?? '');
        $heure = trim($_POST['heure_entree'] ?? '');
        if ($patientLoginId <= 0 || ($chambre === '' && $lit === '')) { $this->redirect('/hospitalisations'); return; }

        $pdo = BaseModel::getConnection();
        $stmtP = $pdo->prepare("SELECT p.id_patient FROM Patient p JOIN Utilisateur u ON p.id_utilisateur=u.id_utilisateur JOIN Login l ON l.id_utilisateur=u.id_utilisateur WHERE l.id_login = :lid");
        $stmtP->execute(['lid' => $patientLoginId]);
        $rowP = $stmtP->fetch();
        $id_patient = $rowP['id_patient'] ?? null;
        if (!$id_patient) { $this->redirect('/hospitalisations'); return; }

        $loginId = (int)($_SESSION['user']['id'] ?? 0);
        $stmtM = $pdo->prepare("SELECT m.id_medecin FROM Login l JOIN Utilisateur u ON l.id_utilisateur=u.id_utilisateur JOIN Personnel p ON u.id_utilisateur=p.id_utilisateur JOIN Medecin m ON p.id_personnel=m.id_personnel WHERE l.id_login = :lid LIMIT 1");
        $stmtM->execute(['lid' => $loginId]);
        $rowM = $stmtM->fetch();
        $id_medecin = $rowM['id_medecin'] ?? 0;

        $date_entree = ($date !== '' && $heure !== '') ? ($date . ' ' . $heure . ':00') : date('Y-m-d H:i:s');
        $id = $this->hosp->createAdmission($id_patient, $id_medecin, $loginId, [
            'departement' => $departement,
            'chambre_no' => $chambre,
            'lit_no' => $lit,
            'date_entree' => $date_entree
        ]);
        $this->redirect('/hospitalisations');
    }

    public function show(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0; if ($id<=0) { $this->redirect('/hospitalisations'); return; }
        $h = $this->hosp->getById($id); if (!$h) { $this->redirect('/hospitalisations'); return; }
        $this->render('pages/hospitalisations/show', ['h' => $h]);
    }

    public function discharge(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/hospitalisations'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/hospitalisations'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/hospitalisations'); return; }
        $this->hosp->discharge($id);
        $this->redirect('/hospitalisations');
    }

    public function transfer(Request $request = null): void {
        if (!isset($_SESSION['user'])) { $this->redirect('/login'); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/hospitalisations'); return; }
        $csrf = $_POST['csrf_token'] ?? ''; if (!Security::validateCsrfToken($csrf)) { $this->redirect('/hospitalisations'); return; }
        $id = (int)($_POST['id'] ?? 0); if ($id<=0) { $this->redirect('/hospitalisations'); return; }
        $data = [
            'departement' => trim($_POST['departement'] ?? ''),
            'chambre_no' => trim($_POST['chambre_no'] ?? ''),
            'lit_no' => trim($_POST['lit_no'] ?? '')
        ];
        $this->hosp->transfer($id, $data);
        $this->redirect('/hospinet/hospitalisations/show?id='.$id);
    }
}
