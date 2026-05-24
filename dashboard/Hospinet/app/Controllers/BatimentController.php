<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Security;
use App\Models\BatimentModel;
use App\Models\EtablissementModel;

class BatimentController extends BaseController {
    
    private BatimentModel $batimentModel;
    private EtablissementModel $etablissementModel;
    
    public function __construct() {
        $this->batimentModel = new BatimentModel();
        $this->etablissementModel = new EtablissementModel();
    }
    
    /**
     * Afficher le formulaire de création d'un bâtiment
     */
    public function create(Request $request, int $etablissementId): void {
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

        // Vérifier que l'établissement existe
        $etablissement = $this->etablissementModel->findById($etablissementId);
        if (!$etablissement) {
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/create_batiment', [
            'etablissement' => $etablissement,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }
    
    /**
     * Créer un bâtiment
     */
    public function store(Request $request, int $etablissementId): void {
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
                $this->redirect("/etablissements/{$etablissementId}/batiments/create");
                return;
            }

            // Récupérer et valider les données
            $batimentData = [
                'idEtablissement' => $etablissementId,
                'nomBatiment' => trim($_POST['nomBatiment'] ?? ''),
                'Localisation' => trim($_POST['Localisation'] ?? ''),
                'capacite' => !empty($_POST['capacite']) ? (int)$_POST['capacite'] : null,
                'idresponsable' => !empty($_POST['idresponsable']) ? (int)$_POST['idresponsable'] : null,
                'statut' => trim($_POST['statut'] ?? 'Actif')
            ];

            // Validation
            $errors = [];
            if (empty($batimentData['nomBatiment'])) {
                $errors[] = 'Le nom du bâtiment est requis.';
            }
            
            if (empty($batimentData['capacite']) || $batimentData['capacite'] < 1) {
                $errors[] = 'La capacité du bâtiment est requise (minimum 1 chambre).';
            }
            
            if (empty($batimentData['idresponsable'])) {
                $errors[] = 'Le responsable du bâtiment est requis.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/etablissements/{$etablissementId}/batiments/create");
                return;
            }

            try {
                // Créer le bâtiment
                $result = $this->batimentModel->create($batimentData);
                
                if ($result) {
                    $_SESSION['success_message'] = 'Bâtiment créé avec succès.';
                    $this->redirect("/hopital/{$etablissementId}/batiments");
                } else {
                    $_SESSION['error_message'] = 'Erreur lors de la création du bâtiment.';
                    $this->redirect("/etablissements/{$etablissementId}/batiments/create");
                }
            } catch (\Exception $e) {
                error_log("Erreur lors de la création du bâtiment: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création du bâtiment.';
                $this->redirect("/etablissements/{$etablissementId}/batiments/create");
                return;
            }
        } else {
            $this->create($request, $etablissementId);
        }
    }
}
