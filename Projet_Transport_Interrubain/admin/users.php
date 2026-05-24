<?php
require_once __DIR__ . '/../app/config/session_config.php';

// Protection de la page - seul l'admin peut accéder
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

// Include configuration and database connection
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
require_once __DIR__ . '/../app/core/ActivityLogger.php';
require_once __DIR__ . '/../app/core/ErrorLogger.php';
$conn = getPDO();

// Initialize variables
$message = '';
$messageType = '';

// Handle success message after redirect
if (isset($_GET['msg']) && $_GET['msg'] === 'success_modification') {
    $message = 'Utilisateur modifié avec succès.';
    $messageType = 'success';
}

// Récupération du paramètre de recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Define search term for use in both company and user retrieval
$searchTerm = !empty($search) ? '%' . $search . '%' : '';

// Récupération du filtre par rôle
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';

// Récupération des compagnies pour le formulaire
$compagnies = [];
try {
    $stmt = $conn->query("SELECT id_compagnie, nom FROM compagnie ORDER BY nom");
    $compagnies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Continue even if we can't fetch companies
}

// Traitement des requêtes AJAX de réinitialisation de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    header('Content-Type: application/json');
    
    try {
        $userId = intval($_POST['user_id']);
        $userEmail = trim($_POST['user_email']);
        $userName = trim($_POST['user_name']);
        
        if (empty($userId) || empty($userEmail) || empty($userName)) {
            echo json_encode(['success' => false, 'error' => 'Données utilisateur invalides']);
            exit;
        }
        
        // Generate password reset token
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store token in database
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$userEmail, $token, $expires]);
        
        // Prepare reset link
        $resetLink = 'http://' . $_SERVER['HTTP_HOST'] . '/Projet_Transport_Interrubain/reset_password.php?token=' . $token;
        
        // Send email using production email sender with SMTP support
        require_once __DIR__ . '/../app/core/ProductionEmailSenderWithSMTP.php';
        
        // Send password reset email
        $emailSent = ProductionEmailSenderWithSMTP::sendPasswordResetEmail($userEmail, $userName, $resetLink);
        
        if ($emailSent) {
            echo json_encode(['success' => true, 'message' => 'Password reset email sent successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to send password reset email']);
        }
        
    } catch (Exception $e) {
        error_log("Password reset error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
    
    exit;
}

// Initialize form variables to preserve data on validation errors
$nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
$prenom = isset($_POST['prenom']) ? trim($_POST['prenom']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
$nomUtilisateur = isset($_POST['nom_utilisateur']) ? trim($_POST['nom_utilisateur']) : '';
$role = isset($_POST['role']) ? $_POST['role'] : 'agent';
$companyId = isset($_POST['company_id']) ? $_POST['company_id'] : '';
$status = isset($_POST['statut']) ? $_POST['statut'] : 'en_attente';
$accessPermissions = isset($_POST['access_permissions']) ? $_POST['access_permissions'] : [];

// Initialize message variables
$message = '';
$messageType = '';

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone'] ?? '');
    $nomUtilisateur = trim($_POST['nom_utilisateur']);
    $role = $_POST['role'];
    $accessPermissions = isset($_POST['access_permissions']) ? $_POST['access_permissions'] : [];
    $companyId = !empty($_POST['company_id']) ? $_POST['company_id'] : null;
    $status = isset($_POST['statut']) ? 1 : 0;
    if (empty($nom) || empty($prenom) || empty($email) || empty($nomUtilisateur) || empty($role)) {
        $message = 'Veuillez remplir tous les champs obligatoires.';
        $messageType = 'error';
    } elseif (strlen($nom) < 2) {
        $message = 'Le nom doit contenir au moins 2 caractères.';
        $messageType = 'error';
    } elseif (strlen($nom) > 50) {
        $message = 'Le nom ne doit pas dépasser 50 caractères.';
        $messageType = 'error';
    } elseif (strlen($prenom) < 2) {
        $message = 'Le prénom doit contenir au moins 2 caractères.';
        $messageType = 'error';
    } elseif (strlen($prenom) > 50) {
        $message = 'Le prénom ne doit pas dépasser 50 caractères.';
        $messageType = 'error';
    } elseif (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $nom)) {
        $message = 'Le nom ne doit contenir que des lettres et des espaces.';
        $messageType = 'error';
    } elseif (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $prenom)) {
        $message = 'Le prénom ne doit contenir que des lettres et des espaces.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Veuillez saisir une adresse email valide.';
        $messageType = 'error';
    } elseif ($role === 'agent' && empty($companyId)) {
        $message = 'Veuillez sélectionner une compagnie pour un agent.';
        $messageType = 'error';
    } elseif ($role === 'admin' && empty($accessPermissions)) {
        $message = 'Veuillez sélectionner au moins une permission d\'accès pour l\'administrateur.';
        $messageType = 'error';
    } elseif ($role === 'admin' && count($accessPermissions) > 2) {
        // Backend validation for mutual exclusion
        $message = 'Un administrateur ne peut pas avoir plus de deux permissions.';
        $messageType = 'error';
    } else {
        try {
            if (!empty($_POST['id'])) {
                // Modification
                $id = $_POST['id'];
                
                // Vérifier si l'utilisateur tente de modifier ses propres données critiques
                if ($id == $_SESSION['user_id']) {
                    // Vérifier si le rôle ou le statut sont modifiés
                    $stmt = $conn->prepare("SELECT rôle, statut FROM utilisateur WHERE id_utilisateur = ?");
                    $stmt->execute([$id]);
                    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($currentUser) {
                        $roleChanged = isset($_POST['role']) && $_POST['role'] !== $currentUser['rôle'];
                        $statusChanged = (isset($_POST['statut']) ? 1 : 0) !== $currentUser['statut'];
                        
                        if ($roleChanged || $statusChanged) {
                            $message = "Modification impossible : vous ne pouvez pas modifier votre propre rôle ou statut. Contactez un autre administrateur pour effectuer ce changement.";
                            $messageType = 'error';
                            // Ne pas procéder à la modification
                            goto skipModification;
                        }
                    }
                }
                
                // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
                $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ? AND id_utilisateur != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    $message = 'Cette adresse email est déjà utilisée.';
                    $messageType = 'error';
                } else {
                    // Récupérer la compagnie actuelle de l'utilisateur si aucune nouvelle compagnie n'est sélectionnée
                    $finalCompanyId = $companyId;
                    if (empty($companyId)) {
                        // Récupérer la compagnie actuelle de l'utilisateur
                        $stmt = $conn->prepare("SELECT id_compagnie FROM utilisateur WHERE id_utilisateur = ?");
                        $stmt->execute([$id]);
                        $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
                        $finalCompanyId = $currentUser['id_compagnie'] ?? null;
                    }
                    
                    // Vérifier si la compagnie est active avant de modifier l'utilisateur
                    if ($role === 'agent' && !empty($finalCompanyId)) {
                        $stmt = $conn->prepare("SELECT nom, statut FROM compagnie WHERE id_compagnie = ?");
                        $stmt->execute([$finalCompanyId]);
                        $company = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($company && ($company['statut'] == 0 || $company['statut'] == 'inactif' || $company['statut'] == 'bloque' || $company['statut'] == '')) {
                            $message = "Modification impossible : la compagnie '{$company['nom']}' est bloquée/désactivée. Activez d'abord la compagnie pour pouvoir modifier cet utilisateur.";
                            $messageType = 'error';
                        } else {
                            // Procéder à la modification
                            // Mettre à jour sans changer le mot de passe (pas de champs de mot de passe)
                            // Include nom_utilisateur in the update query for agents too
                            $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, nom_utilisateur = ?, email = ?, telephone = ?, rôle = ?, id_compagnie = ?, statut = ? WHERE id_utilisateur = ?");
                            $stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $telephone, $role, $finalCompanyId, $status, $id]);
                            
                            $message = 'Utilisateur modifié avec succès.';
                            $messageType = 'success';
                            
                            // Clear form fields after successful modification
                            $utilisateurToEdit = null;
                            $nom = $prenom = $email = $telephone = $nomUtilisateur = '';
                            $role = 'agent';
                            $companyId = '';
                            $status = 'en_attente';
                            $accessPermissions = [];
                            // Don't redirect - stay on same page with success message
                        }
                    } else {
                        // Pour les admins ou utilisateurs sans compagnie, procéder normalement
                        // Mettre à jour sans changer le mot de passe (pas de champs de mot de passe)
                        $permissionsJson = json_encode($accessPermissions);
                        $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, nom_utilisateur = ?, email = ?, telephone = ?, rôle = ?, id_compagnie = ?, statut = ?, permissions_admin = ? WHERE id_utilisateur = ?");
                        $stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $telephone, $role, $finalCompanyId, $status, $permissionsJson, $id]);
                        
                        $message = 'Utilisateur modifié avec succès.';
                        $messageType = 'success';
                        
                        // Clear form fields and reset state after successful modification
                        $utilisateurToEdit = null;
                        $nom = $prenom = $email = $telephone = $nomUtilisateur = '';
                        $role = 'agent';
                        $companyId = '';
                        $status = 'en_attente';
                        $accessPermissions = [];
                        
                        // Redirect to prevent form resubmission and show clean form
                        header("Location: users.php?tab={$activeTab}&msg=success_modification");
                        exit;
                    }
                }
            } else {
                // Ajout
                // Vérifier si l'email existe déjà
                $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $message = 'Cette adresse email est déjà utilisée.';
                    $messageType = 'error';
                } elseif (($role === 'agent' || $role === 'admin') && !empty($companyId)) {
                    // Vérifier si la compagnie est active avant de créer l'utilisateur
                    $stmt = $conn->prepare("SELECT nom, statut FROM compagnie WHERE id_compagnie = ?");
                    $stmt->execute([$companyId]);
                    $company = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                    if (!$company) {
                        $message = 'La compagnie sélectionnée n\'existe pas.';
                        $messageType = 'error';
                    } elseif ($company['statut'] == 0 || $company['statut'] == 'inactif' || $company['statut'] == 'bloque' || $company['statut'] == '') {
                        $message = "Impossible de créer un utilisateur : la compagnie '{$company['nom']}' est bloquée/désactivée. Activez d'abord la compagnie.";
                        $messageType = 'error';
                    } else {
                        // Générer le mot de passe provisoire pour les agents aussi
                        $actualTelephone = !empty($telephone) ? preg_replace('/[^0-9]/', '', $telephone) : '00000000'; // Nettoyer le numéro
                        $provisionalPassword = substr(strtolower($prenom), 0, 2) . substr(strtolower($nom), 0, 3) . substr($actualTelephone, -2);
                        $hashedPassword = password_hash($provisionalPassword, PASSWORD_DEFAULT);
                        
                        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, nom_utilisateur, email, telephone, mot_de_passe, rôle, id_compagnie, statut, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $telephone, $hashedPassword, $role, $companyId, $status, true]);
                        
                        // Get the newly created user ID
                        $newUserId = $conn->lastInsertId();
                        
                        // Send welcome email with password reset link
                        require_once __DIR__ . '/../app/core/UserRegistrationNotifier.php';
                        $emailSent = UserRegistrationNotifier::handleUserCreationNotification($newUserId, $email, $nom . ' ' . $prenom, $provisionalPassword);
                        
                        if ($emailSent) {
                            $message = "Utilisateur ajouté avec succès. Un email de bienvenue avec un lien de réinitialisation de mot de passe a été envoyé à <strong>{$email}</strong>.";
                        } else {
                            $message = "Utilisateur ajouté avec succès, mais l'email de bienvenue n'a pas pu être envoyé. Veuillez contacter l'utilisateur manuellement à <strong>{$email}</strong>.";
                            $messageType = 'warning'; // Use warning instead of error to indicate partial success
                        }
                        
                        // Clear form fields ONLY on successful creation
                        if ($messageType === 'success') {
                            $nom = $prenom = $email = $telephone = $nomUtilisateur = '';
                            $role = 'agent';
                            $companyId = '';
                            $status = 'en_attente';
                            $accessPermissions = [];
                        }
                    }
                } else {
                    // Handle administrators (no company required) or users without company
                    if ($role === 'admin') {
                        // Administrators don't need a company, proceed with creation
                        $actualTelephone = !empty($telephone) ? preg_replace('/[^0-9]/', '', $telephone) : '00000000'; // Nettoyer le numéro
                        $provisionalPassword = substr(strtolower($prenom), 0, 2) . substr(strtolower($nom), 0, 3) . substr($actualTelephone, -2);
                        $hashedPassword = password_hash($provisionalPassword, PASSWORD_DEFAULT);
                        
                        // Convertir les permissions en JSON
                        $permissionsJson = json_encode($accessPermissions);
                        
                        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, prenom, nom_utilisateur, email, telephone, mot_de_passe, rôle, id_compagnie, statut, permissions_admin, first_login_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nom, $prenom, $nomUtilisateur, $email, $telephone, $hashedPassword, $role, null, $status, $permissionsJson, true]);
                    } else {
                        // For other roles without company - this shouldn't happen due to form validation
                        $message = 'Veuillez sélectionner une compagnie pour ce rôle.';
                        $messageType = 'error';
                        goto skipModification; // Skip to end of processing
                    }
                    
                    // Stocker le mot de passe provisoire pour l'affichage
                    $_SESSION['provisional_password'] = $provisionalPassword;
                    $_SESSION['created_user_email'] = $email;
                    $_SESSION['auto_login_requested'] = true;
                    
                    // Get the newly created user ID
                    $newUserId = $conn->lastInsertId();
                    
                    // Send welcome email with password reset link
                    require_once __DIR__ . '/../app/core/UserRegistrationNotifier.php';
                    $emailSent = UserRegistrationNotifier::handleUserCreationNotification($newUserId, $email, $nom . ' ' . $prenom, $provisionalPassword);
                    
                    if ($emailSent) {
                        $message = "Utilisateur créé avec succès. Un email de bienvenue avec un lien de réinitialisation de mot de passe a été envoyé à <strong>{$email}</strong>.";
                    } else {
                        $message = "Utilisateur créé avec succès, mais l'email de bienvenue n'a pas pu être envoyé. Veuillez contacter l'utilisateur manuellement à <strong>{$email}</strong>.";
                        $messageType = 'warning'; // Use warning instead of error to indicate partial success
                    }
                    
                    // Clear form fields after successful creation ONLY
                    if ($messageType === 'success') {
                        $nom = $prenom = $email = $telephone = $nomUtilisateur = '';
                        $role = 'agent';
                        $companyId = '';
                        $status = 'en_attente';
                        $accessPermissions = [];
                    }
                }
            }
            
            skipModification: // Étiquette pour le goto
        } catch (Exception $e) {
            // Use user-friendly error handler
            require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';
            $errorResult = UserFriendlyErrorHandler::handleDatabaseException($e, 'user creation', 'admin/users.php - user save');
            $message = $errorResult['message'];
            $messageType = $errorResult['type'];
        }
    }
}

