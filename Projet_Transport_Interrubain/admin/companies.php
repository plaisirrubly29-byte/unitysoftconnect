<?php
require_once __DIR__ . '/../app/config/session_config.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
require_once __DIR__ . '/../app/core/ActivityLogger.php';
require_once __DIR__ . '/../app/core/ErrorLogger.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Variables pour les messages
$message = '';
$messageType = '';

// Initialize form variables to empty strings for "Ajouter" (Add) operations
$nom = $matricule = $adresse = $telephone = $email = '';

// Traitement du formulaire (ajout/modification)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $matricule = trim($_POST['matricule']);
    $adresse = trim($_POST['adresse']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email']);
    
    // Validation des champs
    if (empty($nom)) {
        $message = 'Veuillez renseigner le nom de la compagnie.';
        $messageType = 'error';
    } elseif (strlen($nom) < 3) {
        $message = 'Le nom de la compagnie doit contenir au moins 3 caractères.';
        $messageType = 'error';
    } elseif (strlen($nom) > 100) {
        $message = 'Le nom de la compagnie ne doit pas dépasser 100 caractères.';
        $messageType = 'error';
    } elseif (preg_match('/[<>\/\\]/', $nom)) {
        $message = 'Le nom de la compagnie ne doit pas contenir les caractères dangereux : < > / \\ ';
        $messageType = 'error';
    } elseif (empty($matricule)) {
        $message = 'Veuillez renseigner le matricule de la compagnie.';
        $messageType = 'error';
    } elseif (empty($adresse)) {
        $message = 'Veuillez renseigner l\'adresse.';
        $messageType = 'error';
    } elseif (empty($telephone)) {
        $message = 'Veuillez renseigner le téléphone.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format d\'email invalide.';
        $messageType = 'error';
    } else {
        try {
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                // Modification
                $id = $_POST['id'];
                // Get current company data before update
                $stmt = $conn->prepare("SELECT statut, matricule, nom FROM compagnie WHERE id_compagnie = ?");
                $stmt->execute([$id]);
                $currentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$currentCompany) {
                    $message = 'Compagnie non trouvée.';
                    $messageType = 'error';
                } else {
                    $currentStatus = $currentCompany['statut'] ?? 1;
                    $currentMatricule = $currentCompany['matricule'] ?? '';
                    $companyName = $currentCompany['nom'] ?? 'Compagnie';
                    
                    // Vérifier si la compagnie est bloquée
                    if ($currentStatus == 0 || $currentStatus == 'inactif') {
                        $message = "Modification interdite : La compagnie '{$companyName}' est bloquée. Activez d'abord la compagnie pour pouvoir la modifier.";
                        $messageType = 'error';
                    }
                    // Check if matricule is being changed
                    elseif ($matricule !== $currentMatricule) {
                        $message = 'Le matricule ne peut pas être modifié après la création de la compagnie.';
                        $messageType = 'error';
                    } else {
                        $stmt = $conn->prepare("UPDATE compagnie SET nom = ?, adresse = ?, telephone = ?, email = ?, statut = ? WHERE id_compagnie = ?");
                        $stmt->execute([$nom, $adresse, $telephone, $email, $currentStatus, $id]);
                    
                        // Log the activity
                        $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
                        ActivityLogger::logActivity('company_modified', "Compagnie mise à jour : {$nom} a modifié ses informations par {$adminName}", $_SESSION['user_id'], $adminName);
                        
                        $message = 'Compagnie modifiée avec succès.';
                        $messageType = 'success';
                                                            
                        // Refresh the company data to show updated values
                        $stmt = $conn->prepare("SELECT * FROM compagnie WHERE id_compagnie = ?");
                        $stmt->execute([$id]);
                        $compagnieToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                }
            } else {
                // Ajout
                
                // Valider le format du matricule selon les règles définies
                if (empty($matricule)) {
                    $message = 'Veuillez renseigner le matricule de la compagnie.';
                    $messageType = 'error';
                } elseif (strlen($matricule) < 6 || strlen($matricule) > 20) {
                    $message = 'Le matricule doit contenir entre 6 et 20 caractères.';
                    $messageType = 'error';
                } elseif (!preg_match('/^[A-Z0-9\-\/]+$/', $matricule)) {
                    $message = 'Le matricule ne doit contenir que des lettres majuscules, chiffres, tirets (-) ou slashes (/).';
                    $messageType = 'error';
                } 
                // Vérifier si le matricule existe déjà
                else {
                    $stmt = $conn->prepare("SELECT id_compagnie FROM compagnie WHERE matricule = ?");
                    $stmt->execute([$matricule]);
                    if ($stmt->fetch()) {
                        $message = 'Une compagnie avec ce matricule existe déjà.';
                        $messageType = 'error';
                    } else {
                        // Vérifier si le nom existe déjà
                        $stmt = $conn->prepare("SELECT id_compagnie FROM compagnie WHERE nom = ?");
                        $stmt->execute([$nom]);
                        if ($stmt->fetch()) {
                            $message = 'Une compagnie avec ce nom existe déjà.';
                            $messageType = 'error';
                        } else {
                            // Vérifier si l'email existe déjà
                            $stmt = $conn->prepare("SELECT id_compagnie FROM compagnie WHERE email = ?");
                            $stmt->execute([$email]);
                            if ($stmt->fetch()) {
                                $message = 'Une compagnie avec cet email existe déjà.';
                                $messageType = 'error';
                            } else {
                                // Valider le numéro de téléphone (minimum 8 chiffres)
                                $cleanPhone = preg_replace('/[^0-9]/', '', $telephone);
                                if (strlen($cleanPhone) < 8) {
                                    $message = 'Le numéro de téléphone doit contenir au moins 8 chiffres.';
                                    $messageType = 'error';
                                } else {
                                    $stmt = $conn->prepare("INSERT INTO compagnie (nom, matricule, adresse, telephone, email, statut) VALUES (?, ?, ?, ?, ?, ?)");
                                    $stmt->execute([$nom, $matricule, $adresse, $telephone, $email, 1]);
                                    
                                    // Log the activity
                                    $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
                                    ActivityLogger::logActivity('company_added', "Nouvelle compagnie : {$nom} a été ajoutée au système par {$adminName}", $_SESSION['user_id'], $adminName);
                                    
                                    $message = 'Compagnie ajoutée avec succès.';
                                    $messageType = 'success';
                                    
                                    // Clear form fields after successful addition
                                    $nom = $matricule = $adresse = $telephone = $email = '';
                                }
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Log detailed error for debugging
            ErrorLogger::log("Error during company operation: " . $e->getMessage(), 'ERROR', 'admin/companies.php - line ' . $e->getLine());
                    
            // Show generic message to user
            $message = 'Erreur lors de l\'ajout.';
            $messageType = 'error';
        }
    }
}

// Suppression
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        // Vérifier si des utilisateurs sont associés à cette compagnie
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM utilisateur WHERE id_compagnie = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $message = 'Impossible de supprimer cette compagnie car des utilisateurs y sont associés.';
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare("DELETE FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$id]);
            
            // Log the activity
            $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
            ActivityLogger::logActivity('company_deleted', "Compagnie supprimée : Une compagnie a été retirée du système par {$adminName}", $_SESSION['user_id'], $adminName);
            
            $message = 'Compagnie supprimée avec succès.';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        // Log detailed error for debugging
        ErrorLogger::log("Error during company deletion: " . $e->getMessage(), 'ERROR', 'admin/companies.php - delete operation');
        
        // Show generic message to user
        $message = 'Erreur lors de la suppression.';
        $messageType = 'error';
    }
}

// Blocage d'une compagnie
if (isset($_GET['block'])) {
    $id = $_GET['block'];
    try {
        // Vérifier si la compagnie existe
        $stmt = $conn->prepare("SELECT nom FROM compagnie WHERE id_compagnie = ?");
        $stmt->execute([$id]);
        $compagnie = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$compagnie) {
            $message = 'Compagnie non trouvée.';
            $messageType = 'error';
        } else {
            // Mettre à jour le statut de la compagnie à 0 (bloquée)
            $stmt = $conn->prepare("UPDATE compagnie SET statut = 0 WHERE id_compagnie = ?");
            $stmt->execute([$id]);
            
            // Bloquer automatiquement tous les utilisateurs associés à cette compagnie
            // On marque qu'ils sont bloqués à cause de la compagnie
            $stmt = $conn->prepare("UPDATE utilisateur SET statut = 0, blocked_due_to_company = 1 WHERE id_compagnie = ?");
            $stmt->execute([$id]);
            
            // Obtenir le nombre d'utilisateurs bloqués
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM utilisateur WHERE id_compagnie = ?");
            $stmt->execute([$id]);
            $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Log the activity
            $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
            ActivityLogger::logActivity('company_blocked', "Compagnie bloquée : {$compagnie['nom']} a été désactivée par {$adminName}.", $_SESSION['user_id'], $adminName);
            
            $message = "Compagnie '{$compagnie['nom']}' bloquée avec succès.";
            $messageType = 'success';
        }
    } catch (Exception $e) {
        // Log detailed error for debugging
        ErrorLogger::log("Error during company blocking: " . $e->getMessage(), 'ERROR', 'admin/companies.php - block operation');
        
        // Show generic message to user
        $message = 'Erreur lors du blocage.';
        $messageType = 'error';
    }
}

// Activation d'une compagnie
if (isset($_GET['activate'])) {
    $id = $_GET['activate'];
    try {
        // Vérifier si la compagnie existe
        $stmt = $conn->prepare("SELECT nom, statut FROM compagnie WHERE id_compagnie = ?");
        $stmt->execute([$id]);
        $compagnie = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$compagnie) {
            $message = 'Compagnie non trouvée.';
            $messageType = 'error';
        } else {
            // Debug: Log current status
            ErrorLogger::log("Company activation attempt - Current status: " . var_export($compagnie['statut'], true), 'DEBUG', 'admin/companies.php');
            
            // Mettre à jour le statut de la compagnie à 1 (numérique) pour cohérence
            $stmt = $conn->prepare("UPDATE compagnie SET statut = 1 WHERE id_compagnie = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                // Vérifier que la mise à jour a fonctionné
                $stmt = $conn->prepare("SELECT statut FROM compagnie WHERE id_compagnie = ?");
                $stmt->execute([$id]);
                $updatedCompany = $stmt->fetch(PDO::FETCH_ASSOC);
                
                ErrorLogger::log("Company activation result - New status: " . var_export($updatedCompany['statut'], true), 'DEBUG', 'admin/companies.php');
                
                // Réactiver uniquement les utilisateurs qui étaient bloqués à cause de la compagnie
                $stmt = $conn->prepare("UPDATE utilisateur SET statut = 1, blocked_due_to_company = 0 WHERE id_compagnie = ? AND blocked_due_to_company = 1");
                $stmt->execute([$id]);
                
                // Obtenir le nombre d'utilisateurs réactivés
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM utilisateur WHERE id_compagnie = ? AND blocked_due_to_company = 0 AND statut = 1");
                $stmt->execute([$id]);
                $reactivatedUsers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                // Log the activity
                $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
                ActivityLogger::logActivity('company_activated', "Compagnie activée : {$compagnie['nom']} a été réactivée par {$adminName}. Utilisateurs réactivés: {$reactivatedUsers}", $_SESSION['user_id'], $adminName);
                
                $message = "Compagnie '{$compagnie['nom']}' activée avec succès.";
                $messageType = 'success';
            } else {
                $message = "Échec de l'activation de la compagnie.";
                $messageType = 'error';
                ErrorLogger::log("Failed to update company status for ID: {$id}", 'ERROR', 'admin/companies.php');
            }
        }
    } catch (Exception $e) {
        // Log detailed error for debugging
        ErrorLogger::log("Error during company activation: " . $e->getMessage(), 'ERROR', 'admin/companies.php - activate operation');
            
        // Show generic message to user
        $message = 'Erreur lors de l\'activation.';
        $messageType = 'error';
    }
}

// Validation d'un agent par la compagnie
if (isset($_GET['validate_agent'])) {
    $agent_id = $_GET['validate_agent'];
    try {
        // Vérifier si l'agent existe et est en attente
        $stmt = $conn->prepare("SELECT u.*, c.nom as company_nom FROM utilisateur u JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ? AND u.statut = 'en_attente' AND u.rôle = 'agent'");
        $stmt->execute([$agent_id]);
        $agent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agent) {
            $message = 'Agent non trouvé ou déjà traité.';
            $messageType = 'error';
        } else {
            // Activer l'agent
            $stmt = $conn->prepare("UPDATE utilisateur SET statut = 'actif' WHERE id_utilisateur = ?");
            $stmt->execute([$agent_id]);
            
            // Marquer la validation dans la table agent_validation
            $stmt = $conn->prepare("UPDATE agent_validation SET statut = 'valide' WHERE id_agent = ?");
            $stmt->execute([$agent_id]);
            
            // Log the activity
            $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
            ActivityLogger::logActivity('agent_validated', "Agent validé : {$agent['nom']} a été activé pour la compagnie {$agent['company_nom']} par {$adminName}", $_SESSION['user_id'], $adminName);
            
            $message = "L'agent '{$agent['nom']}' a été activé avec succès pour la compagnie '{$agent['company_nom']}'.";
            $messageType = 'success';
        }
    } catch (Exception $e) {
        // Log detailed error for debugging
        ErrorLogger::log("Error during agent validation: " . $e->getMessage(), 'ERROR', 'admin/companies.php - validate agent operation');
            
        // Show generic message to user
        $message = 'Erreur lors de la validation de l\'agent.';
        $messageType = 'error';
    }
}

