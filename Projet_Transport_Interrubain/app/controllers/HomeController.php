<?php
// Home Controller for TransInter Platform

require_once __DIR__ . '/BaseController.php';

class HomeController extends BaseController
{
    /* =====================
       PAGE D'ACCUEIL
    ===================== */
    public function index()
    {
        $stats = $this->getStatistics();
        $companies = $this->getActiveCompanies();

        $this->renderView('home', [
            'stats' => $stats,
            'companies' => $companies
        ]);
    }

    /* =====================
       STATISTIQUES
    ===================== */
    private function getStatistics(): array
    {
        try {
            $companies = $this->db
                ->query("SELECT COUNT(*) FROM compagnie WHERE statut = 1")
                ->fetchColumn();

            $destinations = $this->db
                ->query("SELECT COUNT(DISTINCT ville_arrivee) FROM trajet")
                ->fetchColumn();

            return [
                'companies'    => $companies ?: 0,
                'destinations' => $destinations ?: 0
            ];
        } catch (Exception $e) {
            error_log("Statistics error: " . $e->getMessage());
            return [
                'companies'    => 0,
                'destinations' => 0
            ];
        }
    }

    /* =====================
       COMPAGNIES ACTIVES
    ===================== */
    private function getActiveCompanies(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT nom 
                FROM compagnie 
                WHERE statut = 1 
                ORDER BY nom ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Companies error: " . $e->getMessage());
            return [];
        }
    }

    /* =====================
       LOGIN AJAX
    ===================== */
    public function handleLogin(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['success' => false, 'error' => 'Requête invalide.'];
        }

        $identifier = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            return ['success' => false, 'error' => 'Veuillez remplir tous les champs.'];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT id_utilisateur, nom, email, mot_de_passe, rôle, statut
                FROM utilisateur
                WHERE email = :id OR nom = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return ['success' => false, 'error' => 'Identifiants incorrects.'];
            }

            if ((int)$user['statut'] === 0) {
                return [
                    'success' => false,
                    'error'   => 'Votre compte est désactivé. Contactez l’administrateur.'
                ];
            }

            if (!password_verify($password, $user['mot_de_passe'])) {
                return ['success' => false, 'error' => 'Identifiants incorrects.'];
            }

            /* =====================
               SESSION SÉCURISÉE
            ===================== */
            session_regenerate_id(true);

            $_SESSION['user_id']    = $user['id_utilisateur'];
            $_SESSION['user_nom']   = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['rôle'];

            /* =====================
               REDIRECTION PAR RÔLE
            ===================== */
            switch ($user['rôle']) {
                case 'admin':
                    $redirect = SITE_URL . '/admin/';
                    break;

                case 'agent':
                    $redirect = SITE_URL . '/agent/';
                    break;

                case 'secretaire':
                case 'secrétaire':
                    $redirect = SITE_URL . '/agent/secretary_dashboard.php';
                    break;

                case 'compagnie':
                    $redirect = SITE_URL . '/compagnie/';
                    break;

                default:
                    $redirect = SITE_URL . '/user/';
            }

            return [
                'success'  => true,
                'redirect' => $redirect
            ];
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'Erreur interne. Veuillez réessayer.'
            ];
        }
    }
}