// Traitement de la suppression/blocage
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $conn->prepare("UPDATE utilisateur SET statut = 0 WHERE id_utilisateur = ?");
        $stmt->execute([$id]);
        $message = 'Utilisateur bloqué avec succès.';
        $messageType = 'success';
    } catch (Exception $e) {
        require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';
        $errorResult = UserFriendlyErrorHandler::handleDatabaseException($e, 'user blocking', 'admin/users.php - user block');
        $message = $errorResult['message'];
        $messageType = $errorResult['type'];
    }
}

// Traitement de l'activation
if (isset($_GET['activate'])) {
    $id = $_GET['activate'];
    try {
        // Vérifier d'abord si l'utilisateur existe et récupérer sa compagnie
        $stmt = $conn->prepare("SELECT u.*, c.nom as company_nom, c.statut as company_status FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $message = 'Utilisateur non trouvé.';
            $messageType = 'error';
        } else {
            // Vérifier si la compagnie de l'utilisateur est active
            if (isset($user['company_status']) && ($user['company_status'] == 0 || $user['company_status'] == 'inactif' || $user['company_status'] == 'bloque' || $user['company_status'] == '')) {
                $message = "Impossible d'activer cet utilisateur.";
                $messageType = 'error';
            } else {
                // Activer l'utilisateur
                $stmt = $conn->prepare("UPDATE utilisateur SET statut = 1 WHERE id_utilisateur = ?");
                $stmt->execute([$id]);
                $message = 'Utilisateur activé avec succès.';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';
        $errorResult = UserFriendlyErrorHandler::handleDatabaseException($e, 'user activation', 'admin/users.php - user activate');
        $message = $errorResult['message'];
        $messageType = $errorResult['type'];
    }
}

// Récupération des utilisateurs (seulement agents et admins) avec filtre par rôle et/ou compagnie
$utilisateurs = [];
try {
    $sql = "SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.rôle IN ('agent', 'admin')";
    $params = [];
    
    // Ajout du filtre par compagnie si spécifié
    if (!empty($companyIdFilter)) {
        $sql .= " AND u.id_compagnie = ?";
        $params[] = $companyIdFilter;
    }
    
    // Ajout du filtre par rôle si spécifié
    if (!empty($roleFilter)) {
        $sql .= " AND u.rôle = ?";
        $params[] = $roleFilter;
    }
    
    // Ajout du filtre de recherche si spécifié
    if (!empty($search)) {
        $sql .= " AND (u.nom LIKE ? OR u.email LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY u.nom";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
    } else {
        $stmt = $conn->query($sql);
    }
    
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';
    $errorResult = UserFriendlyErrorHandler::handleDatabaseException($e, 'data retrieval', 'admin/users.php - user retrieval');
    $message = $errorResult['message'];
    $messageType = $errorResult['type'];
}

// Récupération des compagnies avec leurs utilisateurs - with search filtering
$compagniesWithUsers = [];
try {
    if (!empty($searchTerm)) {
        // Search mode - find companies and users matching the search term
        $stmt = $conn->prepare("
            SELECT DISTINCT c.id_compagnie, c.nom, 
                   (SELECT COUNT(*) FROM utilisateur u WHERE u.id_compagnie = c.id_compagnie) as user_count
            FROM compagnie c 
            LEFT JOIN utilisateur u ON c.id_compagnie = u.id_compagnie
            WHERE c.nom LIKE ? OR u.nom LIKE ?
            ORDER BY c.nom
        ");
        $stmt->execute([$searchTerm, $searchTerm]);
    } else {
        // Normal mode - show all companies
        $stmt = $conn->prepare("
            SELECT c.id_compagnie, c.nom, COUNT(u.id_utilisateur) as user_count 
            FROM compagnie c 
            LEFT JOIN utilisateur u ON c.id_compagnie = u.id_compagnie 
            GROUP BY c.id_compagnie, c.nom 
            ORDER BY c.nom
        ");
        $stmt->execute();
    }
    
    $compagniesWithUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Continue even if we can't fetch companies with users
}

// Si on est en mode édition, récupérer les données de l'utilisateur
$utilisateurToEdit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    try {
        // Vérifier d'abord si l'utilisateur existe et s'il est bloqué
        $stmt = $conn->prepare("SELECT *, (statut = 0 OR statut = 'inactif') as is_blocked FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$id]);
        $utilisateurToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$utilisateurToEdit) {
            $message = 'Utilisateur non trouvé.';
            $messageType = 'error';
        } elseif ($utilisateurToEdit['is_blocked']) {
            $message = "Impossible de modifier cet utilisateur.";
            $messageType = 'error';
            $utilisateurToEdit = null; // Ne pas afficher le formulaire
        }
    } catch (Exception $e) {
        require_once __DIR__ . '/../app/core/UserFriendlyErrorHandler.php';
        $errorResult = UserFriendlyErrorHandler::handleDatabaseException($e, 'data retrieval', 'admin/users.php - user edit retrieval');
        $message = $errorResult['message'];
        $messageType = $errorResult['type'];
    }
}

// Déterminer l'onglet actif - now defaults to 'users'
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'users';
$companyIdFilter = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;

// Si on veut ajouter un utilisateur, s'assurer que l'onglet 'users' est actif
if (isset($_GET['add']) && $_GET['add'] == 1) {
    $activeTab = 'users';
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Admin TransInter</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Amélioration de la section filtre et recherche */
        .role-filter {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        
        .role-filter h4 {
            margin: 0 0 10px 0;
            color: #495057;
            font-size: 1rem;
        }
        
        .role-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .role-buttons .btn {
            border-radius: 20px;
            padding: 5px 15px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .role-buttons .btn.active {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        /* Amélioration du formulaire de recherche */
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-form .form-control {
            flex: 1;
            min-width: 200px;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }
        
        .search-form .btn {
            padding: 8px 15px;
            border-radius: 4px;
        }
        
        /* Amélioration de la table des utilisateurs */
        .table-responsive table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            table-layout: fixed; /* Ensures consistent column widths */
        }
        
        /* Specific column width adjustments for better spacing */
        .table-responsive table th:nth-child(1),
        .table-responsive table td:nth-child(1) { /* Nom d'Utilisateur */
            width: 25%;
            min-width: 150px;
        }
        
        .table-responsive table th:nth-child(2),
        .table-responsive table td:nth-child(2) { /* Email */
            width: 30%;
            min-width: 200px;
            word-break: break-word; /* Handle long emails */
        }
        
        .table-responsive table th:nth-last-child(2),
        .table-responsive table td:nth-last-child(2) { /* Statut */
            width: 15%;
            min-width: 100px;
            text-align: center;
        }
        
        .table-responsive table th:last-child,
        .table-responsive table td:last-child { /* Actions */
            width: 20%;
            min-width: 120px;
            text-align: center;
        }
        
        /* Adjust Compagnie column when present */
        .table-responsive table th:nth-child(3),
        .table-responsive table td:nth-child(3) { /* Compagnie */
            width: 20%;
            min-width: 120px;
            word-break: break-word;
        }
        
        /* When Compagnie column is not present, adjust Email column */
        .table-responsive table:not(:has(th:nth-child(3))) th:nth-child(2),
        .table-responsive table:not(:has(th:nth-child(3))) td:nth-child(2) {
            width: 35%;
        }
        
        .table-responsive table th,
        .table-responsive table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Allow wrapping for email column to prevent overflow */
        .table-responsive table td:nth-child(2) {
            white-space: normal;
            word-break: break-word;
        }
        
        /* Center align status and actions columns */
        .table-responsive table td:nth-last-child(2),
        .table-responsive table td:last-child {
            text-align: center;
        }
        
        /* Ensure action buttons don't wrap */
        .action-buttons {
            white-space: nowrap;
            display: flex;
            justify-content: center;
            gap: 5px;
            flex-wrap: nowrap;
        }
        
        .action-buttons .btn-text {
            white-space: nowrap;
            padding: 4px 8px;
            font-size: 0.85rem;
        }
        
        .table-responsive table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        
        .table-responsive table tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Amélioration des statuts */
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        /* Amélioration de la vue mobile */
        .mobile-user-item {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .mobile-user-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: #495057;
        }
        
        .mobile-user-meta {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        /* Company search form styling */
        .search-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid #e9ecef;
        }
        
        .company-search-form {
            max-width: 600px;
        }
        
        .search-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 250px;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
        }
        
        .search-btn {
            padding: 10px 20px;
            white-space: nowrap;
        }
        
        .clear-search {
            padding: 10px 15px;
            white-space: nowrap;
        }
        
        .search-help-text {
            color: #6c757d;
            font-style: italic;
        }
        
        @media (max-width: 768px) {
            .search-input-group {
                flex-direction: column;
            }
            
            .search-input {
                min-width: 100%;
            }
        }
        
        /* Checkbox group styling */
        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 10px;
        }
        
        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal;
            cursor: pointer;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Mobile user details styling */
        .mobile-user-details {
            margin: 10px 0;
            padding: 12px;
            background-color: #f8f9fa;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .user-detail-row {
            margin-bottom: 8px;
            line-height: 1.4;
        }
        
        .user-detail-row:last-child {
            margin-bottom: 0;
        }
        
        .user-detail-row strong {
            color: #495057;
            min-width: 120px;
            display: inline-block;
        }
        
        .mobile-user-item .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .mobile-user-item .btn {
            font-size: 13px;
            padding: 6px 12px;
        }
        
        @media (max-width: 768px) {
            .mobile-user-item .btn {
                flex: 1;
                text-align: center;
                min-width: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'includes/navbar.php'; ?>
        
        <main class="dashboard-main">
        <div class="admin-container">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2><i class="fas fa-users"></i> Gestion des Utilisateurs</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Tabbed Interface -->
                <div class="tabs">
                    <button class="tab-button <?php echo $activeTab === 'users' ? 'active' : ''; ?>" 
                            onclick="switchTab('users')">Tous les Utilisateurs</button>
                    <button class="tab-button <?php echo $activeTab === 'by_company' ? 'active' : ''; ?>" 
                            onclick="switchTab('by_company')">Utilisateurs par Compagnie</button>
                </div>
                
                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- All Users Tab -->
                    <div class="tab-pane <?php echo $activeTab === 'users' ? 'active' : ''; ?>" id="users-tab">
                        <div class="two-column-layout">
                            <div class="form-column">
                                <h3><?php echo $utilisateurToEdit ? 'Modifier' : 'Ajouter'; ?> un Utilisateur</h3>
                                
                                <form method="POST">
                                    <?php if ($utilisateurToEdit): ?>
                                        <input type="hidden" name="id" value="<?php echo $utilisateurToEdit['id_utilisateur']; ?>">
                                    <?php endif; ?>
                                    
                                    <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">
                                    
                                    <div class="form-group">
                                        <label for="nom">Nom *</label>
                                        <input type="text" id="nom" name="nom" class="form-control" 
                                               value="<?php echo $utilisateurToEdit ? htmlspecialchars($utilisateurToEdit['nom']) : ''; ?>" 
                                               required
                                               minlength="2" 
                                               maxlength="50"
                                               pattern="[a-zA-ZÀ-ÿ\s]+"
                                               title="2 à 50 caractères, lettres et espaces uniquement. Pas de chiffres ni caractères spéciaux.">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="prenom">Prénom *</label>
                                        <input type="text" id="prenom" name="prenom" class="form-control" 
                                               value="<?php echo $utilisateurToEdit ? htmlspecialchars($utilisateurToEdit['prenom'] ?? '') : ''; ?>" 
                                               required
                                               minlength="2" 
                                               maxlength="50"
                                               pattern="[a-zA-ZÀ-ÿ\s]+"
                                               title="2 à 50 caractères, lettres et espaces uniquement. Pas de chiffres ni caractères spéciaux.">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" id="email" name="email" class="form-control" 
                                               value="<?php echo $utilisateurToEdit ? htmlspecialchars($utilisateurToEdit['email']) : ''; ?>" 
                                               required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="telephone">Téléphone</label>
                                        <input type="text" id="telephone" name="telephone" class="form-control" 
                                               value="<?php echo $utilisateurToEdit ? htmlspecialchars($utilisateurToEdit['telephone'] ?? '') : ''; ?>" 
                                               placeholder="Ex: +509 12 34 56 78">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="nom_utilisateur">Nom Utilisateur *</label>
                                        <input type="text" id="nom_utilisateur" name="nom_utilisateur" class="form-control" 
                                               value="<?php echo $utilisateurToEdit ? htmlspecialchars($utilisateurToEdit['nom_utilisateur'] ?? $utilisateurToEdit['nom']) : ''; ?>" 
                                               required>
                                    </div>
                                    
                                    <div class="form-group" <?php echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin' && $_SESSION['user_id'] == $utilisateurToEdit['id_utilisateur']) ? 'style="display: none;"' : ''; ?>>
                                        <label for="role">Rôle *</label>
                                        <?php if ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin' && $_SESSION['user_id'] == $utilisateurToEdit['id_utilisateur']): ?>
                                            <!-- Completely hide role section for self-editing admin -->
                                            <input type="hidden" name="role" value="admin">
                                        <?php else: ?>
                                            <select id="role" name="role" class="form-control" required>
                                                <option value="">Sélectionnez un rôle</option>
                                                <option value="admin" <?php echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                                                <option value="agent" <?php echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'agent') ? 'selected' : ''; ?>>Agent de compagnie</option>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Permissions d'accès pour les administrateurs -->
                                    <div class="form-group" id="adminPermissions" style="<?php 
                                        // Hide completely for self-editing admin
                                        if ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin' && $_SESSION['user_id'] == $utilisateurToEdit['id_utilisateur']) {
                                            echo 'display: none;';
                                        } else {
                                            echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] !== 'admin') ? 'display:none;' : ($utilisateurToEdit ? '' : 'display:none;');
                                        }
                                    ?>">
                                        <label>Permissions d'accès *</label>
                                        <div class="checkbox-group">
                                            <label>
                                                <input type="checkbox" name="access_permissions[]" value="gestion_utilisateurs" id="gestion_utilisateurs"
                                                       <?php 
                                                       // Check if this permission should be checked
                                                       $isChecked = false;
                                                       if ($utilisateurToEdit && isset($utilisateurToEdit['permissions_admin'])) {
                                                           if ($utilisateurToEdit['permissions_admin'] !== null) {
                                                               // Handle JSON permissions
                                                               $permissionsArray = json_decode($utilisateurToEdit['permissions_admin'], true);
                                                               $isChecked = is_array($permissionsArray) && in_array('gestion_utilisateurs', $permissionsArray);
                                                           }
                                                       }
                                                       echo $isChecked ? 'checked' : ''; 
                                                       ?>>
                                                Gestion des utilisateurs
                                            </label>
                                            <label>
                                                <input type="checkbox" name="access_permissions[]" value="gestion_compagnies" id="gestion_compagnies"
                                                       <?php 
                                                       // Check if this permission should be checked
                                                       $isChecked = false;
                                                       if ($utilisateurToEdit && isset($utilisateurToEdit['permissions_admin'])) {
                                                           if ($utilisateurToEdit['permissions_admin'] !== null) {
                                                               // Handle JSON permissions
                                                               $permissionsArray = json_decode($utilisateurToEdit['permissions_admin'], true);
                                                               $isChecked = is_array($permissionsArray) && in_array('gestion_compagnies', $permissionsArray);
                                                           }
                                                       }
                                                       echo $isChecked ? 'checked' : ''; 
                                                       ?>>
                                                Gestion des compagnies
                                            </label>
                                        </div>

                                    </div>
                                    
                                    <div class="form-group" id="companyField" style="<?php echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] !== 'agent') ? 'display:none;' : ($utilisateurToEdit ? '' : 'display:none;'); ?>">
                                        <label for="company_id">Compagnie *</label>
                                        <select id="company_id" name="company_id" class="form-control">
                                            <option value="">Sélectionnez une compagnie</option>
                                            <?php foreach ($compagnies as $compagnie): ?>
                                                <option value="<?php echo $compagnie['id_compagnie']; ?>" 
                                                        <?php echo ($utilisateurToEdit && $utilisateurToEdit['id_compagnie'] == $compagnie['id_compagnie']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($compagnie['nom']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
<?php if ($utilisateurToEdit): ?>
                                    <div class="form-group">
                                        <button type="button" class="btn btn-warning" onclick="resetUserPassword(<?php echo $utilisateurToEdit['id_utilisateur']; ?>, '<?php echo htmlspecialchars($utilisateurToEdit['email']); ?>', '<?php echo htmlspecialchars($utilisateurToEdit['nom']); ?>')">
                                            <i class="fas fa-key"></i> Réinitialiser le mot de passe
                                        </button>
                                        <small class="form-text text-muted">Cela enverra un email à l'utilisateur avec un lien de réinitialisation</small>
                                    </div>
<?php endif; ?>
                                    
                                    <div class="form-group" <?php echo ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin' && $_SESSION['user_id'] == $utilisateurToEdit['id_utilisateur']) ? 'style="display: none;"' : ''; ?>>
                                        <?php if ($utilisateurToEdit && $utilisateurToEdit['rôle'] === 'admin'): ?>
                                            <!-- Completely hide status section for self-editing admin -->
                                            <input type="hidden" name="statut" value="<?php echo $utilisateurToEdit['statut'] ? '1' : '0'; ?>">
                                        <?php else: ?>
                                            <label>
                                                <input type="checkbox" name="statut" value="1" 
                                                       <?php echo (!$utilisateurToEdit || $utilisateurToEdit['statut']) ? 'checked' : ''; ?>>
                                                Actif
                                            </label>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> 
                                            <?php echo $utilisateurToEdit ? 'Modifier' : 'Ajouter'; ?>
                                        </button>
                                        <?php if ($utilisateurToEdit): ?>
                                            <a href="users.php?tab=<?php echo $activeTab; ?>" class="btn btn-secondary">
                                                <i class="fas fa-times"></i> Annuler
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                            
                            <div class="list-column">
                                <h3>Liste des Utilisateurs</h3>
                                
                                <!-- Role Filter Buttons -->
                                <div class="role-filter">
                                    <h4>Filtrer par rôle :</h4>
                                    <div class="role-buttons">
                                        <a href="?tab=users&role=" class="btn btn-outline-primary <?php echo empty($roleFilter) ? 'active' : ''; ?>">Tous</a>
                                        <a href="?tab=users&role=admin" class="btn btn-outline-primary <?php echo $roleFilter === 'admin' ? 'active' : ''; ?>">Administrateurs</a>
                                        <a href="?tab=users&role=agent" class="btn btn-outline-primary <?php echo $roleFilter === 'agent' ? 'active' : ''; ?>">Agents</a>
                                    </div>
                                </div>
                                
                                <!-- Search Form -->
                                <form method="GET" class="search-form">
                                    <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">
                                    <?php if (!empty($roleFilter)): ?>
                                        <input type="hidden" name="role" value="<?php echo htmlspecialchars($roleFilter); ?>">
                                    <?php endif; ?>
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Rechercher par nom ou email..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Rechercher
                                    </button>
                                    <a href="users.php?tab=<?php echo $activeTab; ?><?php echo !empty($roleFilter) ? '&role=' . urlencode($roleFilter) : ''; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Effacer
                                    </a>
                                </form>
                                
                                <?php if ($utilisateurs): ?>
                                    <!-- Desktop table view -->
                                    <div class="table-responsive hide-on-mobile">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Nom d'Utilisateur</th>
                                                    <th>Email</th>
                                                    <?php if (empty($roleFilter)): ?>
                                                        <th>Rôle</th>
                                                    <?php endif; ?>
                                                    <?php if ($roleFilter !== 'admin'): ?>
                                                        <th>Compagnie</th>
                                                    <?php endif; ?>
                                                    <th>Statut</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($utilisateurs as $user): ?>
                                                    <tr class="user-row" data-user-id="<?php echo $user['id_utilisateur']; ?>" 
                                                        data-user-name="<?php echo htmlspecialchars($user['nom']); ?>"
                                                        data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                        data-user-role="<?php echo htmlspecialchars($user['rôle']); ?>"
                                                        data-user-status="<?php echo $user['statut']; ?>"
                                                        data-user-company="<?php echo $user['compagnie_nom'] ? htmlspecialchars($user['compagnie_nom']) : '-'; ?>">
                                                        <td data-label="Nom"><?php echo htmlspecialchars($user['nom']); ?></td>
                                                        <td data-label="Email"><?php echo htmlspecialchars($user['email']); ?></td>
                                                        <?php if (empty($roleFilter)): ?>
                                                            <td data-label="Rôle"><?php echo ucfirst(htmlspecialchars($user['rôle'])); ?></td>
                                                        <?php endif; ?>
                                                        <?php if ($roleFilter !== 'admin'): ?>
                                                            <td data-label="Compagnie"><?php echo $user['compagnie_nom'] ? htmlspecialchars($user['compagnie_nom']) : '-'; ?></td>
                                                        <?php endif; ?>
                                                        <td data-label="Statut">
                                                            <?php 
                                                            if ($user['statut'] === 'en_attente') {
                                                                echo '<span class="status-pending">En attente</span>';
                                                            } elseif ($user['statut']) {
                                                                echo '<span class="status-active">Actif</span>';
                                                            } else {
                                                                echo '<span class="status-inactive">Inactif</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td data-label="Actions" class="action-buttons">
                                                            <a href="?edit=<?php echo $user['id_utilisateur']; ?>&tab=users" class="btn-text" title="Modifier">
                                                                Modifier
                                                            </a>
                                                            <?php if ($user['statut']): ?>
                                                                <a href="?delete=<?php echo $user['id_utilisateur']; ?>&tab=users" 
                                                                   class="btn-text" title="Bloquer" 
                                                                   onclick="return confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ?')">
                                                                    Bloquer
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="?activate=<?php echo $user['id_utilisateur']; ?>&tab=users" 
                                                                   class="btn-text" title="Activer">
                                                                    Activer
                                                                </a>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <!-- Mobile user list view -->
                                    <div class="mobile-user-list">
                                        <?php foreach ($utilisateurs as $user): ?>
                                            <div class="mobile-user-item user-row" 
                                                data-user-id="<?php echo $user['id_utilisateur']; ?>" 
                                                data-user-name="<?php echo htmlspecialchars($user['nom']); ?>"
                                                data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                data-user-role="<?php echo htmlspecialchars($user['rôle']); ?>"
                                                data-user-status="<?php echo $user['statut']; ?>"
                                                data-user-company="<?php echo $user['compagnie_nom'] ? htmlspecialchars($user['compagnie_nom']) : '-'; ?>">
                                                <div class="mobile-user-name"><?php echo htmlspecialchars($user['nom']); ?></div>
                                                <div class="mobile-user-meta">
                                                    <?php if (empty($roleFilter)): ?>
                                                        <?php echo ucfirst(htmlspecialchars($user['rôle'])); ?>
                                                    <?php endif; ?>
                                                    <?php if ($roleFilter !== 'admin' && $user['compagnie_nom']): ?>
                                                        • <?php echo htmlspecialchars($user['compagnie_nom']); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="action-buttons" style="margin-top: 10px;">
                                                    <a href="?edit=<?php echo $user['id_utilisateur']; ?>&tab=users" class="btn btn-primary" title="Modifier" style="margin-right: 5px;">
                                                        Modifier
                                                    </a>
                                                    <?php if ($user['statut']): ?>
                                                        <a href="?delete=<?php echo $user['id_utilisateur']; ?>&tab=users" 
                                                           class="btn btn-danger" title="Bloquer" 
                                                           onclick="return confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ?')" style="margin-right: 5px;">
                                                            Bloquer
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?activate=<?php echo $user['id_utilisateur']; ?>&tab=users" 
                                                           class="btn btn-success" title="Activer" style="margin-right: 5px;">
                                                            Activer
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p>Aucun utilisateur trouvé.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users by Company Tab -->
                    <div class="tab-pane <?php echo $activeTab === 'by_company' ? 'active' : ''; ?>" id="by-company-tab">
                        <h3>Utilisateurs par Compagnie</h3>
                        
                        <!-- Search form for companies and users -->
                        <div class="search-section mb-4">
                            <form method="GET" class="company-search-form">
                                <input type="hidden" name="tab" value="by_company">
                                <div class="search-input-group">
                                    <input type="text" 
                                           name="search" 
                                           placeholder="Rechercher une compagnie ou un utilisateur..." 
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           class="form-control search-input">
                                    <button type="submit" class="btn btn-primary search-btn">
                                        <i class="fas fa-search"></i> Rechercher
                                    </button>
                                    <?php if (!empty($search)): ?>
                                        <a href="?tab=by_company" class="btn btn-secondary clear-search">
                                            <i class="fas fa-times"></i> Effacer
                                        </a>
                                    <?php endif; ?>
                                </div>
                                
                            </form>
                        </div>
                        
                        <?php if ($compagniesWithUsers): ?>
                            <?php foreach ($compagniesWithUsers as $company): ?>
                                <div class="company-section" data-company-id="<?php echo $company['id_compagnie']; ?>">
                                    <div class="company-header" style="padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px; border: 1px solid #dee2e6;">
                                        <h4 style="margin: 0; display: flex; justify-content: space-between; align-items: center;">
                                            <span><?php echo htmlspecialchars($company['nom']); ?></span>
                                            <a href="?tab=by_company&search=<?php echo urlencode($company['nom']); ?>" class="badge badge-primary" style="background-color: #007bff; color: white; text-decoration: none; display: inline-block; padding: 5px 10px; border-radius: 12px;"><?php echo $company['user_count']; ?> utilisateur(s)</a>
                                        </h4>
                                        <div class="company-info-preview" id="company-info-<?php echo $company['id_compagnie']; ?>" style="display: none; margin-top: 10px; padding: 10px; background: white; border-radius: 5px; border: 1px solid #dee2e6;">
                                            <p><strong>ID Compagnie:</strong> <?php echo $company['id_compagnie']; ?></p>
                                            <p><strong>Nombre d'utilisateurs:</strong> <?php echo $company['user_count']; ?></p>
                                            <!-- Add more company info here if needed -->
                                        </div>
                                    </div>
                                    
                                    <?php
                                    // Initialize companyUsers array
                                    $companyUsers = [];
                                    
                                    try {
                                        // Always get ALL users for the company (active and inactive)
                                        $stmt = $conn->prepare("SELECT u.*, c.nom as compagnie_nom FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_compagnie = ? AND u.rôle IN ('agent', 'admin', 'secretaire', 'secrétaire') ORDER BY u.nom");
                                        $stmt->execute([$company['id_compagnie']]);
                                        $allCompanyUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        // Apply search filtering if needed
                                        if (!empty($searchTerm) && !empty($search)) {
                                            $companyUsers = [];
                                            foreach ($allCompanyUsers as $user) {
                                                // Check if user name, email, or username matches search term
                                                $searchLower = strtolower($search);
                                                $nomMatch = stripos(strtolower($user['nom'] ?? ''), $searchLower) !== false;
                                                $prenomMatch = stripos(strtolower($user['prenom'] ?? ''), $searchLower) !== false;
                                                $emailMatch = stripos(strtolower($user['email'] ?? ''), $searchLower) !== false;
                                                $usernameMatch = stripos(strtolower($user['nom_utilisateur'] ?? ''), $searchLower) !== false;
                                                
                                                if ($nomMatch || $prenomMatch || $emailMatch || $usernameMatch) {
                                                    $companyUsers[] = $user;
                                                }
                                            }
                                        } else {
                                            // No search or empty search - show all users (including inactive)
                                            $companyUsers = $allCompanyUsers;
                                        }
                                    } catch (Exception $e) {
                                        // Log error but continue with empty array
                                        error_log("Error loading users for company {$company['id_compagnie']}: " . $e->getMessage());
                                        $companyUsers = []; // Ensure array is defined
                                    }
                                    
                                    // Ensure companyUsers is always an array
                                    if (!isset($companyUsers) || !is_array($companyUsers)) {
                                        $companyUsers = [];
                                    }
                                    
                                    // Display users if we have any
                                    if (count($companyUsers) > 0): ?>
                                        <!-- Desktop table view -->
                                        <div class="table-responsive hide-on-mobile">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Nom</th>
                                                        <th>Prénom</th>
                                                        <th>Email</th>
                                                        <th>Nom Utilisateur</th>
                                                        <th>Téléphone</th>
                                                        <th>Rôle</th>
                                                        <th>Statut</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($companyUsers as $user): ?>
                                                        <tr class="user-row" data-user-id="<?php echo $user['id_utilisateur']; ?>" 
                                                            data-user-name="<?php echo htmlspecialchars($user['nom']); ?>"
                                                            data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                            data-user-role="<?php echo htmlspecialchars($user['rôle']); ?>"
                                                            data-user-status="<?php echo $user['statut']; ?>"
                                                            data-user-company="<?php echo htmlspecialchars($company['nom']); ?>">
                                                            <td data-label="Nom"><?php echo htmlspecialchars($user['nom']); ?></td>
                                                            <td data-label="Prénom"><?php echo htmlspecialchars($user['prenom'] ?? ''); ?></td>
                                                            <td data-label="Email"><?php echo htmlspecialchars($user['email']); ?></td>
                                                            <td data-label="Nom Utilisateur"><?php echo htmlspecialchars($user['nom_utilisateur'] ?? $user['nom'] ?? ''); ?></td>
                                                            <td data-label="Téléphone"><?php echo htmlspecialchars($user['telephone'] ?? 'Non défini'); ?></td>
                                                            <td data-label="Rôle"><?php echo ucfirst(htmlspecialchars($user['rôle'])); ?></td>
                                                            <td data-label="Statut">
                                                                <?php 
                                                                if ($user['statut'] === 'en_attente') {
                                                                    echo '<span class="status-pending">En attente</span>';
                                                                } elseif ($user['statut']) {
                                                                    echo '<span class="status-active">Actif</span>';
                                                                } else {
                                                                    echo '<span class="status-inactive">Inactif</span>';
                                                                }
                                                                ?>
                                                            </td>
                                                            <td data-label="Actions" class="action-buttons">
                                                                <a href="?edit=<?php echo $user['id_utilisateur']; ?>&tab=users" class="btn-text" title="Modifier">
                                                                    <i class="fas fa-edit"></i> Modifier
                                                                </a>
                                                                <?php if ($user['statut']): ?>
                                                                    <a href="?delete=<?php echo $user['id_utilisateur']; ?>&tab=<?php echo $activeTab; ?>"
                                                                       class="btn-text" title="Bloquer" 
                                                                       onclick="return confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ?')">
                                                                        <i class="fas fa-ban"></i> Bloquer
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="?activate=<?php echo $user['id_utilisateur']; ?>&tab=<?php echo $activeTab; ?>"
                                                                       class="btn-text" title="Activer">
                                                                        <i class="fas fa-check"></i> Activer
                                                                    </a>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- Mobile user list view -->
                                        <div class="mobile-user-list">
                                            <?php foreach ($companyUsers as $user): ?>
                                                <div class="mobile-user-item user-row" 
                                                    data-user-id="<?php echo $user['id_utilisateur']; ?>" 
                                                    data-user-name="<?php echo htmlspecialchars($user['nom']); ?>"
                                                    data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                    data-user-role="<?php echo htmlspecialchars($user['rôle']); ?>"
                                                    data-user-status="<?php echo $user['statut']; ?>"
                                                    data-user-company="<?php echo htmlspecialchars($company['nom']); ?>">
                                                    <div class="mobile-user-name"><?php echo htmlspecialchars($user['nom']); ?></div>
                                                    <div class="mobile-user-details">
                                                        <div class="user-detail-row">
                                                            <strong>Prénom:</strong> <?php echo htmlspecialchars($user['prenom'] ?? ''); ?>
                                                        </div>
                                                        <div class="user-detail-row">
                                                            <strong>Email:</strong> <?php echo htmlspecialchars($user['email'] ?? ''); ?>
                                                        </div>
                                                        <div class="user-detail-row">
                                                            <strong>Nom Utilisateur:</strong> <?php echo htmlspecialchars($user['nom_utilisateur'] ?? $user['nom'] ?? ''); ?>
                                                        </div>
                                                        <div class="user-detail-row">
                                                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($user['telephone'] ?? 'Non défini'); ?>
                                                        </div>
                                                        <div class="user-detail-row">
                                                            <strong>Rôle:</strong> <?php echo ucfirst(htmlspecialchars($user['rôle'] ?? '')); ?>
                                                        </div>
                                                        <div class="user-detail-row">
                                                            <strong>Statut:</strong> 
                                                            <?php 
                                                            if ($user['statut'] === 'en_attente') {
                                                                echo '<span class="status-pending">En attente</span>';
                                                            } elseif ($user['statut']) {
                                                                echo '<span class="status-active">Actif</span>';
                                                            } else {
                                                                echo '<span class="status-inactive">Inactif</span>';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                    <div class="action-buttons" style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #eee;">
                                                        <?php if ($user['statut']): ?>
                                                            <a href="?edit=<?php echo $user['id_utilisateur']; ?>&tab=users" class="btn btn-primary" title="Modifier" style="margin-right: 8px; margin-bottom: 5px;">
                                                                <i class="fas fa-edit"></i> Modifier
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="btn btn-primary disabled" title="Modification impossible - Utilisateur bloqué" style="margin-right: 8px; margin-bottom: 5px; opacity: 0.5; cursor: not-allowed;">
                                                                <i class="fas fa-edit"></i> Modifier
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if ($user['statut']): ?>
                                                            <a href="?delete=<?php echo $user['id_utilisateur']; ?>&tab=<?php echo $activeTab; ?>"
                                                               class="btn btn-danger" title="Bloquer" 
                                                               onclick="return confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ?')" style="margin-right: 8px; margin-bottom: 5px;">
                                                                <i class="fas fa-ban"></i> Bloquer
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="?activate=<?php echo $user['id_utilisateur']; ?>&tab=<?php echo $activeTab; ?>"
                                                               class="btn btn-success" title="Activer" style="margin-right: 8px; margin-bottom: 5px;">
                                                                <i class="fas fa-check"></i> Activer
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Aucune compagnie trouvée.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    </div>
    

    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('role');
            const companyField = document.getElementById('companyField');
            const companyIdSelect = document.getElementById('company_id');
            const adminPermissions = document.getElementById('adminPermissions');
            
            if (roleSelect) {
                roleSelect.addEventListener('change', function() {
                    if (this.value === 'agent') {
                        companyField.style.display = 'block';
                        companyIdSelect.required = true;
                        adminPermissions.style.display = 'none';
                    } else if (this.value === 'admin') {
                        companyField.style.display = 'none';
                        companyIdSelect.required = false;
                        companyIdSelect.value = '';
                        adminPermissions.style.display = 'block';
                    } else {
                        companyField.style.display = 'none';
                        companyIdSelect.required = false;
                        companyIdSelect.value = '';
                        adminPermissions.style.display = 'none';
                    }
                });
            }
            
            // User selection functionality with collapsible details
            const userRows = document.querySelectorAll('.user-row');
            
            userRows.forEach(row => {
                row.addEventListener('click', function(e) {
                    // Prevent collapsing when clicking on action buttons
                    if (e.target.closest('.user-actions-inline')) {
                        return;
                    }
                    
                    // Get the current tab
                    const urlParams = new URLSearchParams(window.location.search);
                    const currentTab = urlParams.get('tab') || 'users';
                    
                    // If we're in the 'by_company' tab, redirect to the 'users' tab with the selected user
                    if (currentTab === 'by_company') {
                        // Redirect to users tab with the selected user highlighted
                        const userId = this.dataset.userId;
                        window.location.href = `?tab=users&select_user=${userId}`;
                        return;
                    }
                    
                    // Check if this row already has an expanded details row
                    const existingDetailsRow = this.parentNode.querySelector(`.user-details-row[data-user-id="${this.dataset.userId}"]`);
                    
                    // If details row exists, remove it (collapse)
                    if (existingDetailsRow) {
                        existingDetailsRow.remove();
                        this.classList.remove('expanded');
                        return;
                    }
                    
                    // Remove expanded class from all rows
                    userRows.forEach(r => r.classList.remove('expanded'));
                    
                    // Remove any existing details rows
                    document.querySelectorAll('.user-details-row').forEach(row => row.remove());
                    
                    // Add expanded class to clicked row
                    this.classList.add('expanded');
                    
                    // Create details row
                    const detailsRow = document.createElement('tr');
                    detailsRow.className = 'user-details-row';
                    detailsRow.dataset.userId = this.dataset.userId;
                    detailsRow.innerHTML = `
                        <td colspan="5" class="user-details-cell">
                            <div class="user-details-content">
                                <div class="user-detail-info">
                                    <p><strong>Nom:</strong> ${this.dataset.userName}</p>
                                    <p><strong>Email:</strong> ${this.dataset.userEmail}</p>
                                    <p><strong>Rôle:</strong> ${this.dataset.userRole}</p>
                                    <p><strong>Compagnie:</strong> ${this.dataset.userCompany}</p>
                                    <p><strong>Statut:</strong> ${getStatusText(this.dataset.userStatus)}</p>
                                </div>
                                <div class="user-actions-inline">
                                    <button class="btn-action-inline edit-user" data-user-id="${this.dataset.userId}">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                    <button class="btn-action-inline toggle-status ${this.dataset.userStatus ? 'active' : 'inactive'}" data-user-id="${this.dataset.userId}" data-status="${this.dataset.userStatus}">
                                        <i class="fas fa-toggle-${this.dataset.userStatus ? 'on' : 'off'}"></i> ${this.dataset.userStatus ? 'Bloquer' : 'Activer'}
                                    </button>
                                </div>
                            </div>
                        </td>
                    `;
                    
                    // Insert after the clicked row
                    this.parentNode.insertBefore(detailsRow, this.nextSibling);
                    
                    // Add event listeners to inline action buttons
                    const editBtn = detailsRow.querySelector('.edit-user');
                    const toggleBtn = detailsRow.querySelector('.toggle-status');
                    
                    editBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const userId = this.dataset.userId;
                        window.location.href = `?edit=${userId}&tab=users`;
                    });
                    
                    toggleBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const userId = this.dataset.userId;
                        const status = this.dataset.status;
                        
                        if (confirm(`Êtes-vous sûr de vouloir ${status ? 'bloquer' : 'activer'} cet utilisateur ?`)) {
                            const action = status ? 'delete' : 'activate';
                            window.location.href = `?${action}=${userId}&tab=users`;
                        }
                    });
                });
            });
            
            // Check if a user should be selected on page load (from redirect)
            const urlParams = new URLSearchParams(window.location.search);
            const userIdToSelect = urlParams.get('select_user');
            if (userIdToSelect) {
                // Update tab buttons to show 'users' tab as active
                document.querySelectorAll('.tab-button').forEach(button => {
                    button.classList.remove('active');
                });
                document.querySelector('.tab-button[onclick="switchTab(\'users\')"]').classList.add('active');
                
                // Update tab content to show 'users' tab as active
                document.querySelectorAll('.tab-pane').forEach(pane => {
                    pane.classList.remove('active');
                });
                document.getElementById('users-tab').classList.add('active');
                
                // Find the user row with the specified ID
                const userRow = document.querySelector(`.user-row[data-user-id="${userIdToSelect}"]`);
                if (userRow) {
                    // Trigger click event on the user row
                    userRow.click();
                }
                
                // Remove the select_user parameter from the URL
                urlParams.delete('select_user');
                const newUrl = `${window.location.pathname}?${urlParams.toString()}`;
                window.history.replaceState({}, '', newUrl);
            }
            
            // Helper function to get status text
            function getStatusText(status) {
                if (status === 'en_attente') {
                    return 'En attente';
                } else if (status === '1' || status === 'true' || status === true) {
                    return 'Actif';
                } else {
                    return 'Inactif';
                }
            }
        });
        
        // Tab switching function
        function switchTab(tabName) {
            // Update URL without reloading the page
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);
            
            // Update active tab buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            document.querySelector(`.tab-button[onclick="switchTab('${tabName}')"]`).classList.add('active');
            
            // Update active tab content
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('active');
            });
            document.getElementById(`${tabName.replace('_', '-')}-tab`).classList.add('active');
            
            // Adjust table height after tab switch
            adjustTableHeight();
        }
        
        // Dynamic table height adjustment - CONSISTENT SCROLLBAR LENGTH
        function adjustTableHeight() {
            const tableContainers = document.querySelectorAll('.table-responsive');
            
            // MINIMIZE ALL reserved space to show maximum users
            const headerHeight = document.querySelector('.admin-card-header')?.offsetHeight || 50;
            const filterHeight = document.querySelector('.role-filter')?.offsetHeight || 40;
            const searchHeight = document.querySelector('.search-form')?.offsetHeight || 30;
            const tabsHeight = document.querySelector('.tabs')?.offsetHeight || 25;
            const marginsPadding = 10; // Bare minimum padding
            
            const reservedSpace = headerHeight + filterHeight + searchHeight + tabsHeight + marginsPadding;
            
            // CALCULATE optimal height with minimum constraint
            const calculatedHeight = window.innerHeight - reservedSpace;
            const availableHeight = Math.max(600, calculatedHeight); // Maintain minimum 600px
            
            tableContainers.forEach(container => {
                container.style.maxHeight = `${availableHeight}px`;
                container.style.height = `${availableHeight}px`;
                container.style.minHeight = '500px'; // Consistent minimum scrollbar
            });
            
            // Update tbody height to utilize container space but maintain minimum
            const tbodyElements = document.querySelectorAll('.table-responsive tbody');
            const tbodyHeight = Math.max(500, availableHeight - 50); // Maintain minimum 500px
            tbodyElements.forEach(tbody => {
                tbody.style.maxHeight = `${tbodyHeight}px`;
            });
            
            console.log(`CONSISTENT scrollbar: Container: ${availableHeight}px (min 500px), Tbody: ${tbodyHeight}px`);
        }
        
        // Adjust table height on window resize
        window.addEventListener('resize', adjustTableHeight);
        
        // Initial adjustment
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(adjustTableHeight, 100);
        });
        
        // Password reset function
        function resetUserPassword(userId, userEmail, userName) {
            if (confirm('Êtes-vous sûr de vouloir réinitialiser le mot de passe de ' + userName + ' ? Un email sera envoyé à ' + userEmail + ' avec un lien de réinitialisation.')) {
                // Send AJAX request to reset password
                fetch('users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'reset_password=1&user_id=' + userId + '&user_email=' + encodeURIComponent(userEmail) + '&user_name=' + encodeURIComponent(userName)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Email de réinitialisation envoyé avec succès à ' + userEmail);
                    } else {
                        alert('Erreur: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while sending the email.');
                });
            }
        }
    </script>