// Refus d'un agent par la compagnie
if (isset($_GET['refuse_agent'])) {
    $agent_id = $_GET['refuse_agent'];
    try {
        // Vérifier si l'agent existe et est en attente
        $stmt = $conn->prepare("SELECT u.*, c.nom as company_nom FROM utilisateur u JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ? AND u.statut = 'en_attente' AND u.rôle = 'agent'");
        $stmt->execute([$agent_id]);
        $agent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agent) {
            $message = 'Agent non trouvé ou déjà traité.';
            $messageType = 'error';
        } else {
            // Refuser l'agent
            $stmt = $conn->prepare("UPDATE utilisateur SET statut = 'refuse' WHERE id_utilisateur = ?");
            $stmt->execute([$agent_id]);
            
            // Marquer le refus dans la table agent_validation
            $stmt = $conn->prepare("UPDATE agent_validation SET statut = 'refuse' WHERE id_agent = ?");
            $stmt->execute([$agent_id]);
            
            // Log the activity
            $adminName = $_SESSION['user_nom'] ?? 'Administrateur';
            ActivityLogger::logActivity('agent_refused', "Agent refusé : {$agent['nom']} a été refusé pour la compagnie {$agent['company_nom']} par {$adminName}", $_SESSION['user_id'], $adminName);
            
            $message = "L'agent '{$agent['nom']}' a été refusé pour la compagnie '{$agent['company_nom']}'.";
            $messageType = 'success';
        }
    } catch (Exception $e) {
        // Log detailed error for debugging
        ErrorLogger::log("Error during agent refusal: " . $e->getMessage(), 'ERROR', 'admin/companies.php - refuse agent operation');
            
        // Show generic message to user
        $message = 'Erreur lors du refus de l\'agent.';
        $messageType = 'error';
    }
}

