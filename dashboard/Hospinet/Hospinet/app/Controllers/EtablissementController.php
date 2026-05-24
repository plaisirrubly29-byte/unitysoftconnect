<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\EtablissementModel;
use App\Core\Security;

class EtablissementController extends BaseController {
    protected $etablissementModel;

    public function __construct() {
        $this->etablissementModel = new EtablissementModel();
    }

    /**
     * Afficher la liste des établissements
     */
    public function index(Request $request = null): void {
        // Vérifier l'authentification
        if (!isset($_SESSION['user'])) {
            $this->redirect('/login');
            return;
        }

        // Vérifier les permissions (seulement Admin peut accéder)
        $userRole = $_SESSION['user']['role'];
        if (!Security::isAdmin($userRole)) {
            $this->redirect('/dashboard');
            return;
        }

        // Récupérer tous les établissements
        $etablissements = $this->etablissementModel->findAll();

        $this->render('pages/etablissements/list', [
            'etablissements' => $etablissements,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher les détails d'un établissement
     */
    public function show(Request $request, int $id): void {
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
        $etablissement = $this->etablissementModel->findById($id);
        
        if (!$etablissement) {
            // Établissement non trouvé
            $_SESSION['error_message'] = 'Établissement non trouvé.';
            $this->redirect('/etablissements');
            return;
        }

        $this->render('pages/etablissements/show', [
            'etablissement' => $etablissement,
            'userRole' => $userRole
        ]);
    }

    /**
     * Afficher le formulaire de création d'un établissement
     */
    public function create(Request $request = null): void {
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

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/create', [
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Créer un nouvel établissement
     */
    public function store(Request $request = null): void {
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
                $this->redirect('/etablissements/create');
                return;
            }

            // Récupérer et valider les données
            $etablissementData = [
                'nom' => trim($_POST['nom'] ?? ''),
                'adresse' => trim($_POST['adresse'] ?? ''),
                'ville' => trim($_POST['ville'] ?? ''),
                'code_postal' => trim($_POST['code_postal'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'type' => trim($_POST['type'] ?? ''),
                'statut' => 'Actif'
            ];

            // Validation
            $errors = [];
            if (empty($etablissementData['nom'])) {
                $errors[] = 'Le nom de l\'établissement est requis.';
            }

            if (empty($etablissementData['adresse'])) {
                $errors[] = 'L\'adresse est requise.';
            }

            if (empty($etablissementData['ville'])) {
                $errors[] = 'La ville est requise.';
            }

            if (empty($etablissementData['code_postal'])) {
                $errors[] = 'Le code postal est requis.';
            }

            if (!empty($etablissementData['telephone']) && !Security::validatePhoneNumber($etablissementData['telephone'])) {
                $errors[] = 'Le numéro de téléphone doit contenir entre 8 et 11 chiffres. Si 11 chiffres, il doit commencer par 509 suivi de 31-39, 40-49, 55 ou 56.';
            }

            if (!empty($etablissementData['email']) && !filter_var($etablissementData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'email n\'est pas valide.';
            }

            if (empty($etablissementData['type'])) {
                $errors[] = 'Le type d\'établissement est requis.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect('/etablissements/create');
                return;
            }

            try {
                // Créer l'établissement
                $this->etablissementModel->create($etablissementData);

                $_SESSION['success_message'] = 'Établissement créé avec succès.';
                $this->redirect('/etablissements');
            } catch (\Exception $e) {
                error_log("Erreur lors de la création de l'établissement: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la création de l\'établissement.';
                $this->redirect('/etablissements/create');
                return;
            }
        } else {
            $this->create();
        }
    }

    /**
     * Afficher le formulaire d'édition d'un établissement
     */
    public function edit(Request $request, int $id): void {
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

        // Récupérer l'établissement
        $etablissement = $this->etablissementModel->findById($id);
        
        if (!$etablissement) {
            // Établissement non trouvé
            http_response_code(404);
            echo "Établissement non trouvé";
            return;
        }

        // Générer un token CSRF
        $csrfToken = Security::generateCsrfToken();

        $this->render('pages/etablissements/edit', [
            'etablissement' => $etablissement,
            'csrfToken' => $csrfToken,
            'userRole' => $userRole
        ]);
    }

    /**
     * Mettre à jour un établissement
     */
    public function update(Request $request, int $id): void {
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
                $this->redirect("/etablissements/$id/edit");
                return;
            }

            // Récupérer l'établissement actuel
            $currentEtablissement = $this->etablissementModel->findById($id);
            if (!$currentEtablissement) {
                $_SESSION['error_message'] = 'Établissement non trouvé.';
                $this->redirect('/etablissements');
                return;
            }

            // Récupérer et valider les données
            $etablissementData = [
                'nom' => trim($_POST['nom'] ?? $currentEtablissement['nom']),
                'adresse' => trim($_POST['adresse'] ?? $currentEtablissement['adresse']),
                'ville' => trim($_POST['ville'] ?? $currentEtablissement['ville']),
                'code_postal' => trim($_POST['code_postal'] ?? $currentEtablissement['code_postal']),
                'telephone' => trim($_POST['telephone'] ?? $currentEtablissement['telephone']),
                'email' => trim($_POST['email'] ?? $currentEtablissement['email']),
                'type' => trim($_POST['type'] ?? $currentEtablissement['type'])
            ];

            // Validation
            $errors = [];
            if (empty($etablissementData['nom'])) {
                $errors[] = 'Le nom de l\'établissement est requis.';
            }

            if (empty($etablissementData['adresse'])) {
                $errors[] = 'L\'adresse est requise.';
            }

            if (empty($etablissementData['ville'])) {
                $errors[] = 'La ville est requise.';
            }

            if (empty($etablissementData['code_postal'])) {
                $errors[] = 'Le code postal est requis.';
            }

            if (!empty($etablissementData['email']) && !filter_var($etablissementData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'email n\'est pas valide.';
            }

            if (empty($etablissementData['type'])) {
                $errors[] = 'Le type d\'établissement est requis.';
            }

            if (!empty($errors)) {
                $_SESSION['error_message'] = implode(' ', $errors);
                $this->redirect("/etablissements/$id/edit");
                return;
            }

            try {
                // Mettre à jour l'établissement
                $this->etablissementModel->update($id, $etablissementData);

                $_SESSION['success_message'] = 'Établissement mis à jour avec succès.';
                $this->redirect('/etablissements');
            } catch (\Exception $e) {
                error_log("Erreur lors de la mise à jour de l'établissement: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la mise à jour de l\'établissement.';
                $this->redirect("/etablissements/$id/edit");
                return;
            }
        } else {
            $this->edit($request, $id);
        }
    }

    /**
     * Supprimer un établissement
     */
    public function destroy(Request $request, int $id): void {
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
                $this->redirect('/etablissements');
                return;
            }

            try {
                // Supprimer l'établissement
                $this->etablissementModel->delete($id);

                $_SESSION['success_message'] = 'Établissement supprimé avec succès.';
                $this->redirect('/etablissements');
            } catch (\Exception $e) {
                error_log("Erreur lors de la suppression de l'établissement: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors de la suppression de l\'établissement.';
                $this->redirect('/etablissements');
                return;
            }
        }
    }

    /**
     * Changer le statut d'un établissement
     */
    public function changeStatus(Request $request, int $id): void {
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
                $this->redirect('/etablissements');
                return;
            }

            // Récupérer l'établissement actuel
            $currentEtablissement = $this->etablissementModel->findById($id);
            if (!$currentEtablissement) {
                $_SESSION['error_message'] = 'Établissement non trouvé.';
                $this->redirect('/etablissements');
                return;
            }

            // Déterminer le nouveau statut
            $newStatus = $currentEtablissement['statut'] === 'Actif' ? 'Inactif' : 'Actif';

            try {
                // Mettre à jour le statut
                $this->etablissementModel->update($id, ['statut' => $newStatus]);

                $_SESSION['success_message'] = 'Statut de l\'établissement mis à jour avec succès.';
                $this->redirect('/etablissements');
            } catch (\Exception $e) {
                error_log("Erreur lors du changement de statut de l'établissement: " . $e->getMessage());
                $_SESSION['error_message'] = 'Erreur lors du changement de statut de l\'établissement.';
                $this->redirect('/etablissements');
                return;
            }
        }
    }

    /**
     * Obtenir les communes pour un code postal
     */
    public function communes(Request $request, int $codePostal): void {
        // Pour cette implémentation de base, nous retournons un tableau vide
        // Dans une vraie application, cela viendrait d'une base de données
        header('Content-Type: application/json');
        echo json_encode([]);
    }
}
