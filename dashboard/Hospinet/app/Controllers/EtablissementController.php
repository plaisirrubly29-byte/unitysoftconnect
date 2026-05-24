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

        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId) {
            $this->redirect('/etablissements/' . $authEtabId);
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

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $id) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à voir cet établissement.';
            $this->redirect('/dashboard');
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

        // Compter les utilisateurs réels dans la base de données
        $userCounts = $this->getUserCountsByRole($id);

        $this->render('pages/etablissements/show', [
            'etablissement' => $etablissement,
            'userCounts' => $userCounts,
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

        // Seuls les admins centraux peuvent créer des établissements
        if ($this->getAuthEtablissementId()) {
            $_SESSION['error_message'] = 'Accès refusé. Seuls les administrateurs centraux peuvent créer des établissements.';
            $this->redirect('/dashboard');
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

        // Seuls les admins centraux peuvent créer des établissements
        if ($this->getAuthEtablissementId()) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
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
                'code' => trim($_POST['code'] ?? ''),
                'adresse' => trim($_POST['adresse'] ?? ''),
                'ville' => trim($_POST['ville'] ?? ''),
                'region' => trim($_POST['region'] ?? ''),
                'code_postal' => 'HT' . trim($_POST['code_postal'] ?? ''), // Ajouter le préfixe HT
                'telephone' => trim($_POST['telephone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'site_web' => trim($_POST['site_web'] ?? ''),
                'type' => trim($_POST['type'] ?? ''),
                'directeur_nom' => trim($_POST['directeur_nom'] ?? ''),
                'nombre_lits' => (int)($_POST['nombre_lits'] ?? 0),
                'nombre_services' => (int)($_POST['nombre_services'] ?? 0),
                'nombre_personnel' => (int)($_POST['nombre_personnel'] ?? 0),
                'coordonnees_geographiques' => trim($_POST['coordonnees_geographiques'] ?? ''),
                'pharmacie_hospitaliere' => (bool)($_POST['pharmacie_hospitaliere'] ?? false) ? 1 : 0,
                'services_specialises' => trim($_POST['services_specialises'] ?? ''),
                'statut' => 'Actif'
            ];

            // Validation
            $errors = [];
                        
            // Validation du nom (lettres, espaces, apostrophes, tirets uniquement)
            if (empty($etablissementData['nom'])) {
                $errors[] = 'Le nom de l\'établissement est requis.';
            } elseif (!preg_match('/^[A-Za-zÀ-ÿ\s\'\-]+$/u', $etablissementData['nom'])) {
                $errors[] = 'Le nom ne peut contenir que des lettres, espaces, apostrophes (\') et tirets (-).';
            }
                        
            // Validation du matricule (lettres, chiffres, tirets uniquement)
            if (!empty($etablissementData['code'])) {
                if (!preg_match('/^[A-Za-z0-9\-]+$/u', $etablissementData['code'])) {
                    $errors[] = 'Le matricule ne peut contenir que des lettres, chiffres et tirets (-).';
                } elseif (strlen($etablissementData['code']) > 50) {
                    $errors[] = 'Le matricule de l\'établissement ne doit pas dépasser 50 caractères.';
                } else {
                    // Vérifier s'il existe déjà un établissement avec ce code
                    $existingEtablissement = $this->etablissementModel->findByCode($etablissementData['code']);
                    if ($existingEtablissement && !isset($_GET['edit'])) {
                        $errors[] = 'Un établissement avec ce matricule existe déjà.';
                    }
                }
            }
                        
            // Validation de l'adresse (#, -, +, virgule, lettres, chiffres, espaces)
            if (!empty($etablissementData['adresse'])) {
                if (!preg_match('/^[A-Za-z0-9À-ÿ\s#,\-\+]+$/u', $etablissementData['adresse'])) {
                    $errors[] = 'L\'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules.';
                }
            }
                        
            // Validation de la ville (lettres, espaces, tirets uniquement)
            if (!empty($etablissementData['ville'])) {
                if (!preg_match('/^[A-Za-zÀ-ÿ\s\-]+$/u', $etablissementData['ville'])) {
                    $errors[] = 'La ville ne peut contenir que des lettres, espaces et tirets (-).';
                }
            }
                        
            // Validation du code postal (HT suivi de 4 chiffres)
            if (!empty($etablissementData['code_postal'])) {
                // Le format complet est HTXXXX car on a ajouté le préfixe
                if (!preg_match('/^HT\d{4}$/', $etablissementData['code_postal'])) {
                    $errors[] = 'Le code postal doit contenir exactement 4 chiffres.';
                }
            }
                        
            // Validation du t\u00e9l\u00e9phone (8 chiffres au format 00 00 0000)
            if (!empty($etablissementData['telephone'])) {
                // Nettoyer le num\u00e9ro (supprimer les espaces)
                $phoneClean = preg_replace('/\s/', '', $etablissementData['telephone']);
                            
                if (!preg_match('/^\d{8}$/', $phoneClean)) {
                    $errors[] = 'Le num\u00e9ro de t\u00e9l\u00e9phone doit contenir exactement 8 chiffres au format : 00 00 0000';
                } else {
                    // Stocker le format complet avec le pr\u00e9fixe
                    $etablissementData['telephone'] = '+(509) ' . $etablissementData['telephone'];
                }
            }
                        
            // Validation stricte de l'email
            if (!empty($etablissementData['email'])) {
                if (!filter_var($etablissementData['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'L\'email n\'est pas valide.';
                } elseif (!preg_match('/^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/i', $etablissementData['email'])) {
                    $errors[] = 'L\'email ne respecte pas le format standard.';
                }
            }
                        
            if (empty($etablissementData['type'])) {
                $errors[] = 'Le type d\'\u00e9tablissement est requis.';
            }
                        
            // Validation du site web si fourni
            if (!empty($etablissementData['site_web']) && !filter_var($etablissementData['site_web'], FILTER_VALIDATE_URL)) {
                $errors[] = 'L\'URL du site web n\'est pas valide.';
            }
                        
            // Validation des coordonnées géographiques si fournies
            if (!empty($etablissementData['coordonnees_geographiques'])) {
                // Format attendu: latitude,longitude
                $pattern = '/^[-]?[0-9]{1,3}[.][0-9]+,[-]?[0-9]{1,3}[.][0-9]+$/';
                if (!preg_match($pattern, $etablissementData['coordonnees_geographiques'])) {
                    $errors[] = 'Les coordonnées géographiques doivent être au format latitude,longitude (ex: 48.8566,2.3522).';
                }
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
            } catch (\PDOException $e) {
                error_log("Erreur PDO lors de la création de l'établissement: " . $e->getMessage());
                
                // Détecter les erreurs de contrainte d'intégrité
                $errorMessage = 'Erreur lors de la création de l\'établissement.';
                
                if ($e->getCode() == 23000) {
                    // Erreur d'intégrité (duplicate, contrainte, etc.)
                    $message = $e->getMessage();
                    
                    // Erreur de code en double
                    if (strpos($message, "Duplicate entry") !== false && strpos($message, "key 'code'") !== false) {
                        if (empty($etablissementData['code'])) {
                            $errorMessage = 'Le matricule de l\'établissement ne peut pas être vide. Un établissement avec un matricule vide existe déjà dans le système.';
                        } else {
                            $errorMessage = 'Un établissement avec le matricule "' . htmlspecialchars($etablissementData['code']) . '" existe déjà. Veuillez choisir un matricule différent.';
                        }
                    }
                    // Erreur de nom en double
                    elseif (strpos($message, "Duplicate entry") !== false && strpos($message, "key 'nom'") !== false) {
                        $errorMessage = 'Un établissement avec ce nom existe déjà. Veuillez choisir un nom différent.';
                    }
                    // Autres erreurs d'intégrité
                    else {
                        $errorMessage = 'Ces informations sont déjà utilisées par un autre établissement. Veuillez vérifier les données saisies.';
                    }
                }
                
                $_SESSION['error_message'] = $errorMessage;
                $this->redirect('/etablissements/create');
                return;
            } catch (\Exception $e) {
                error_log("Erreur générale lors de la création de l'établissement: " . $e->getMessage());
                
                $_SESSION['error_message'] = 'Une erreur inattendue s\'est produite lors de la création de l\'établissement. Veuillez réessayer.';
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

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $id) {
            $_SESSION['error_message'] = 'Accès refusé. Vous n\'êtes pas autorisé à modifier cet établissement.';
            $this->redirect('/dashboard');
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

        // Restriction multi-établissements
        $authEtabId = $this->getAuthEtablissementId();
        if ($authEtabId && $authEtabId !== $id) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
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
                'code' => trim($_POST['code'] ?? $currentEtablissement['code']),
                'adresse' => trim($_POST['adresse'] ?? $currentEtablissement['adresse']),
                'ville' => trim($_POST['ville'] ?? $currentEtablissement['ville']),
                'region' => trim($_POST['region'] ?? $currentEtablissement['region']),
                'code_postal' => 'HT' . trim($_POST['code_postal'] ?? str_replace(['HT-', 'HT'], '', $currentEtablissement['code_postal'])), // Ajouter le préfixe HT
                'telephone' => trim($_POST['telephone'] ?? $currentEtablissement['telephone']),
                'email' => trim($_POST['email'] ?? $currentEtablissement['email']),
                'site_web' => trim($_POST['site_web'] ?? $currentEtablissement['site_web']),
                'type' => trim($_POST['type'] ?? $currentEtablissement['type']),
                'directeur_nom' => trim($_POST['directeur_nom'] ?? $currentEtablissement['directeur_nom']),
                'nombre_lits' => (int)($_POST['nombre_lits'] ?? $currentEtablissement['nombre_lits']),
                'nombre_services' => (int)($_POST['nombre_services'] ?? $currentEtablissement['nombre_services']),
                'nombre_personnel' => (int)($_POST['nombre_personnel'] ?? $currentEtablissement['nombre_personnel']),
                'coordonnees_geographiques' => trim($_POST['coordonnees_geographiques'] ?? $currentEtablissement['coordonnees_geographiques']),
                'pharmacie_hospitaliere' => (bool)($_POST['pharmacie_hospitaliere'] ?? $currentEtablissement['pharmacie_hospitaliere']) ? 1 : 0,
                'services_specialises' => trim($_POST['services_specialises'] ?? $currentEtablissement['services_specialises'])
            ];

            // Validation
            $errors = [];
                        
            // Validation du nom (lettres, espaces, apostrophes, tirets uniquement)
            if (empty($etablissementData['nom'])) {
                $errors[] = 'Le nom de l\'établissement est requis.';
            } elseif (!preg_match('/^[A-Za-zÀ-ÿ\s\'\-]+$/u', $etablissementData['nom'])) {
                $errors[] = 'Le nom ne peut contenir que des lettres, espaces, apostrophes (\') et tirets (-).';
            }
                        
            // Validation du matricule (lettres, chiffres, tirets uniquement)
            if (!empty($etablissementData['code'])) {
                if (!preg_match('/^[A-Za-z0-9\-]+$/u', $etablissementData['code'])) {
                    $errors[] = 'Le matricule ne peut contenir que des lettres, chiffres et tirets (-).';
                } elseif (strlen($etablissementData['code']) > 50) {
                    $errors[] = 'Le matricule de l\'établissement ne doit pas dépasser 50 caractères.';
                } else {
                    // Vérifier s'il existe déjà un établissement avec ce code (sauf pour l'établissement en cours de modification)
                    $existingEtablissement = $this->etablissementModel->findByCode($etablissementData['code']);
                    if ($existingEtablissement && $existingEtablissement['id_etablissement'] != $id) {
                        $errors[] = 'Un établissement avec ce matricule existe déjà.';
                    }
                }
            }
                        
            // Validation de l'adresse (#, -, +, virgule, lettres, chiffres, espaces)
            if (empty($etablissementData['adresse'])) {
                $errors[] = 'L\'adresse est requise.';
            } elseif (!preg_match('/^[A-Za-z0-9À-ÿ\s#,\-\+]+$/u', $etablissementData['adresse'])) {
                $errors[] = 'L\'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules.';
            }
                        
            // Validation de la ville (lettres, espaces, tirets uniquement)
            if (empty($etablissementData['ville'])) {
                $errors[] = 'La ville est requise.';
            } elseif (!preg_match('/^[A-Za-zÀ-ÿ\s\-]+$/u', $etablissementData['ville'])) {
                $errors[] = 'La ville ne peut contenir que des lettres, espaces et tirets (-).';
            }
                        
            // Validation du code postal (HT suivi de 4 chiffres)
            if (empty($etablissementData['code_postal']) || $etablissementData['code_postal'] === 'HT') {
                $errors[] = 'Le code postal est requis.';
            } elseif (!preg_match('/^HT\d{4}$/', $etablissementData['code_postal'])) {
                $errors[] = 'Le code postal doit contenir exactement 4 chiffres.';
            }
                        
            // Validation du t\u00e9l\u00e9phone (8 chiffres au format 00 00 0000)
            if (!empty($etablissementData['telephone'])) {
                // Nettoyer le num\u00e9ro (supprimer les espaces)
                $phoneClean = preg_replace('/\s/', '', $etablissementData['telephone']);
                            
                if (!preg_match('/^\d{8}$/', $phoneClean)) {
                    $errors[] = 'Le num\u00e9ro de t\u00e9l\u00e9phone doit contenir exactement 8 chiffres au format : 00 00 0000';
                } else {
                    // Stocker le format complet avec le pr\u00e9fixe
                    $etablissementData['telephone'] = '+(509) ' . $etablissementData['telephone'];
                }
            }
                        
            // Validation stricte de l'email
            if (!empty($etablissementData['email'])) {
                if (!filter_var($etablissementData['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'L\'email n\'est pas valide.';
                } elseif (!preg_match('/^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/i', $etablissementData['email'])) {
                    $errors[] = 'L\'email ne respecte pas le format standard.';
                }
            }
            
            if (empty($etablissementData['type'])) {
                $errors[] = 'Le type d\'\u00e9tablissement est requis.';
            }
            
            // Validation du site web si fourni
            if (!empty($etablissementData['site_web']) && !filter_var($etablissementData['site_web'], FILTER_VALIDATE_URL)) {
                $errors[] = 'L\'URL du site web n\'est pas valide.';
            }
            
            // Validation des coordonnées géographiques si fournies
            if (!empty($etablissementData['coordonnees_geographiques'])) {
                // Format attendu: latitude,longitude
                $pattern = '/^[-]?[0-9]{1,3}[.][0-9]+,[-]?[0-9]{1,3}[.][0-9]+$/';
                if (!preg_match($pattern, $etablissementData['coordonnees_geographiques'])) {
                    $errors[] = 'Les coordonnées géographiques doivent être au format latitude,longitude (ex: 48.8566,2.3522).';
                }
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
            } catch (\PDOException $e) {
                error_log("Erreur PDO lors de la mise à jour de l'établissement: " . $e->getMessage());
                
                // Détecter les erreurs de contrainte d'intégrité
                $errorMessage = 'Erreur lors de la mise à jour de l\'établissement.';
                
                if ($e->getCode() == 23000) {
                    // Erreur d'intégrité (duplicate, contrainte, etc.)
                    $message = $e->getMessage();
                    
                    // Erreur de code en double
                    if (strpos($message, "Duplicate entry") !== false && strpos($message, "key 'code'") !== false) {
                        if (empty($etablissementData['code'])) {
                            $errorMessage = 'Le matricule de l\'établissement ne peut pas être vide. Un établissement avec un matricule vide existe déjà dans le système.';
                        } else {
                            $errorMessage = 'Un établissement avec le matricule "' . htmlspecialchars($etablissementData['code']) . '" existe déjà. Veuillez choisir un matricule différent.';
                        }
                    }
                    // Erreur de nom en double
                    elseif (strpos($message, "Duplicate entry") !== false && strpos($message, "key 'nom'") !== false) {
                        $errorMessage = 'Un établissement avec ce nom existe déjà. Veuillez choisir un nom différent.';
                    }
                    // Autres erreurs d'intégrité
                    else {
                        $errorMessage = 'Ces informations sont déjà utilisées par un autre établissement. Veuillez vérifier les données saisies.';
                    }
                }
                
                $_SESSION['error_message'] = $errorMessage;
                $this->redirect("/etablissements/$id/edit");
                return;
            } catch (\Exception $e) {
                error_log("Erreur générale lors de la mise à jour de l'établissement: " . $e->getMessage());
                
                $_SESSION['error_message'] = 'Une erreur inattendue s\'est produite lors de la mise à jour de l\'établissement. Veuillez réessayer.';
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

        // Seuls les admins centraux peuvent supprimer des établissements
        if ($this->getAuthEtablissementId()) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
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

        // Seuls les admins centraux peuvent changer le statut des établissements
        if ($this->getAuthEtablissementId()) {
            $_SESSION['error_message'] = 'Accès refusé.';
            $this->redirect('/dashboard');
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

            // Compter tous les utilisateurs ACTIFS de l'établissement
            $queryTotal = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                          FROM utilisateur u
                          LEFT JOIN authentification a ON u.id_utilisateur = a.id_utilisateur
                          LEFT JOIN login l ON u.id_utilisateur = l.id_utilisateur
                          WHERE (a.id_etablissement = :etab_id OR l.id_etablissement = :etab_id_2)
                          AND (l.statut = 'Actif' OR l.statut IS NULL)";
            $stmt = $pdo->prepare($queryTotal);
            $stmt->execute([':etab_id' => $etablissementId, ':etab_id_2' => $etablissementId]);
            $counts['total_users'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les administrateurs ACTIFS
            $queryAdmins = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                           FROM utilisateur u
                           JOIN login l ON u.id_utilisateur = l.id_utilisateur
                           WHERE l.id_etablissement = :etab_id 
                           AND l.role = 'Admin'
                           AND l.statut = 'Actif'";
            $stmt = $pdo->prepare($queryAdmins);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['admins'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les médecins ACTIFS (via table medecin)
            $queryMedecins = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                             FROM utilisateur u
                             JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                             JOIN medecin m ON p.id_personnel = m.id_personnel
                             JOIN login l ON u.id_utilisateur = l.id_utilisateur
                             WHERE l.id_etablissement = :etab_id
                             AND l.statut = 'Actif'";
            $stmt = $pdo->prepare($queryMedecins);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['medecins'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les infirmiers ACTIFS
            $queryInfirmiers = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                               FROM utilisateur u
                               JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                               JOIN login l ON u.id_utilisateur = l.id_utilisateur
                               WHERE l.id_etablissement = :etab_id 
                               AND p.fonction LIKE '%infirmier%'
                               AND l.statut = 'Actif'";
            $stmt = $pdo->prepare($queryInfirmiers);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['infirmiers'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les autres personnels soignants ACTIFS
            $querySoignants = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                              FROM utilisateur u
                              JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                              JOIN login l ON u.id_utilisateur = l.id_utilisateur
                              WHERE l.id_etablissement = :etab_id 
                              AND p.categorie = 'Soignant'
                              AND p.fonction NOT LIKE '%infirmier%'
                              AND l.statut = 'Actif'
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

            // Compter les personnels administratifs ACTIFS
            $queryAdminsPers = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                               FROM utilisateur u
                               JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                               JOIN login l ON u.id_utilisateur = l.id_utilisateur
                               WHERE l.id_etablissement = :etab_id 
                               AND p.categorie = 'Administratif'
                               AND l.statut = 'Actif'";
            $stmt = $pdo->prepare($queryAdminsPers);
            $stmt->execute([':etab_id' => $etablissementId]);
            $counts['administratifs'] = $stmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;

            // Compter les personnels techniques ACTIFS
            $queryTech = "SELECT COUNT(DISTINCT u.id_utilisateur) as total 
                         FROM utilisateur u
                         JOIN personnel p ON u.id_utilisateur = p.id_utilisateur
                         JOIN login l ON u.id_utilisateur = l.id_utilisateur
                         WHERE l.id_etablissement = :etab_id 
                         AND p.categorie = 'Technique_Logistique'
                         AND l.statut = 'Actif'";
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
}