// Recherche
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// Récupération des compagnies
$compagnies = [];
try {
    if (!empty($search)) {
        $stmt = $conn->prepare("SELECT *, COALESCE(statut, 1) as statut FROM compagnie WHERE nom LIKE ? OR adresse LIKE ? OR matricule LIKE ? ORDER BY nom");
        $searchTerm = '%' . $search . '%';
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    } else {
        $stmt = $conn->query("SELECT *, COALESCE(statut, 1) as statut FROM compagnie ORDER BY nom");
    }
    $compagnies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des compagnies : ' . $e->getMessage();
    $messageType = 'error';
}

// Si on est en mode édition, récupérer les données de la compagnie
$compagnieToEdit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    try {
        $stmt = $conn->prepare("SELECT * FROM compagnie WHERE id_compagnie = ?");
        $stmt->execute([$id]);
        $compagnieToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération de la compagnie : ' . $e->getMessage();
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Compagnies - Admin TransInter</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'includes/navbar.php'; ?>
        
        <main class="dashboard-main">
        <div class="admin-container">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2><i class="fas fa-building"></i> Gestion des Compagnies</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="two-column-layout">
                    <div class="form-column">
                        <h3><?php echo $compagnieToEdit ? 'Modifier' : 'Ajouter'; ?> une Compagnie</h3>
                        
                        <form method="POST">
                            <?php if ($compagnieToEdit): ?>
                                <input type="hidden" name="id" value="<?php echo $compagnieToEdit['id_compagnie']; ?>">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="nom">Nom de la compagnie *</label>
                                <input type="text" id="nom" name="nom" class="form-control" 
                                       value="<?php echo $compagnieToEdit ? htmlspecialchars($compagnieToEdit['nom'] ?? '') : ''; ?>" 
                                       required maxlength="100"
                                       pattern="[A-Za-z0-9\s]{3,100}"
                                       title="3 à 100 caractères, lettres, chiffres et espaces uniquement. Pas de < > / \">

                            </div>
                            
                            <div class="form-group">
                                <label for="matricule">Matricule *</label>
                                <input type="text" id="matricule" name="matricule" class="form-control" 
                                       value="<?php echo $compagnieToEdit ? htmlspecialchars($compagnieToEdit['matricule'] ?? '') : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="adresse">Adresse *</label>
                                <input type="text" id="adresse" name="adresse" class="form-control" 
                                       value="<?php echo $compagnieToEdit ? htmlspecialchars($compagnieToEdit['adresse'] ?? '') : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telephone">Téléphone *</label>
                                <input type="text" id="telephone" name="telephone" class="form-control" 
                                       value="<?php echo $compagnieToEdit ? htmlspecialchars($compagnieToEdit['telephone'] ?? '') : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo $compagnieToEdit ? htmlspecialchars($compagnieToEdit['email'] ?? '') : ''; ?>" 
                                       required>
                            </div>
                            
                            <?php if ($compagnieToEdit): ?>
                            <div class="form-group">
                                <label>Statut</label>
                                <div>
                                    <?php if (($compagnieToEdit['statut'] ?? 1) == 1 || ($compagnieToEdit['statut'] ?? 'actif') == 'actif'): ?>
                                        <span class="status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Bloquée</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> 
                                    <?php echo $compagnieToEdit ? 'Modifier' : 'Ajouter'; ?>
                                </button>
                                <?php if ($compagnieToEdit): ?>
                                    <a href="companies.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Annuler
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    
                    <div class="list-column">
                        <h3>Liste des Compagnies</h3>
                        
                        <!-- Search Form -->
                        <form method="GET" class="search-form">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Rechercher par nom, adresse ou matricule..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Rechercher
                            </button>
                            <a href="companies.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Effacer
                            </a>
                        </form>
                        
                        <?php if ($compagnies): ?>
                            <!-- Desktop table view -->
                            <div class="table-responsive hide-on-mobile">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Matricule</th>
                                            <th>Adresse</th>
                                            <th>Téléphone</th>
                                            <th>Email</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($compagnies as $compagnie): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($compagnie['nom']); ?></td>
                                                <td><?php echo htmlspecialchars($compagnie['matricule']); ?></td>
                                                <td><?php echo htmlspecialchars($compagnie['adresse']); ?></td>
                                                <td><?php echo htmlspecialchars($compagnie['telephone']); ?></td>
                                                <td><?php echo htmlspecialchars($compagnie['email']); ?></td>
                                                <td>
                                                    <?php if ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif'): ?>
                                                        <span class="status-active">Active</span>
                                                    <?php else: ?>
                                                        <span class="status-inactive">Bloquée</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="action-buttons">
                                                    <?php if ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif'): ?>
                                                        <a href="?edit=<?php echo $compagnie['id_compagnie']; ?>" 
                                                           class="btn-text" title="Modifier">
                                                            Modifier
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="btn-text disabled" title="Modification impossible - Compagnie bloquée">
                                                            Modifier
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif'): ?>
                                                        <a href="?block=<?php echo $compagnie['id_compagnie']; ?>" 
                                                           class="btn-text" title="Bloquer" 
                                                           onclick="return confirm('Êtes-vous sûr de vouloir bloquer cette compagnie ? Tous les utilisateurs associés seront également bloqués. Ils seront réactivés seulement si la compagnie est réactivée.')">
                                                            Bloquer
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?activate=<?php echo $compagnie['id_compagnie']; ?>" 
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
                            
                            <!-- Mobile company list view -->
                            <div class="mobile-company-list">
                                <?php foreach ($compagnies as $compagnie): ?>
                                    <div class="mobile-company-item">
                                        <div class="mobile-company-name"><?php echo htmlspecialchars($compagnie['nom'] ?? ''); ?></div>
                                        <div class="mobile-company-meta">
                                            <strong>Matricule:</strong> <?php echo htmlspecialchars($compagnie['matricule'] ?? ''); ?><br>
                                            <strong>Adresse:</strong> <?php echo htmlspecialchars($compagnie['adresse'] ?? ''); ?><br>
                                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($compagnie['telephone'] ?? ''); ?><br>
                                            <strong>Email:</strong> <?php echo htmlspecialchars($compagnie['email'] ?? ''); ?>
                                        </div>
                                        <div class="mobile-company-status <?php echo ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif') ? 'active' : 'inactive'; ?>">
                                            <?php echo ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif') ? 'Active' : 'Bloquée'; ?>
                                        </div>
                                        <div class="action-buttons" style="margin-top: 1rem;">
                                            <?php if ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif'): ?>
                                                <a href="?edit=<?php echo $compagnie['id_compagnie']; ?>" 
                                                   class="btn btn-primary" title="Modifier" style="margin-right: 0.5rem;">
                                                    Modifier
                                                </a>
                                            <?php else: ?>
                                                <span class="btn btn-primary disabled" title="Modification impossible - Compagnie bloquée" style="margin-right: 0.5rem; opacity: 0.5; cursor: not-allowed;">
                                                    Modifier
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($compagnie['statut'] == 1 || $compagnie['statut'] == 'actif'): ?>
                                                <a href="?block=<?php echo $compagnie['id_compagnie']; ?>" 
                                                   class="btn btn-danger" title="Bloquer" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir bloquer cette compagnie ? Tous les utilisateurs associés seront également bloqués. Ils seront réactivés seulement si la compagnie est réactivée.')">
                                                    Bloquer
                                                </a>
                                            <?php else: ?>
                                                <a href="?activate=<?php echo $compagnie['id_compagnie']; ?>" 
                                                   class="btn btn-success" title="Activer">
                                                    Activer
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>Aucune compagnie trouvée.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    </div>
    

</body>
</html>
