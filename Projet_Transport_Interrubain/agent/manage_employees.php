<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

// Vérifier si l'utilisateur est bloqué
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
$conn = getPDO();
try {
    $stmt = $conn->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && isset($user['statut']) && $user['statut'] == 0) {
        // User is blocked, destroy session and redirect to login
        session_destroy();
        header('Location: ../?error=blocked');
        exit;
    }
} catch (Exception $e) {
    // If there's an error checking the status, allow access for now
}

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer l'ID de la compagnie de l'utilisateur (agent ou secrétaire)
$userCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userCompany || empty($userCompany['id_compagnie'])) {
        header('Location: agent_dashboard.php');
        exit;
    }
    
    $company_id = $userCompany['id_compagnie'];
} catch (Exception $e) {
    header('Location: agent_dashboard.php');
    exit;
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');
$companyName = htmlspecialchars($userCompany['company_name'] ?? 'Compagnie');

// Variables pour les messages
$message = '';
$messageType = '';

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_employee = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $mot_de_passe = trim($_POST['mot_de_passe']);
    $role = $_POST['role'] ?? 'chauffeur';
    $id_utilisateur = !empty($_POST['id_utilisateur']) ? $_POST['id_utilisateur'] : null;
    
    // Validation
    if (empty($nom_employee) || empty($email)) {
        $message = 'Veuillez renseigner tous les champs requis.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format d\'email invalide.';
        $messageType = 'error';
    } elseif ($role !== 'chauffeur' && $role !== 'secretaire') {
        $message = 'Rôle invalide.';
        $messageType = 'error';
    } else {
        try {
            if ($id_utilisateur) {
                // Modification
                if (!empty($mot_de_passe)) {
                    // Si un nouveau mot de passe est fourni
                    $hashedPassword = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, email = ?, mot_de_passe = ?, rôle = ? WHERE id_utilisateur = ? AND id_compagnie = ?");
                    $stmt->execute([$nom_employee, $email, $hashedPassword, $role, $id_utilisateur, $company_id]);
                } else {
                    // Sinon, on ne met à jour que les autres champs
                    $stmt = $conn->prepare("UPDATE utilisateur SET nom = ?, email = ?, rôle = ? WHERE id_utilisateur = ? AND id_compagnie = ?");
                    $stmt->execute([$nom_employee, $email, $role, $id_utilisateur, $company_id]);
                }
                $message = 'Employé modifié avec succès.';
                $messageType = 'success';
            } else {
                // Ajout
                if (empty($mot_de_passe)) {
                    $message = 'Le mot de passe est obligatoire pour un nouvel employé.';
                    $messageType = 'error';
                } else {
                    // Vérifier si l'email existe déjà
                    $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $message = 'Cet email est déjà utilisé.';
                        $messageType = 'error';
                    } else {
                        $hashedPassword = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, id_compagnie) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$nom_employee, $email, $hashedPassword, $role, $company_id]);
                        $message = 'Employé ajouté avec succès.';
                        $messageType = 'success';
                    }
                }
            }
        } catch (Exception $e) {
            $message = 'Erreur lors de l\'opération : ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Suppression
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ? AND id_compagnie = ? AND rôle IN ('chauffeur', 'secretaire')");
        $stmt->execute([$id, $company_id]);
        $message = 'Employé supprimé avec succès.';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Erreur lors de la suppression : ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Récupération des employés
$employees = [];
try {
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_compagnie = ? AND rôle IN ('chauffeur', 'secretaire') ORDER BY nom");
    $stmt->execute([$company_id]);
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des employés : ' . $e->getMessage();
    $messageType = 'error';
}

// Récupération d'un employé pour modification
$employeeToEdit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    try {
        $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ? AND id_compagnie = ? AND rôle IN ('chauffeur', 'secretaire')");
        $stmt->execute([$id, $company_id]);
        $employeeToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération de l\'employé : ' . $e->getMessage();
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Gestion des Employés - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Header avec menu toggle -->
        <header class="dashboard-header">
            <div class="header-logo">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo" class="logo-img">
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </header>

        <!-- Overlay pour mobile -->
        <div class="overlay" id="overlay"></div>

        <!-- Sidebar pour navigation -->
        <aside class="dashboard-sidebar" id="sidebar">
            <nav class="sidebar-nav">
                <?php 
                $dashboard_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
                    $dashboard_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                }
                ?>
                <a href="<?php echo $dashboard_url; ?>">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_company.php">
                    <i class="fas fa-building"></i>
                    <span>Gestion de Compagnie</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_employees.php" class="active">
                    <i class="fas fa-users"></i>
                    <span>Gestion des Employés</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/assign_bus.php">
                    <i class="fas fa-route"></i>
                    <span>Affectations</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php">
                    <i class="fas fa-search"></i>
                    <span>Rechercher</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Réservations</span>
                </a>
                
                <!-- Welcome message -->
                <div class="sidebar-welcome">
                    <div class="user-name">Bienvenue, <?php echo $nom; ?></div>
                    <div class="company-name"><?php echo $companyName; ?></div>
                </div>
                
                <!-- Action links at bottom -->
                <a href="/Projet_Transport_Interrubain/logout.php" class="sidebar-action-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </aside>

        <main class="dashboard-main">
            <div class="admin-container">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2><i class="fas fa-users"></i> Gestion des Employés</h2>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="two-column-layout">
                        <!-- Left Column: Add/Edit Employee Form -->
                        <div class="form-column">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h2>
                                        <i class="fas fa-user-plus"></i>
                                        <?php echo $employeeToEdit ? 'Modifier un Employé' : 'Ajouter un Employé'; ?>
                                    </h2>
                                </div>
                                <form method="POST">
                                    <?php if ($employeeToEdit): ?>
                                        <input type="hidden" name="id_utilisateur" value="<?php echo htmlspecialchars($employeeToEdit['id_utilisateur']); ?>">
                                    <?php endif; ?>
                                    
                                    <div class="form-group">
                                        <label for="nom">Nom complet :</label>
                                        <input type="text" id="nom" name="nom" class="form-control" required value="<?php echo htmlspecialchars($employeeToEdit['nom'] ?? ''); ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email :</label>
                                        <input type="email" id="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($employeeToEdit['email'] ?? ''); ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="mot_de_passe">
                                            <?php echo $employeeToEdit ? 'Nouveau mot de passe (laisser vide pour conserver l\'actuel)' : 'Mot de passe'; ?> :
                                        </label>
                                        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" <?php echo !$employeeToEdit ? 'required' : ''; ?>>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="role">Rôle :</label>
                                        <select id="role" name="role" class="form-control" required>
                                            <option value="chauffeur" <?php echo ($employeeToEdit && $employeeToEdit['rôle'] === 'chauffeur') ? 'selected' : ''; ?>>Chauffeur</option>
                                            <option value="secretaire" <?php echo ($employeeToEdit && $employeeToEdit['rôle'] === 'secretaire') ? 'selected' : ''; ?>>Secrétaire</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i>
                                            <?php echo $employeeToEdit ? 'Modifier' : 'Ajouter'; ?>
                                        </button>
                                        <?php if ($employeeToEdit): ?>
                                            <a href="manage_employees.php" class="btn btn-secondary">
                                                <i class="fas fa-times"></i> Annuler
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Right Column: Employees List -->
                        <div class="list-column">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h2><i class="fas fa-list"></i> Liste des Employés</h2>
                                </div>
                                
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Nom</th>
                                                <th>Email</th>
                                                <th>Rôle</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($employees)): ?>
                                                <tr>
                                                    <td colspan="4" class="no-data">Aucun employé trouvé</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($employees as $employee): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($employee['nom']); ?></td>
                                                        <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                                        <td>
                                                            <?php 
                                                            if ($employee['rôle'] === 'chauffeur') {
                                                                echo 'Chauffeur';
                                                            } elseif ($employee['rôle'] === 'secretaire') {
                                                                echo 'Secrétaire';
                                                            } else {
                                                                echo ucfirst($employee['rôle']);
                                                            }
                                                            ?>
                                                        </td>
                                                        <td>
                                                            <a href="?edit=<?php echo $employee['id_utilisateur']; ?>" class="btn btn-primary btn-sm">
                                                                <i class="fas fa-edit"></i> Modifier
                                                            </a>
                                                            <a href="?delete=<?php echo $employee['id_utilisateur']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet employé ?')">
                                                                <i class="fas fa-trash"></i> Supprimer
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Script pour le menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