<style>
/* Responsive display controls for user lists */
.hide-on-mobile {
    display: block;
}

.mobile-user-list {
    display: none;
}

/* Mobile breakpoint */
@media (max-width: 768px) {
    .hide-on-mobile {
        display: none !important;
    }
            
    .mobile-user-list {
        display: block !important;
    }
}

/* Ensure mobile view is properly styled */
.mobile-user-item {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.mobile-user-name {
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 5px;
    color: #495057;
}

.mobile-user-meta {
    color: #6c757d;
    font-size: 0.9rem;
}
        
/* CONSISTENT table scrolling - MAINTAIN SCROLLBAR LENGTH */
.table-responsive {
    overflow-y: auto;
    overflow-x: auto;
    max-height: calc(100vh - 80px); /* Ultra-maximized vertical space */
    height: calc(100vh - 80px);
    min-height: 500px; /* Maintain minimum scrollbar length */
    margin-bottom: 10px;
    position: relative;
}

/* Single scrollbar styling - clean and minimal */
.table-responsive::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 5px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 5px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Firefox scrollbar */
.table-responsive {
    scrollbar-width: thin;
    scrollbar-color: #c1c1c1 #f1f1f1;
}

/* Table structure - single scrolling container */
.table-responsive table {
    width: 100%;
    border-collapse: collapse;
}

.table-responsive thead {
    position: sticky;
    top: 0;
    background-color: #f8f9fa;
    z-index: 10;
}

.table-responsive tbody {
    display: block;
    max-height: calc(100vh - 120px); /* Match ultra-maximized container height */
    overflow-y: hidden; /* No scrollbar here */
}

.table-responsive tr {
    display: table;
    width: 100%;
    table-layout: fixed;
}
        
/* Ensure table takes full width */
.table-responsive table {
    width: 100%;
    min-width: 100%;
}
        
/* Prevent table header from scrolling */
.table-responsive thead th {
    position: sticky;
    top: 0;
    background-color: #f8f9fa;
    z-index: 10;
}

/* Company section enhancements */
.company-header {
    transition: all 0.3s ease;
}

.company-header:hover {
    background-color: #e9ecef !important;
    border-color: #adb5bd !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.clickable-company {
    user-select: none;
}

.clickable-company h4 {
    transition: color 0.2s ease;
}

.clickable-company:hover h4 {
    color: #007bff;
}

.badge-primary {
    font-weight: 600;
    padding: 5px 10px;
    border-radius: 12px;
}

.no-users-message {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.company-info-preview {
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from { opacity: 0; max-height: 0; }
    to { opacity: 1; max-height: 200px; }
}
</style>

<script>
// Les permissions peuvent être sélectionnées indépendamment
// Suppression de la contrainte d'exclusion mutuelle

function resetUserPassword(userId, userEmail, userName) {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser le mot de passe de ' + userName + ' ?')) {
        // Send AJAX request
        const formData = new FormData();
        formData.append('reset_password', '1');
        formData.append('user_id', userId);
        formData.append('user_email', userEmail);
        formData.append('user_name', userName);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Email de réinitialisation envoyé avec succès à ' + userEmail);
            } else {
                alert('Erreur: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors de l\'envoi de l\'email');
        });
    }
}

// Function to show/hide company information
function showCompanyInfo(companyId, companyName) {
    const infoDiv = document.getElementById('company-info-' + companyId);
    const companyHeader = infoDiv.closest('.company-header');
    
    if (infoDiv.style.display === 'none' || infoDiv.style.display === '') {
        // Show company info
        infoDiv.style.display = 'block';
        companyHeader.style.backgroundColor = '#e9ecef';
        companyHeader.style.borderColor = '#adb5bd';
    } else {
        // Hide company info
        infoDiv.style.display = 'none';
        companyHeader.style.backgroundColor = '#f8f9fa';
        companyHeader.style.borderColor = '#dee2e6';
    }
}

// Function to load company details via AJAX (optional enhancement)
function loadCompanyDetails(companyId) {
    // This could be expanded to fetch detailed company information
    // from the server via AJAX if needed
    console.log('Loading details for company ID:', companyId);
}
</script>

</body>
</html>
