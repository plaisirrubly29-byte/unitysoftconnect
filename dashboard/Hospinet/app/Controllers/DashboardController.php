<?php

namespace App\Controllers;

use App\Core\Request;
use App\Models\BaseModel;

class DashboardController extends BaseController
{
    protected $db;

    public function __construct()
    {
        // Initialiser seulement si l'utilisateur est connecté
        error_log("DashboardController: Construct called, user session: " . (isset($_SESSION['user']) ? 'set' : 'not set'));
        if (isset($_SESSION['user'])) {
            error_log("DashboardController: User in session - ID: " . ($_SESSION['user']['id'] ?? 'unknown'));
            $this->db = BaseModel::getConnection();
        } else {
            error_log("DashboardController: No user in session");
        }
    }

    /**
     * Affiche le tableau de bord approprié selon le rôle
     */
    public function index(Request $request = null): void
    {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            error_log("DashboardController: User not authenticated, redirecting to login");
            $this->redirect('/login');
            return;
        }

        $userId = $_SESSION['user']['id'] ?? null;
        error_log("DashboardController: User authenticated with ID " . $userId);

        if (!$userId) {
            error_log("DashboardController: User ID not found in session");
            $this->redirect('/login');
            return;
        }

        // Récupérer les infos de l'utilisateur depuis la table Login (minuscules pour compatibilité Linux/Hostinger)
        $query = "SELECT l.*, u.nom, u.prenom, u.email as user_email, u.id_utilisateur, COALESCE(r.nom, l.role) as role_name, e.nom as etablissement_nom
                 FROM login l
                 LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
                 LEFT JOIN role r ON l.id_role = r.id_role
                 LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                 WHERE l.id_login = :user_id";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$user) {
            error_log("DashboardController: User data not found for ID " . $_SESSION['user']['id']);
            $this->redirect('/login');
            return;
        }

        error_log("DashboardController: User data retrieved for " . $user['prenom'] . " " . $user['nom']);

        // Normaliser le rôle pour les comparaisons (éviter les problèmes de casse/accents/variantes)
        $roleName = $user['role_name'] ?? '';
        error_log("🔍 DIAGNOSTIC ROLE: role_name brut = '" . $roleName . "' (type: " . gettype($roleName) . ")");
        
        $isDoctor = stripos($roleName, 'medecin') !== false || stripos($roleName, 'médecin') !== false;
        $isNurse  = stripos($roleName, 'infirmier') !== false;
        $isReceptionist = stripos($roleName, 'receptionniste') !== false || stripos($roleName, 'secretaire') !== false || stripos($roleName, 'secrétaire') !== false;
        
        error_log("🔍 DIAGNOSTIC: isDoctor=" . ($isDoctor ? 'TRUE' : 'FALSE') . ", isNurse=" . ($isNurse ? 'TRUE' : 'FALSE') . ", isReceptionist=" . ($isReceptionist ? 'TRUE' : 'FALSE'));

        $dashboard = $this->getDashboardData($user);
        $aiInsights = $this->getAIInsights($user['role_name']);

        error_log("DashboardController: Dashboard data retrieved for role " . $user['role_name']);
        
        $etablissementStats = [];
        // Adapter les activités selon le rôle
        if ($isDoctor || $isNurse) {
            error_log("👨‍⚕️ DIAGNOSTIC: Branche Médecin/Infirmier détectée");
            // Pour le personnel médical, afficher seulement SES activités
            $recentActivities = $this->getUserActivities($user['id_utilisateur'], $user['id_etablissement']);
        } elseif ($isReceptionist) {
            error_log("📞 DIAGNOSTIC: Branche Réceptionniste détectée - Appel getReceptionistActivities()");
            // Pour la réceptionniste/secrétaire, afficher les activités administratives
            $recentActivities = $this->getReceptionistActivities($user['id_etablissement']);
            error_log("📞 DIAGNOSTIC: Activités récupérées = " . count($recentActivities) . " enregistrements");
        } else {
            error_log("📊 DIAGNOSTIC: Branche par défaut (Admin/Autre)");
            // Pour les admins et autres, afficher les activités de l'établissement
            $recentActivities = $this->getRecentActivities($user['id_etablissement']);
        }
        
        // Récupérer la liste des patients du médecin / infirmier
        $doctorPatients = [];
        $doctorSchedule = [];
        if ($isDoctor || $isNurse) {
            $doctorPatients = $this->getDoctorPatients($user['id_utilisateur'], $user['id_etablissement']);
            $doctorSchedule = $this->getDoctorSchedule($user['id_utilisateur'], $user['id_etablissement']);
        }
        
        error_log("DashboardController: Fetching activities for user role: " . $user['role_name'] . ", establishment ID: " . ($user['id_etablissement'] ?? 'NULL'));

        if ($user['role_name'] === 'Admin') {
            $etablissementStats = $this->getPersonnelStatsByEtablissement($user['id_etablissement']);
            error_log("DashboardController: Admin stats retrieved");
        }
        
        error_log("DashboardController: Rendering dashboard view");
        $this->render('pages/dashboard', [
            'user' => $user,
            'dashboard' => $dashboard,
            'etablissementStats' => $etablissementStats,
            'recentActivities' => $recentActivities,
            'doctorPatients' => $doctorPatients,
            'doctorSchedule' => $doctorSchedule,
            'aiInsights' => $aiInsights
        ]);
    }

    /**
     * Afficher le dashboard ultra moderne
     */
    public function ultraModern(Request $request = null): void {
        // Vérifier que l'utilisateur est connecté
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Récupérer les informations de l'utilisateur connecté
        $stmt = $this->db->prepare("SELECT u.*, l.role as role_name, e.nom as etablissement_nom, e.id_etablissement 
                                   FROM utilisateur u 
                                   JOIN login l ON u.id_utilisateur = l.id_utilisateur 
                                   LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                                   WHERE u.id_utilisateur = :user_id");
        $stmt->execute([':user_id' => $_SESSION['user']['id']]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        // Charger le bon dashboard selon le rôle
        $dashboard = $this->getDashboardData($user);

        // Récupérer les statistiques par établissement pour les admins
        $etablissementStats = [];
        $recentActivities = $this->getRecentActivities($user['id_etablissement']);

        if ($user['role_name'] === 'Admin') {
            $etablissementStats = $this->getPersonnelStatsByEtablissement($user['id_etablissement']);
        }

        // Données supplémentaires pour le dashboard ultra moderne
        $monthlyTrends = [];
        $departmentPerformance = [];
        $aiInsights = [];
        
        if ($user['role_name'] === 'Admin') {
            $monthlyTrends = $this->getMonthlyTrends();
            $departmentPerformance = $this->getDepartmentPerformance();
        }
        
        // Données vides pour remplacer les insights IA
        $aiInsights = []; // Retiré : $this->getAIInsights($user['role_name']);

        $this->render('pages/dashboard_ultra_modern', [
            'user' => $user,
            'dashboard' => $dashboard,
            'etablissementStats' => $etablissementStats,
            'recentActivities' => $recentActivities,
            'monthlyTrends' => $monthlyTrends,
            'departmentPerformance' => $departmentPerformance,
            'aiInsights' => $aiInsights
        ]);
    }

    /**
     * Planning des consultations du médecin / infirmier
     */
    private function getDoctorSchedule($userId, $establishmentId = null)
    {
        $schedule = [];

        try {
            // Récupérer l'id_medecin correspondant à l'utilisateur connecté
            $queryMed = "SELECT m.id_medecin 
                         FROM medecin m 
                         JOIN personnel per ON m.id_personnel = per.id_personnel 
                         WHERE per.id_utilisateur = :user_id
                         LIMIT 1";
            $stmtMed = $this->db->prepare($queryMed);
            $stmtMed->execute([':user_id' => $userId]);
            $medecin = $stmtMed->fetch(\PDO::FETCH_ASSOC);

            if (!$medecin || empty($medecin['id_medecin'])) {
                return [];
            }

            $idMedecin = (int)$medecin['id_medecin'];

            // Consultations à partir d'aujourd'hui (planning)
            $query = "SELECT 
                            c.id_consultation,
                            c.date_consultation,
                            p.id_patient,
                            p.prenom,
                            p.nom,
                            e.nom AS etablissement
                       FROM consultation c
                       JOIN patient p ON c.id_patient = p.id_patient
                       LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                       WHERE c.id_medecin = :medecin_id
                         AND c.date_consultation >= CURDATE()";
            $params = [':medecin_id' => $idMedecin];
            if ($establishmentId) {
                $query .= " AND c.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY c.date_consultation ASC LIMIT 10";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($rows as $row) {
                $schedule[] = [
                    'id_consultation' => (int)$row['id_consultation'],
                    'date_consultation' => $row['date_consultation'],
                    'id_patient' => (int)$row['id_patient'],
                    'prenom' => $row['prenom'],
                    'nom' => $row['nom'],
                    'etablissement' => $row['etablissement'],
                ];
            }

            return $schedule;
        } catch (\PDOException $e) {
            error_log('Erreur getDoctorSchedule: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les données du tableau de bord selon le rôle
     */
    private function getDashboardData($user)
    {
        $role = $user['role_name'];
        $establishmentId = $user['id_etablissement'];
        
        error_log("📄 DIAGNOSTIC getDashboardData: role='" . $role . "', establishmentId=" . var_export($establishmentId, true));
        
        // LOG DEBUG : Vérifier la valeur de l'établissement avec son type
        error_log("DashboardController: getDashboardData - Role: $role, establishmentId: " . var_export($establishmentId, true) . " (type: " . gettype($establishmentId) . ")");
        error_log("DashboardController: Condition check - if(establishmentId) = " . ($establishmentId ? 'TRUE' : 'FALSE'));

        $data = [
            'role' => $role,
            'establishment' => $user['etablissement_nom'],
            'stats' => [],
            'shortcuts' => []
        ];

        switch ($role) {
            case 'Admin':
                if ($establishmentId) {
                    error_log("DashboardController: Admin LOCAL detected (id_etablissement = $establishmentId) - Filtering data");
                    $data['stats'] = $this->getDirectorStats($establishmentId);
                    $data['shortcuts'] = $this->getDirectorShortcuts($establishmentId);
                } else {
                    error_log("DashboardController: Admin CENTRAL detected (no establishment) - Showing all data");
                    $data['stats'] = $this->getAdminStats();
                    $data['shortcuts'] = $this->getAdminShortcuts();
                }
                break;
            case 'Directeur':
                $data['stats'] = $this->getDirectorStats($establishmentId);
                $data['shortcuts'] = $this->getDirectorShortcuts($establishmentId);
                break;
            case 'Medecin':
            case 'Infirmier':
                $data['stats'] = $this->getStaffStats($establishmentId);
                $data['shortcuts'] = $this->getStaffShortcuts();
                break;
            case 'Receptionniste':
            case 'Secretaire':
            case 'Secrétaire':
            case 'Secretaire medicale':
            case 'Secrétaire médicale':
                error_log("✅ DIAGNOSTIC SWITCH: Cas Réceptionniste matché ! Appel getReceptionistStats() et getReceptionistShortcuts()");
                $data['stats'] = $this->getReceptionistStats($establishmentId);
                error_log("📊 DIAGNOSTIC: Stats réceptionniste = " . json_encode($data['stats']));
                $data['shortcuts'] = $this->getReceptionistShortcuts();
                error_log("🔗 DIAGNOSTIC: Shortcuts réceptionniste = " . count($data['shortcuts']) . " raccourcis");
                break;
            case 'Patient':
                $data['stats'] = $this->getPatientStats($_SESSION['user']['id']);
                $data['shortcuts'] = $this->getPatientShortcuts();
                break;
            default:
                error_log("⚠️ DIAGNOSTIC SWITCH: Aucun cas matché ! Role = '" . $role . "' - Utilisation stats/shortcuts par défaut");
                $data['stats'] = $this->getBasicStats();
                $data['shortcuts'] = [];
        }

        return $data;
    }

    /**
     * Statistiques pour l'administrateur
     */
    private function getAdminStats()
    {
        $stats = [];

        // Total des établissements ACTIFS
        $query = "SELECT COUNT(*) as total FROM etablissement WHERE statut = 'Actif'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['establishments'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Total des établissements INACTIFS
        $query = "SELECT COUNT(*) as total FROM etablissement WHERE statut = 'Inactif'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['establishments_inactive'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Total utilisateurs ACTIFS (ayant un compte login actif)
        $query = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                  FROM utilisateur u
                  JOIN login l ON u.id_utilisateur = l.id_utilisateur
                  WHERE l.statut = 'Actif'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['users'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Total utilisateurs SUSPENDUS
        $query = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                  FROM utilisateur u
                  JOIN login l ON u.id_utilisateur = l.id_utilisateur
                  WHERE l.statut = 'Suspendu'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['users_suspended'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Total patients
        $query = "SELECT COUNT(*) as total FROM patient";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['patients'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Total personnel
        $query = "SELECT COUNT(*) as total FROM personnel";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['personnel'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Données pour les graphiques
        $stats['monthly_data'] = $this->getMonthlyTrends();
        $stats['department_performance'] = $this->getDepartmentPerformance();

        return $stats;
    }

    /**
     * Statistiques pour un directeur
     */
    private function getDirectorStats($establishmentId)
    {
        $stats = [];

        // Personnel dans l'établissement
        $query = "SELECT COUNT(*) as total FROM personnel WHERE id_etablissement = :etab_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['personnel'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Patients dans l'établissement
        $query = "SELECT COUNT(*) as total FROM patient WHERE id_etablissement = :etab_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['patients'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Médecins
        $query = "SELECT COUNT(*) as total FROM medecin m 
                 JOIN personnel p ON m.id_personnel = p.id_personnel 
                 WHERE p.id_etablissement = :etab_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['doctors'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Services Médicaux ACTIFS
        $query = "SELECT COUNT(*) as total FROM services_medicaux 
                 WHERE id_etablissement = :etab_id AND statut = 'Actif'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['services'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Services Médicaux INACTIFS/FERMÉS
        $query = "SELECT COUNT(*) as total FROM services_medicaux 
                 WHERE id_etablissement = :etab_id AND statut IN ('Inactif', 'Ferme')";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['services_inactive'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Bâtiments (Infrastructures)
        $query = "SELECT COUNT(*) as total FROM infrastructures WHERE id_etablissement = :etab_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['batiments'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        return $stats;
    }

    /**
     * Statistiques pour le personnel médical (personnalisées)
     */
    private function getStaffStats($establishmentId)
    {
        $stats = [];
        $userId = $_SESSION['user']['id_utilisateur'] ?? null;
        
        if (!$userId) {
            return $stats;
        }
        
        try {
            // Récupérer l'id_medecin de l'utilisateur connecté
            $query = "SELECT m.id_medecin 
                     FROM medecin m 
                     JOIN personnel per ON m.id_personnel = per.id_personnel 
                     WHERE per.id_utilisateur = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $medecinData = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($medecinData && $medecinData['id_medecin']) {
                $idMedecin = $medecinData['id_medecin'];
                
                // Mes consultations
                $query = "SELECT COUNT(*) as total FROM consultation 
                         WHERE id_medecin = :medecin_id
                         AND date_consultation >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':medecin_id' => $idMedecin]);
                $stats['consultations'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
                
                // Mes patients suivis (patients que j'ai consultés)
                $query = "SELECT COUNT(DISTINCT id_patient) as total FROM consultation 
                         WHERE id_medecin = :medecin_id";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':medecin_id' => $idMedecin]);
                $stats['patients'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
                
                // Mes prescriptions
                $query = "SELECT COUNT(*) as total FROM prescription pr
                         JOIN consultation c ON pr.id_consultation = c.id_consultation
                         WHERE c.id_medecin = :medecin_id
                         AND pr.date_prescription >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':medecin_id' => $idMedecin]);
                $stats['prescriptions'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
                
                // Mes hospitalisations en cours
                $query = "SELECT COUNT(*) as total FROM hospitalisation 
                         WHERE id_medecin_responsable = :medecin_id
                         AND (date_sortie IS NULL OR date_sortie > NOW())";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':medecin_id' => $idMedecin]);
                $stats['hospitalisations'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
            } else {
                // Si ce n'est pas un médecin, afficher les stats générales de l'établissement
                $query = "SELECT COUNT(*) as total FROM patient WHERE id_etablissement = :etab_id";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':etab_id' => $establishmentId]);
                $stats['patients'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
            }
        } catch (\PDOException $e) {
            error_log("Erreur récupération stats personnel: " . $e->getMessage());
            // Stats par défaut en cas d'erreur
            $stats['patients'] = 0;
        }

        return $stats;
    }

    /**
     * Statistiques pour la réceptionniste / secrétaire médicale
     */
    private function getReceptionistStats($establishmentId)
    {
        $stats = [];

        try {
            // Patients enregistrés aujourd'hui
            $query = "SELECT COUNT(*) as total FROM patient 
                      WHERE DATE(date_enregistrement) = CURDATE()";
            $params = [];
            if ($establishmentId) {
                $query .= " AND id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats['patients_today'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Rendez-vous (consultations) du jour
            $query = "SELECT COUNT(*) as total FROM consultation 
                      WHERE DATE(date_consultation) = CURDATE()";
            $params = [];
            if ($establishmentId) {
                $query .= " AND id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats['appointments_today'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Admissions/Hospitalisations récentes (7 derniers jours)
            $query = "SELECT COUNT(*) as total FROM hospitalisation 
                      WHERE date_admission >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $params = [];
            if ($establishmentId) {
                $query .= " AND id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats['admissions_week'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Rendez-vous à venir (prochains 7 jours)
            $query = "SELECT COUNT(*) as total FROM consultation 
                      WHERE date_consultation BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)";
            $params = [];
            if ($establishmentId) {
                $query .= " AND id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats['appointments_upcoming'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Total patients dans l'établissement
            $query = "SELECT COUNT(*) as total FROM patient";
            $params = [];
            if ($establishmentId) {
                $query .= " WHERE id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats['patients_total'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

        } catch (\PDOException $e) {
            error_log("Erreur récupération stats réceptionniste: " . $e->getMessage());
            $stats['patients_today'] = 0;
            $stats['appointments_today'] = 0;
            $stats['admissions_week'] = 0;
            $stats['appointments_upcoming'] = 0;
            $stats['patients_total'] = 0;
        }

        return $stats;
    }

    /**
     * Statistiques pour un patient
     */
    private function getPatientStats($userId)
    {
        $stats = [];

        // Récupérer le patient et son dossier
        $query = "SELECT p.id_patient, dp.id_dossier FROM patient p 
                 LEFT JOIN dossier_patient dp ON p.id_patient = dp.id_patient 
                 WHERE p.id_utilisateur = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        $idPatient = $result['id_patient'] ?? null;
        $stats['has_file'] = $result && !empty($result['id_dossier']) ? 1 : 0;

        // Initialiser les valeurs par défaut
        $stats['consultations_total'] = 0;
        $stats['consultations_last_date'] = null;
        $stats['consultations_next_date'] = null;
        $stats['hospitalisations_current'] = 0;
        $stats['prescriptions_total'] = 0;

        if ($idPatient) {
            // Nombre total de consultations
            $query = "SELECT COUNT(*) AS total FROM consultation WHERE id_patient = :id_patient";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id_patient' => $idPatient]);
            $stats['consultations_total'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Dernière consultation
            $query = "SELECT date_consultation FROM consultation 
                      WHERE id_patient = :id_patient 
                      ORDER BY date_consultation DESC LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id_patient' => $idPatient]);
            $last = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stats['consultations_last_date'] = $last['date_consultation'] ?? null;

            // Prochaine consultation (à partir d'aujourd'hui)
            $query = "SELECT date_consultation FROM consultation 
                      WHERE id_patient = :id_patient 
                        AND date_consultation >= NOW() 
                      ORDER BY date_consultation ASC LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id_patient' => $idPatient]);
            $next = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stats['consultations_next_date'] = $next['date_consultation'] ?? null;

            // Hospitalisations en cours
            $query = "SELECT COUNT(*) AS total FROM hospitalisation 
                      WHERE id_patient = :id_patient 
                        AND (date_sortie IS NULL OR date_sortie > NOW())";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id_patient' => $idPatient]);
            $stats['hospitalisations_current'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

            // Nombre de prescriptions
            $query = "SELECT COUNT(*) AS total 
                      FROM prescription pr
                      JOIN consultation c ON pr.id_consultation = c.id_consultation
                      WHERE c.id_patient = :id_patient";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id_patient' => $idPatient]);
            $stats['prescriptions_total'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);
        }
        
        // Compter les hôpitaux disponibles
        $queryHospitals = "SELECT COUNT(*) as total FROM etablissement WHERE statut = 'Actif'";
        $stmtHospitals = $this->db->prepare($queryHospitals);
        $stmtHospitals->execute();
        $stats['total_hospitals'] = (int)($stmtHospitals->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);
        
        // Pour le moment, tous les patients peuvent accéder à tous les hôpitaux
        $stats['registered_hospitals'] = 0;

        return $stats;
    }

    /**
     * Activités récentes pour la réceptionniste / secrétaire médicale
     */
    private function getReceptionistActivities($establishmentId = null)
    {
        $activities = [];

        try {
            // 1. Patients enregistrés récemment (7 derniers jours)
            $query = "SELECT 
                        p.prenom,
                        p.nom,
                        'Secretaire' AS role,
                        e.nom AS etablissement,
                        p.date_enregistrement AS date_creation,
                        CONCAT('Patient enregistré : ', p.prenom, ' ', p.nom) AS activity_type,
                        'user-plus' AS icon
                    FROM patient p
                    LEFT JOIN etablissement e ON p.id_etablissement = e.id_etablissement
                    WHERE p.date_enregistrement >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $params = [];
            if ($establishmentId) {
                $query .= " AND p.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY p.date_enregistrement DESC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $patients = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $patients);

            // 2. Rendez-vous planifiés récemment (7 derniers jours)
            $query = "SELECT 
                        pat.prenom,
                        pat.nom,
                        'Secretaire' AS role,
                        e.nom AS etablissement,
                        c.date_consultation AS date_creation,
                        CONCAT('RDV planifié pour ', pat.prenom, ' ', pat.nom) AS activity_type,
                        'calendar-plus' AS icon
                    FROM consultation c
                    JOIN patient pat ON c.id_patient = pat.id_patient
                    LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                    WHERE c.date_consultation >= NOW()
                      AND c.date_consultation <= DATE_ADD(NOW(), INTERVAL 7 DAY)";
            $params = [];
            if ($establishmentId) {
                $query .= " AND c.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY c.date_consultation ASC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $appointments = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $appointments);

            // 3. Admissions récentes (7 derniers jours)
            $query = "SELECT 
                        p.prenom,
                        p.nom,
                        'Secretaire' AS role,
                        e.nom AS etablissement,
                        h.date_admission AS date_creation,
                        CONCAT('Admission de ', p.prenom, ' ', p.nom) AS activity_type,
                        'hospital-user' AS icon
                    FROM hospitalisation h
                    JOIN patient p ON h.id_patient = p.id_patient
                    LEFT JOIN etablissement e ON h.id_etablissement = e.id_etablissement
                    WHERE h.date_admission >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $params = [];
            if ($establishmentId) {
                $query .= " AND h.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY h.date_admission DESC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $admissions = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $admissions);

            // Trier toutes les activités par date et limiter à 6
            usort($activities, function($a, $b) {
                return strtotime($b['date_creation']) <=> strtotime($a['date_creation']);
            });

            return array_slice($activities, 0, 6);
        } catch (\PDOException $e) {
            error_log('Erreur getReceptionistActivities: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Statistiques basiques
     */
    private function getBasicStats()
    {
        return [];
    }

    /**
     * Activités récentes pour un patient connecté
     */
    private function getPatientActivities($userId, $establishmentId = null)
    {
        $activities = [];

        try {
            // Récupérer l'id_patient lié à l'utilisateur
            $queryPatient = "SELECT id_patient FROM patient WHERE id_utilisateur = :user_id LIMIT 1";
            $stmtPatient = $this->db->prepare($queryPatient);
            $stmtPatient->execute([':user_id' => $userId]);
            $patient = $stmtPatient->fetch(\PDO::FETCH_ASSOC);

            if (!$patient || empty($patient['id_patient'])) {
                return [];
            }

            $idPatient = (int)$patient['id_patient'];

            // 1. Consultations récentes du patient
            $query = "SELECT 
                        doc_u.prenom,
                        doc_u.nom,
                        'Consultation' AS role,
                        e.nom AS etablissement,
                        c.date_consultation AS date_creation,
                        CONCAT('Consultation avec Dr ', doc_u.prenom, ' ', doc_u.nom) AS activity_type,
                        'notes-medical' AS icon
                    FROM consultation c
                    LEFT JOIN medecin m ON c.id_medecin = m.id_medecin
                    LEFT JOIN personnel per ON m.id_personnel = per.id_personnel
                    LEFT JOIN utilisateur doc_u ON per.id_utilisateur = doc_u.id_utilisateur
                    LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                    WHERE c.id_patient = :id_patient
                      AND c.date_consultation >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
            $params = [':id_patient' => $idPatient];
            if ($establishmentId) {
                $query .= " AND c.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY c.date_consultation DESC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $consultations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $consultations);

            // 2. Prescriptions reçues
            $query = "SELECT 
                        doc_u.prenom,
                        doc_u.nom,
                        'Prescription' AS role,
                        e.nom AS etablissement,
                        pr.date_prescription AS date_creation,
                        CONCAT('Prescription reçue de Dr ', doc_u.prenom, ' ', doc_u.nom) AS activity_type,
                        'prescription-bottle-alt' AS icon
                    FROM prescription pr
                    JOIN consultation c ON pr.id_consultation = c.id_consultation
                    LEFT JOIN medecin m ON c.id_medecin = m.id_medecin
                    LEFT JOIN personnel per ON m.id_personnel = per.id_personnel
                    LEFT JOIN utilisateur doc_u ON per.id_utilisateur = doc_u.id_utilisateur
                    LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                    WHERE c.id_patient = :id_patient
                      AND pr.date_prescription >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
            $params = [':id_patient' => $idPatient];
            if ($establishmentId) {
                $query .= " AND c.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY pr.date_prescription DESC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $prescriptions = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $prescriptions);

            // 3. Hospitalisations récentes
            $query = "SELECT 
                        'Hospitalisation' AS prenom,
                        '' AS nom,
                        'Hospitalisation' AS role,
                        e.nom AS etablissement,
                        h.date_admission AS date_creation,
                        CONCAT('Hospitalisation à ', e.nom) AS activity_type,
                        'bed' AS icon
                    FROM hospitalisation h
                    LEFT JOIN etablissement e ON h.id_etablissement = e.id_etablissement
                    WHERE h.id_patient = :id_patient
                      AND h.date_admission >= DATE_SUB(NOW(), INTERVAL 180 DAY)";
            $params = [':id_patient' => $idPatient];
            if ($establishmentId) {
                $query .= " AND h.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $query .= " ORDER BY h.date_admission DESC LIMIT 5";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $hospitalisations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $hospitalisations);

            // Trier et limiter à 6 activités
            usort($activities, function($a, $b) {
                return strtotime($b['date_creation']) <=> strtotime($a['date_creation']);
            });

            return array_slice($activities, 0, 6);
        } catch (\PDOException $e) {
            error_log('Erreur getPatientActivities: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Insights IA
     */
    private function getAIInsights($userRole)
    {
        $insights = [];
        
        // Récupérer les insights basés sur le rôle de l'utilisateur
        switch ($userRole) {
            case 'Admin':
                // Pour les administrateurs, vérifier les tendances globales
                $insights = [
                    [
                        'type' => 'anomaly',
                        'title' => 'Augmentation inhabituelle des admissions',
                        'description' => '35% d\'augmentation des admissions en pédiatrie cette semaine comparé à la moyenne mensuelle.',
                        'priority' => 'high',
                        'action' => 'Considérer l\'allocation de ressources supplémentaires'
                    ],
                    [
                        'type' => 'forecast',
                        'title' => 'Prévision de stocks médicaux',
                        'description' => 'Les stocks de pansements seront épuisés dans 3 jours selon les tendances actuelles.',
                        'priority' => 'critical',
                        'action' => 'Commander immédiatement des fournitures'
                    ],
                    [
                        'type' => 'recommendation',
                        'title' => 'Optimisation des horaires',
                        'description' => 'Les données montrent une baisse d\'efficacité des équipes après 17h.',
                        'priority' => 'medium',
                        'action' => 'Réviser les horaires de fin de service'
                    ]
                ];
                break;
                
            case 'Directeur':
                // Pour les directeurs, vérifier les tendances de leur établissement
                $insights = [
                    [
                        'type' => 'anomaly',
                        'title' => 'Variation des performances du personnel',
                        'description' => 'Certaines équipes montrent une baisse de productivité de 15% cette semaine.',
                        'priority' => 'high',
                        'action' => 'Organiser une réunion d\'équipe pour identifier les causes'
                    ],
                    [
                        'type' => 'forecast',
                        'title' => 'Prévision de budget',
                        'description' => 'Le budget mensuel est à 85% de sa capacité. Prévoir des ajustements pour le mois prochain.',
                        'priority' => 'medium',
                        'action' => 'Préparer un rapport détaillé pour la direction'
                    ]
                ];
                break;
                
            case 'Medecin':
            case 'Infirmier':
                // Pour le personnel médical, vérifier les tendances de leur service
                $insights = [
                    [
                        'type' => 'recommendation',
                        'title' => 'Optimisation des tâches',
                        'description' => 'Les données montrent que certaines tâches répétitives peuvent être automatisées.',
                        'priority' => 'medium',
                        'action' => 'Identifier les processus candidats à l\'automatisation'
                    ]
                ];
                break;
                
            default:
                // Pour les autres rôles, fournir des insights généraux
                $insights = [
                    [
                        'type' => 'recommendation',
                        'title' => 'Amélioration de l\'expérience utilisateur',
                        'description' => 'Des mises à jour sont disponibles pour améliorer votre expérience.',
                        'priority' => 'low',
                        'action' => 'Consulter les nouveautés dans les paramètres'
                    ]
                ];
        }
        
        return $insights;
    }

    /**
     * API pour récupérer les données de dashboard en temps réel
     */
    public function apiData(Request $request = null): void {
        // Vérifier que l'utilisateur est connecté
        if (!isset($_SESSION['user'])) {
            $this->json(['error' => 'Non authentifié'], 401);
            return;
        }
        
        // Récupérer les informations de l'utilisateur connecté
        $stmt = $this->db->prepare("SELECT u.*, l.role as role_name, e.nom as etablissement_nom, e.id_etablissement 
                                   FROM Utilisateur u 
                                   JOIN Login l ON u.id_utilisateur = l.id_utilisateur 
                                   LEFT JOIN Etablissement e ON l.id_etablissement = e.id_etablissement
                                   WHERE u.id_utilisateur = :user_id");
        $stmt->execute([':user_id' => $_SESSION['user']['id']]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        $dashboard = $this->getDashboardData($user);
        $monthlyTrends = [];
        $departmentPerformance = [];
        $aiInsights = [];

        if ($user['role_name'] === 'Admin') {
            $monthlyTrends = $this->getMonthlyTrends();
            $departmentPerformance = $this->getDepartmentPerformance();
        }

        $aiInsights = []; // Retiré : $this->getAIInsights($user['role_name']);

        $this->json([
            'user' => $user,
            'dashboard' => $dashboard,
            'monthlyTrends' => $monthlyTrends,
            'departmentPerformance' => $departmentPerformance,
            'aiInsights' => $aiInsights
        ]);
    }

    /**
     * Tendances mensuelles
     */
    private function getMonthlyTrends()
    {
        // Données simulées car le schéma actuel ne supporte pas encore le suivi financier complet
        return [
            ['month' => 'Jan', 'patients' => 120, 'revenue' => 45000],
            ['month' => 'Fév', 'patients' => 135, 'revenue' => 52000],
            ['month' => 'Mar', 'patients' => 142, 'revenue' => 58000],
            ['month' => 'Avr', 'patients' => 158, 'revenue' => 62000],
            ['month' => 'Mai', 'patients' => 165, 'revenue' => 68000],
            ['month' => 'Juin', 'patients' => 178, 'revenue' => 75000]
        ];
    }

    /**
     * Performance par département
     */
    private function getDepartmentPerformance()
    {
        // Données simulées pour les performances
        return [
            ['department' => 'Cardiologie', 'performance' => 92, 'color' => '#DC3545'],
            ['department' => 'Pédiatrie', 'performance' => 88, 'color' => '#007BFF'],
            ['department' => 'Orthopédie', 'performance' => 85, 'color' => '#28A745'],
            ['department' => 'Neurologie', 'performance' => 78, 'color' => '#FFC107'],
            ['department' => 'Urgences', 'performance' => 95, 'color' => '#17A2B8']
        ];
    }

    /**
     * Statistiques du personnel par établissement
     */
    private function getPersonnelStatsByEtablissement($establishmentId = null)
    {
        $query = "SELECT e.nom as etablissement, e.type, COUNT(*) as count
                 FROM personnel p
                 LEFT JOIN login l ON p.id_utilisateur = l.id_utilisateur
                 LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                 WHERE l.statut = 'Actif'";
        
        $params = [];
        if ($establishmentId) {
            $query .= " AND l.id_etablissement = :etab_id";
            $params[':etab_id'] = $establishmentId;
        }

        $query .= " GROUP BY l.id_etablissement
                 ORDER BY count DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Récupère les activités personnelles d'un utilisateur (médecin/infirmier)
     */
    private function getUserActivities($userId, $establishmentId = null)
    {
        $activities = [];
        
        // 1. Consultations effectuées par le médecin
        $query = "SELECT 
                    p.prenom,
                    p.nom,
                    'Medecin' as role,
                    e.nom as etablissement,
                    c.date_consultation as date_creation,
                    CONCAT('Consultation de ', p.prenom, ' ', p.nom) as activity_type,
                    'notes-medical' as icon
                FROM consultation c
                JOIN patient p ON c.id_patient = p.id_patient
                LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                WHERE c.id_medecin = (
                    SELECT m.id_medecin 
                    FROM medecin m 
                    JOIN personnel per ON m.id_personnel = per.id_personnel 
                    WHERE per.id_utilisateur = :user_id 
                    LIMIT 1
                )
                AND c.date_consultation >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $params = [':user_id' => $userId];
        if ($establishmentId) {
            $query .= " AND c.id_etablissement = :etab_id";
            $params[':etab_id'] = $establishmentId;
        }
        
        $query .= " ORDER BY c.date_consultation DESC LIMIT 10";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $consultations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $consultations);
        } catch (\PDOException $e) {
            error_log("Erreur récupération consultations: " . $e->getMessage());
        }
        
        // 2. Prescriptions récentes
        $query = "SELECT 
                    pat.prenom,
                    pat.nom,
                    'Medecin' as role,
                    e.nom as etablissement,
                    pr.date_prescription as date_creation,
                    CONCAT('Prescription pour ', pat.prenom, ' ', pat.nom) as activity_type,
                    'prescription-bottle-alt' as icon
                FROM prescription pr
                JOIN consultation c ON pr.id_consultation = c.id_consultation
                JOIN patient pat ON c.id_patient = pat.id_patient
                LEFT JOIN etablissement e ON c.id_etablissement = e.id_etablissement
                WHERE c.id_medecin = (
                    SELECT m.id_medecin 
                    FROM medecin m 
                    JOIN personnel per ON m.id_personnel = per.id_personnel 
                    WHERE per.id_utilisateur = :user_id 
                    LIMIT 1
                )
                AND pr.date_prescription >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $params = [':user_id' => $userId];
        if ($establishmentId) {
            $query .= " AND c.id_etablissement = :etab_id";
            $params[':etab_id'] = $establishmentId;
        }
        
        $query .= " ORDER BY pr.date_prescription DESC LIMIT 5";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $prescriptions = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $prescriptions);
        } catch (\PDOException $e) {
            error_log("Erreur récupération prescriptions: " . $e->getMessage());
        }
        
        // 3. Hospitalisations gérées
        $query = "SELECT 
                    p.prenom,
                    p.nom,
                    'Medecin' as role,
                    e.nom as etablissement,
                    h.date_admission as date_creation,
                    CONCAT('Hospitalisation de ', p.prenom, ' ', p.nom) as activity_type,
                    'bed' as icon
                FROM hospitalisation h
                JOIN patient p ON h.id_patient = p.id_patient
                LEFT JOIN etablissement e ON h.id_etablissement = e.id_etablissement
                WHERE h.id_medecin_responsable = (
                    SELECT m.id_medecin 
                    FROM medecin m 
                    JOIN personnel per ON m.id_personnel = per.id_personnel 
                    WHERE per.id_utilisateur = :user_id 
                    LIMIT 1
                )
                AND h.date_admission >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $params = [':user_id' => $userId];
        if ($establishmentId) {
            $query .= " AND h.id_etablissement = :etab_id";
            $params[':etab_id'] = $establishmentId;
        }
        
        $query .= " ORDER BY h.date_admission DESC LIMIT 5";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $hospitalisations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $activities = array_merge($activities, $hospitalisations);
        } catch (\PDOException $e) {
            error_log("Erreur récupération hospitalisations: " . $e->getMessage());
        }
        
        // Trier toutes les activités par date et limiter à 6
        usort($activities, function($a, $b) {
            return strtotime($b['date_creation']) - strtotime($a['date_creation']);
        });
        
        return array_slice($activities, 0, 6);
    }

    /**
     * Récupère les activités récentes filtrées par établissement si nécessaire
     */
    private function getRecentActivities($establishmentId = null)
    {
        $query = "SELECT 
                    u.prenom,
                    u.nom,
                    l.role,
                    e.nom as etablissement,
                    l.date_creation,
                    CASE 
                        WHEN l.role = 'Admin' THEN 'Administrateur ajouté'
                        WHEN l.role = 'Medecin' THEN 'Médecin ajouté'
                        WHEN l.role = 'Infirmier' THEN 'Infirmier ajouté'
                        WHEN l.role = 'Patient' THEN 'Patient ajouté'
                        ELSE 'Utilisateur ajouté'
                    END as activity_type,
                    CASE 
                        WHEN l.role = 'Admin' THEN 'user-shield'
                        WHEN l.role = 'Medecin' THEN 'user-md'
                        WHEN l.role = 'Infirmier' THEN 'user-nurse'
                        WHEN l.role = 'Patient' THEN 'user-injured'
                        ELSE 'user'
                    END as icon
                FROM login l
                JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
                LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                WHERE l.date_creation >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND l.statut = 'Actif'";
        
        $params = [];
        if ($establishmentId) {
            $query .= " AND l.id_etablissement = :etab_id";
            $params[':etab_id'] = $establishmentId;
        }

        $query .= " ORDER BY l.date_creation DESC LIMIT 6";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }
    
    /**
     * Récupère la liste des patients du médecin / infirmier
     */
    private function getDoctorPatients($userId, $establishmentId = null)
    {
        $patients = [];

        try {
            // Récupérer l'id_medecin correspondant à l'utilisateur connecté
            $queryMed = "SELECT m.id_medecin 
                         FROM medecin m 
                         JOIN personnel per ON m.id_personnel = per.id_personnel 
                         WHERE per.id_utilisateur = :user_id
                         LIMIT 1";
            $stmtMed = $this->db->prepare($queryMed);
            $stmtMed->execute([':user_id' => $userId]);
            $medecin = $stmtMed->fetch(\PDO::FETCH_ASSOC);

            if (!$medecin || empty($medecin['id_medecin'])) {
                return [];
            }

            $idMedecin = (int)$medecin['id_medecin'];

            // 1) Patients en consultation aujourd'hui
            $queryConsult = "SELECT 
                                p.id_patient,
                                p.prenom,
                                p.nom,
                                c.date_consultation,
                                'Consultation du jour' AS contexte,
                                'En consultation' AS statut
                             FROM consultation c
                             JOIN patient p ON c.id_patient = p.id_patient
                             WHERE c.id_medecin = :medecin_id
                               AND DATE(c.date_consultation) = CURDATE()";
            $params = [':medecin_id' => $idMedecin];
            if ($establishmentId) {
                $queryConsult .= " AND c.id_etablissement = :etab_id";
                $params[':etab_id'] = $establishmentId;
            }
            $queryConsult .= " ORDER BY c.date_consultation DESC";

            $stmt = $this->db->prepare($queryConsult);
            $stmt->execute($params);
            $consultations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($consultations as $row) {
                $patients[] = [
                    'id_patient' => (int)$row['id_patient'],
                    'prenom' => $row['prenom'],
                    'nom' => $row['nom'],
                    'contexte' => $row['contexte'],
                    'statut' => $row['statut'],
                    'date_reference' => $row['date_consultation'],
                ];
            }

            // 2) Patients hospitalisés pris en charge par le médecin
            $queryHosp = "SELECT 
                              p.id_patient,
                              p.prenom,
                              p.nom,
                              h.date_admission,
                              'Hospitalisation' AS contexte,
                              CASE 
                                  WHEN h.date_sortie IS NULL THEN 'Hospitalisé'
                                  ELSE 'Sortie planifiée'
                              END AS statut
                           FROM hospitalisation h
                           JOIN patient p ON h.id_patient = p.id_patient
                           WHERE h.id_medecin_responsable = :medecin_id
                             AND (h.date_sortie IS NULL OR h.date_sortie >= CURDATE())";
            $paramsHosp = [':medecin_id' => $idMedecin];
            if ($establishmentId) {
                $queryHosp .= " AND h.id_etablissement = :etab_id";
                $paramsHosp[':etab_id'] = $establishmentId;
            }
            $queryHosp .= " ORDER BY h.date_admission DESC";

            $stmt = $this->db->prepare($queryHosp);
            $stmt->execute($paramsHosp);
            $hospitalisations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($hospitalisations as $row) {
                $patients[] = [
                    'id_patient' => (int)$row['id_patient'],
                    'prenom' => $row['prenom'],
                    'nom' => $row['nom'],
                    'contexte' => $row['contexte'],
                    'statut' => $row['statut'],
                    'date_reference' => $row['date_admission'],
                ];
            }

            // Trier les patients par date de référence (la plus récente en premier)
            usort($patients, function($a, $b) {
                return strtotime($b['date_reference']) <=> strtotime($a['date_reference']);
            });

            return $patients;
        } catch (\PDOException $e) {
            error_log('Erreur getDoctorPatients: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Raccourcis pour l'administrateur
     */
    private function getAdminShortcuts()
    {
        $shortcuts = [];

        if (true) {
            $shortcuts[] = [
                'title' => 'Utilisateurs',
                'icon' => 'fa-users',
                'color' => 'primary',
                'url' => $this->url('/users'),
                'badge' => null
            ];
        }

        if (true) {
            $shortcuts[] = [
                'title' => 'Établissements',
                'icon' => 'fa-hospital',
                'color' => 'success',
                'url' => $this->url('/etablissements'),
                'badge' => null
            ];
        }

        if (true) {
            $shortcuts[] = [
                'title' => 'Patients',
                'icon' => 'fa-bed',
                'color' => 'warning',
                'url' => $this->url('/patients'),
                'badge' => null
            ];
        }

        // Nouveaux raccourcis demandés
        if (true) {
            $shortcuts[] = [
                'title' => 'Services médicaux',
                'icon' => 'fa-procedures',
                'color' => 'info',
                'url' => $this->url('/services-medicaux'),
                'badge' => null
            ];
        }

        if (true) {
            $shortcuts[] = [
                'title' => 'Bâtiments',
                'icon' => 'fa-building',
                'color' => 'secondary',
                'url' => $this->url('/batiments'),
                'badge' => null
            ];
        }

        if (true) {
            $shortcuts[] = [
                'title' => 'Personnel',
                'icon' => 'fa-user-md',
                'color' => 'danger',
                'url' => $this->url('/personnel'),
                'badge' => null
            ];
        }

        return $shortcuts;
    }

    /**
     * Raccourcis pour un directeur
     */
    private function getDirectorShortcuts($establishmentId = null)
    {
        $shortcuts = [];
        $etabId = $establishmentId ?: ($_SESSION['user']['id_etablissement'] ?? 0);

        $shortcuts[] = [
            'title' => 'Ma Structure',
            'icon' => 'fa-sitemap',
            'color' => 'primary',
            'url' => $this->url('/hopital/' . $etabId . '/structure'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Mes Services',
            'icon' => 'fa-procedures',
            'color' => 'info',
            'url' => $this->url('/hopital/' . $etabId . '/services-medicaux'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Mes Bâtiments',
            'icon' => 'fa-building',
            'color' => 'secondary',
            'url' => $this->url('/hopital/' . $etabId . '/batiments'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Mon Personnel',
            'icon' => 'fa-stethoscope',
            'color' => 'success',
            'url' => $this->url('/hopital/' . $etabId . '/personnel'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Mes Patients',
            'icon' => 'fa-bed',
            'color' => 'warning',
            'url' => $this->url('/hopital/' . $etabId . '/patients'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Consultations',
            'icon' => 'fa-notes-medical',
            'color' => 'danger',
            'url' => $this->url('/hopital/' . $etabId . '/consultations'),
            'badge' => null
        ];

        return $shortcuts;
    }

    /**
     * Raccourcis pour le personnel médical
     */
    private function getStaffShortcuts()
    {
        $shortcuts = [];

        if (true) {
            $shortcuts[] = [
                'title' => 'Patients',
                'icon' => 'fa-bed',
                'color' => 'warning',
                'url' => $this->url('/patients'),
                'badge' => null
            ];
        }

        return $shortcuts;
    }

    /**
     * Raccourcis pour la réceptionniste/secrétaire médicale
     */
    private function getReceptionistShortcuts()
    {
        $shortcuts = [];

        // Enregistrer un nouveau patient
        $shortcuts[] = [
            'title' => 'Enregistrer un patient',
            'icon' => 'fa-user-plus',
            'color' => 'success',
            'url' => $this->url('/patients/create'),
            'badge' => null
        ];

        // Liste des patients
        $shortcuts[] = [
            'title' => 'Liste des patients',
            'icon' => 'fa-users',
            'color' => 'primary',
            'url' => $this->url('/patients'),
            'badge' => null
        ];

        // Planifier un rendez-vous
        $shortcuts[] = [
            'title' => 'Planifier un RDV',
            'icon' => 'fa-calendar-plus',
            'color' => 'info',
            'url' => $this->url('/consultations/create'),
            'badge' => null
        ];

        // Admissions
        $shortcuts[] = [
            'title' => 'Admissions',
            'icon' => 'fa-hospital-user',
            'color' => 'warning',
            'url' => $this->url('/hospitalisations'),
            'badge' => null
        ];

        return $shortcuts;
    }

    /**
     * Raccourcis pour un patient
     */
    private function getPatientShortcuts()
    {
        $shortcuts = [];

        $shortcuts[] = [
            'title' => 'Tous les Hôpitaux',
            'icon' => 'fa-hospital',
            'color' => 'success',
            'url' => $this->url('/hospitals'),
            'badge' => null
        ];

        $shortcuts[] = [
            'title' => 'Mon Profil',
            'icon' => 'fa-user',
            'color' => 'info',
            'url' => $this->url('/profile'),
            'badge' => null
        ];

        return $shortcuts;
    }

    /**
     * Affiche la page de profil de l'utilisateur
     */
    public function profile(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            error_log("ProfileController: User not authenticated, redirecting to login");
            $this->redirect('/login');
            return;
        }

        $userId = $_SESSION['user']['id'] ?? null;
        error_log("ProfileController: User authenticated with ID " . $userId);

        if (!$userId) {
            error_log("ProfileController: User ID not found in session");
            $this->redirect('/login');
            return;
        }

        // Récupérer les infos de l'utilisateur depuis la table Login
        $query = "SELECT l.*, u.nom, u.prenom, u.email as user_email, u.telephone, u.date_naissance, COALESCE(r.nom, l.role) as role_name, e.nom as etablissement_nom
                 FROM login l
                 LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
                 LEFT JOIN role r ON l.id_role = r.id_role
                 LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                 WHERE l.id_login = :user_id";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $userDetails = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$userDetails) {
            error_log("ProfileController: User data not found for ID " . $_SESSION['user']['id']);
            $this->redirect('/login');
            return;
        }

        error_log("ProfileController: User data retrieved for " . $userDetails['prenom'] . " " . $userDetails['nom']);

        // Données à passer à la vue
        $data = [
            'userSession' => $_SESSION['user'],
            'userDetails' => $userDetails
        ];

        $this->render('pages/profile', $data, 'Profil - HospiNet');
    }
}
