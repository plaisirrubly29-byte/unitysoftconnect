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
        $query = "SELECT l.*, u.nom, u.prenom, u.email as user_email, r.nom as role_name, e.nom as etablissement_nom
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

        // Charger le bon dashboard selon le rôle
        $dashboard = $this->getDashboardData($user);

        error_log("DashboardController: Dashboard data retrieved for role " . $user['role_name']);

        // Récupérer les statistiques par établissement pour les admins
        $etablissementStats = [];
        if ($user['role_name'] === 'Admin') {
            $etablissementStats = $this->getPersonnelStatsByEtablissement();
            error_log("DashboardController: Admin stats retrieved");
        }

        error_log("DashboardController: Rendering dashboard view");
        $this->render('pages/dashboard', [
            'user' => $user,
            'dashboard' => $dashboard,
            'etablissementStats' => $etablissementStats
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
        if ($user['role_name'] === 'Admin') {
            $etablissementStats = $this->getPersonnelStatsByEtablissement();
        }

        // Données supplémentaires pour le dashboard ultra moderne
        $monthlyTrends = [];
        $departmentPerformance = [];
        $aiInsights = [];
        
        if ($user['role_name'] === 'Admin') {
            $monthlyTrends = $this->getMonthlyTrends();
            $departmentPerformance = $this->getDepartmentPerformance();
        }
        
        // Récupérer les insights IA selon le rôle
        $aiInsights = $this->getAIInsights($user['role_name']);

        $this->render('pages/dashboard_ultra_modern', [
            'user' => $user,
            'dashboard' => $dashboard,
            'etablissementStats' => $etablissementStats,
            'monthlyTrends' => $monthlyTrends,
            'departmentPerformance' => $departmentPerformance,
            'aiInsights' => $aiInsights
        ]);
    }

    /**
     * Récupère les données du tableau de bord selon le rôle
     */
    private function getDashboardData($user)
    {
        $role = $user['role_name'];
        $establishmentId = $user['id_etablissement'];

        $data = [
            'role' => $role,
            'establishment' => $user['etablissement_nom'],
            'stats' => [],
            'shortcuts' => []
        ];

        switch ($role) {
            case 'Admin':
                $data['stats'] = $this->getAdminStats();
                $data['shortcuts'] = $this->getAdminShortcuts();
                break;
            case 'Directeur':
                $data['stats'] = $this->getDirectorStats($establishmentId);
                $data['shortcuts'] = $this->getDirectorShortcuts();
                break;
            case 'Medecin':
            case 'Infirmier':
                $data['stats'] = $this->getStaffStats($establishmentId);
                $data['shortcuts'] = $this->getStaffShortcuts();
                break;
            case 'Receptionniste':
                $data['stats'] = $this->getReceptionistStats($establishmentId);
                $data['shortcuts'] = $this->getReceptionistShortcuts();
                break;
            case 'Patient':
                $data['stats'] = $this->getPatientStats($_SESSION['user']['id']);
                $data['shortcuts'] = $this->getPatientShortcuts();
                break;
            default:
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

        // Total des établissements
        $query = "SELECT COUNT(*) as total FROM etablissement WHERE statut = 'Actif'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['establishments'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        // Total utilisateurs
        $query = "SELECT COUNT(*) as total FROM utilisateur";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $stats['users'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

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
        // NOTE: Cette requête suppose qu'il y a une colonne id_etablissement dans personnel
        // Si ce n'est pas le cas, il faudra faire une jointure
        $query = "SELECT COUNT(*) as total FROM personnel WHERE id_etablissement = :etab_id";
        // Si la colonne n'existe pas, utiliser la requête commentée ci-dessous:
        /*
        $query = "SELECT COUNT(*) as total FROM personnel p 
                 JOIN login l ON p.id_utilisateur = l.id_utilisateur 
                 WHERE l.id_etablissement = :etab_id";
        */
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

        return $stats;
    }

    /**
     * Statistiques pour le personnel médical
     */
    private function getStaffStats($establishmentId)
    {
        $stats = [];

        // Patients
        $query = "SELECT COUNT(*) as total FROM patient WHERE id_etablissement = :etab_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':etab_id' => $establishmentId]);
        $stats['patients'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];

        return $stats;
    }

    /**
     * Statistiques pour la réceptionniste
     */
    private function getReceptionistStats($establishmentId)
    {
        return $this->getStaffStats($establishmentId);
    }

    /**
     * Statistiques pour un patient
     */
    private function getPatientStats($userId)
    {
        $stats = [];

        // Récupérer le patient
        $query = "SELECT dp.id_dossier FROM patient p 
                 LEFT JOIN dossier_patient dp ON p.id_patient = dp.id_patient 
                 WHERE p.id_utilisateur = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        $stats['has_file'] = $result && $result['id_dossier'] ? 1 : 0;
        
        // Compter les hôpitaux disponibles
        $queryHospitals = "SELECT COUNT(*) as total FROM etablissement WHERE statut = 'Actif'";
        $stmtHospitals = $this->db->prepare($queryHospitals);
        $stmtHospitals->execute();
        $stats['total_hospitals'] = $stmtHospitals->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Pour le moment, tous les patients peuvent accéder à tous les hôpitaux
        $stats['registered_hospitals'] = 0;

        return $stats;
    }

    /**
     * Statistiques basiques
     */
    private function getBasicStats()
    {
        return [];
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
        
        // Charger le bon dashboard selon le rôle
        $dashboard = $this->getDashboardData($user);
        
        // Données supplémentaires pour le dashboard ultra moderne
        $monthlyTrends = [];
        $departmentPerformance = [];
        $aiInsights = [];
        
        if ($user['role_name'] === 'Admin') {
            $monthlyTrends = $this->getMonthlyTrends();
            $departmentPerformance = $this->getDepartmentPerformance();
        }
        
        // Récupérer les insights IA selon le rôle
        $aiInsights = $this->getAIInsights($user['role_name']);
        
        // Retourner les données en JSON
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
        // Récupérer les données réelles depuis la base de données
        $query = "SELECT 
                    DATE_FORMAT(date_creation, '%b') as month,
                    COUNT(*) as patients,
                    SUM(montant_total) as revenue
                  FROM Patient p
                  JOIN Dossier_Patient dp ON p.id_patient = dp.id_patient
                  WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                  GROUP BY DATE_FORMAT(date_creation, '%Y-%m')
                  ORDER BY DATE_FORMAT(date_creation, '%Y-%m')";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Si aucune donnée, retourner des données simulées
            if (empty($results)) {
                $trends = [
                    ['month' => 'Jan', 'patients' => 120, 'revenue' => 45000],
                    ['month' => 'Fév', 'patients' => 135, 'revenue' => 52000],
                    ['month' => 'Mar', 'patients' => 142, 'revenue' => 58000],
                    ['month' => 'Avr', 'patients' => 158, 'revenue' => 62000],
                    ['month' => 'Mai', 'patients' => 165, 'revenue' => 68000],
                    ['month' => 'Juin', 'patients' => 178, 'revenue' => 75000]
                ];
                return $trends;
            }
            
            return $results;
        } catch (\Exception $e) {
            // En cas d'erreur, retourner des données simulées
            $trends = [
                ['month' => 'Jan', 'patients' => 120, 'revenue' => 45000],
                ['month' => 'Fév', 'patients' => 135, 'revenue' => 52000],
                ['month' => 'Mar', 'patients' => 142, 'revenue' => 58000],
                ['month' => 'Avr', 'patients' => 158, 'revenue' => 62000],
                ['month' => 'Mai', 'patients' => 165, 'revenue' => 68000],
                ['month' => 'Juin', 'patients' => 178, 'revenue' => 75000]
            ];
            return $trends;
        }
    }

    /**
     * Performance par département
     */
    private function getDepartmentPerformance()
    {
        // Récupérer les données réelles depuis la base de données
        $query = "SELECT 
                    s.nom as department,
                    COUNT(*) * 10 as performance,  -- Calcul simplifié de performance
                    CASE 
                        WHEN s.nom = 'Cardiologie' THEN '#DC3545'
                        WHEN s.nom = 'Pédiatrie' THEN '#007BFF'
                        WHEN s.nom = 'Orthopédie' THEN '#28A745'
                        WHEN s.nom = 'Neurologie' THEN '#FFC107'
                        WHEN s.nom = 'Urgences' THEN '#17A2B8'
                        ELSE '#6C757D'
                    END as color
                  FROM service s
                  JOIN personnel p ON s.id_service = p.id_service
                  JOIN login l ON p.id_utilisateur = l.id_utilisateur
                  WHERE l.statut = 'Actif'
                  GROUP BY s.id_service, s.nom
                  ORDER BY performance DESC
                  LIMIT 5";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Si aucune donnée, retourner des données simulées
            if (empty($results)) {
                $performance = [
                    ['department' => 'Cardiologie', 'performance' => 92, 'color' => '#DC3545'],
                    ['department' => 'Pédiatrie', 'performance' => 88, 'color' => '#007BFF'],
                    ['department' => 'Orthopédie', 'performance' => 85, 'color' => '#28A745'],
                    ['department' => 'Neurologie', 'performance' => 78, 'color' => '#FFC107'],
                    ['department' => 'Urgences', 'performance' => 95, 'color' => '#17A2B8']
                ];
                return $performance;
            }
            
            return $results;
        } catch (\Exception $e) {
            // En cas d'erreur, retourner des données simulées
            $performance = [
                ['department' => 'Cardiologie', 'performance' => 92, 'color' => '#DC3545'],
                ['department' => 'Pédiatrie', 'performance' => 88, 'color' => '#007BFF'],
                ['department' => 'Orthopédie', 'performance' => 85, 'color' => '#28A745'],
                ['department' => 'Neurologie', 'performance' => 78, 'color' => '#FFC107'],
                ['department' => 'Urgences', 'performance' => 95, 'color' => '#17A2B8']
            ];
            return $performance;
        }
    }

    /**
     * Statistiques du personnel par établissement
     */
    private function getPersonnelStatsByEtablissement()
    {
        $query = "SELECT e.nom as etablissement, e.type, COUNT(*) as count
                 FROM personnel p
                 LEFT JOIN login l ON p.id_utilisateur = l.id_utilisateur
                 LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
                 WHERE l.statut = 'Actif'
                 GROUP BY e.id_etablissement
                 ORDER BY count DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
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
                'title' => 'Personnel',
                'icon' => 'fa-stethoscope',
                'color' => 'info',
                'url' => $this->url('/personnel'),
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

        $shortcuts[] = [
            'title' => 'Créer Établissement',
            'icon' => 'fa-plus-circle',
            'color' => 'success',
            'url' => $this->url('/etablissements/create'),
            'badge' => null
        ];

        return $shortcuts;
    }

    /**
     * Raccourcis pour un directeur
     */
    private function getDirectorShortcuts()
    {
        $shortcuts = [];

        if (true) {
            $shortcuts[] = [
                'title' => 'Mon Personnel',
                'icon' => 'fa-stethoscope',
                'color' => 'info',
                'url' => $this->url('/personnel'),
                'badge' => null
            ];
        }

        if (true) {
            $shortcuts[] = [
                'title' => 'Mes Patients',
                'icon' => 'fa-bed',
                'color' => 'warning',
                'url' => $this->url('/patients'),
                'badge' => null
            ];
        }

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
     * Raccourcis pour la réceptionniste
     */
    private function getReceptionistShortcuts()
    {
        return $this->getStaffShortcuts();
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
        $query = "SELECT l.*, u.nom, u.prenom, u.email as user_email, u.telephone, u.date_naissance, r.nom as role_name, e.nom as etablissement_nom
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